<?php

declare(strict_types=1);

namespace Cores\Scanner;

use function token_get_all;

/**
 * TokenScanner — اسکنر ایستا بر پایهٔ tokenizer واقعی PHP.
 *
 * تفاوت با لینتر (هستهٔ ۴): لینتر «متن سطر» را می‌بیند؛ اینجا ما
 * «جریان token» را می‌بینیم — یعنی کامنت‌ها و رشته‌ها با کد قاطی
 * نمی‌شوند (همان چیزی که PHPStan/Psalm در سطح پایین انجام می‌دهند).
 */
final class TokenScanner
{
    private const SUPERGLOBALS = [
        '$_GET', '$_POST', '$_REQUEST', '$_SERVER',
        '$_SESSION', '$_COOKIE', '$_ENV', '$_FILES', '$GLOBALS',
    ];

    private const DANGEROUS_CALLS = [
        'exec'       => 'اجرای shell بدون escapeshellarg',
        'system'     => 'خروجی مستقیم دستور سیستم',
        'shell_exec' => 'اجرای shell خام',
        'passthru'   => 'پاس دادن خام خروجی دستور',
        'unserialize'=> 'unserialize ورودی کاربر → code injection',
    ];

    private const SUPERGLOBAL_MESSAGE =
        'استفادهٔ مستقیم از superglobal — به‌جایش Request تزریق‌شده بگیر';

    private int $maxParams = 4;
    private int $maxMethodLines = 40;

    /** @return Finding[] */
    public function scan(string $code): array
    {
        $findings = [];
        $tokens   = token_get_all($code);
        $count    = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (!is_array($token)) {
                continue; // tokenهای تک‌کاراکتری مثل «(» «;»
            }

            [$id, $text, $line] = $token;

            // --- امضای تابع: return type / تعداد پارامتر / طول متد ---
            if ($id === T_FUNCTION || $id === T_FN) {
                $findings = [...$findings, ...$this->inspectSignature($tokens, $i)];
            }

            // --- superglobal مستقیم ---
            if ($id === T_VARIABLE && in_array($text, self::SUPERGLOBALS, true)) {
                $findings[] = new Finding($line, 'superglobal', self::SUPERGLOBAL_MESSAGE, Severity::Warning);
            }

            // --- global $x ---
            if ($id === T_GLOBAL) {
                $findings[] = new Finding(
                    $line,
                    'global_keyword',
                    'کلیدواژهٔ global — وضعیت پنهانی؛ به تزریق وابستگی مهاجرت کن',
                    Severity::Warning,
                );
            }

            // --- eval: ساختمان زبانی، token اختصاصی دارد (T_EVAL) ---
            if ($id === T_EVAL && $this->nextMeaningful($tokens, $i) === '(') {
                $findings[] = new Finding(
                    $line,
                    'dangerous_call',
                    'eval() — اجرای کد پویا؛ شکارچی RCE، هرگز',
                    Severity::Critical,
                );
            }

            // --- فراخوانی خطرناک (توابع معمولی = T_STRING) ---
            if ($id === T_STRING
                && isset(self::DANGEROUS_CALLS[$text])
                && $this->nextMeaningful($tokens, $i) === '('
            ) {
                $findings[] = new Finding(
                    $line,
                    'dangerous_call',
                    "{$text}() — " . self::DANGEROUS_CALLS[$text],
                    Severity::Warning,
                );
            }
        }

        usort($findings, fn (Finding $a, Finding $b) => $a->line <=> $b->line);

        return $findings;
    }

    /**
     * امضای تابع شروع‌شده در index مربوط به T_FUNCTION را بررسی می‌کند.
     *
     * @param array<int,mixed> $tokens
     * @return Finding[]
     */
    private function inspectSignature(array $tokens, int $start): array
    {
        $findings = [];
        $count    = count($tokens);
        $line     = (int) $tokens[$start][2];

        // ۱) بعد از «function» یا نام تابع می‌آید یا مستقیماً «(» (closure)
        $cursor = $this->skipWhitespace($tokens, $start + 1);
        $name   = is_array($tokens[$cursor] ?? null) ? (string) ($tokens[$cursor][1] ?? '') : '';

        // ۲) پارامترها: تا پرانتزِ بستهٔ متناظر، فقط در عمق اول
        $depth      = 0;
        $paramCount = 0;
        $j          = $cursor;

        for (; $j < $count; $j++) {
            $t = $tokens[$j];

            if ($t === '(') {
                $depth++;
                continue;
            }

            if ($t === ')') {
                $depth--;
                if ($depth === 0) {
                    break;   // پایان پرانتزِ پارامترها
                }
                continue;
            }

            if ($depth === 1 && is_array($t) && $t[0] === T_VARIABLE) {
                $paramCount++;
            }
        }

        if ($paramCount > $this->maxParams) {
            $findings[] = new Finding(
                $line,
                'too_many_params',
                sprintf('%s() با %d پارامتر (سقف: %d) — DTO بساز', $name ?: 'closure', $paramCount, $this->maxParams),
                Severity::Info,
            );
        }

        // ۳) بعد از «)» باید «: ReturnType» بیاید؛ نبودش = بدون return type
        $after     = $this->skipWhitespace($tokens, $j + 1);
        $nextToken = $tokens[$after] ?? null;

        if ($nextToken !== ':' && $nextToken !== null) {
            $findings[] = new Finding(
                $line,
                'missing_return_type',
                sprintf(
                    '%s() return type ندارد — بدون آن PHPStan نمی‌تواند تایپ را تأیید کند',
                    $name ?: 'closure',
                ),
                Severity::Warning,
            );
        }

        // ۴) طول متد: از «{» تا «}» متناظر
        if ($nextToken === '{') {
            $bodyStartLine = $this->lineOf($tokens, $after);
            $endLine       = $this->findMatchingBrace($tokens, $after);
            $length        = $endLine - $bodyStartLine;

            if ($length > $this->maxMethodLines) {
                $findings[] = new Finding(
                    $bodyStartLine,
                    'long_method',
                    sprintf(
                        '%s() حدود %d خط است (سقف: %d) — مسئولیت‌ها را بشکن',
                        $name ?: 'closure',
                        $length,
                        $this->maxMethodLines,
                    ),
                    Severity::Info,
                );
            }
        }

        return $findings;
    }

    /** اندیس اولین token غیر-فضای‌خالی/غیر-کامنت بعد از $from */
    private function skipWhitespace(array $tokens, int $from): int
    {
        $count = count($tokens);
        for ($i = $from; $i < $count; $i++) {
            $t = $tokens[$i];
            if (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $i;
        }

        return $from;
    }

    /** اولین token معنادارِ بعدی — اگر string خام بود خودش، وگرنه null */
    private function nextMeaningful(array $tokens, int $from): ?string
    {
        $i = $this->skipWhitespace($tokens, $from + 1);
        $t = $tokens[$i] ?? null;

        return is_string($t) ? $t : null;
    }

    /** شمارهٔ خطِ «}» بستهٔ متناظر با «{» در $openIndex */
    private function findMatchingBrace(array $tokens, int $openIndex): int
    {
        $depth = 0;
        $count = count($tokens);

        for ($i = $openIndex; $i < $count; $i++) {
            if ($tokens[$i] === '{') {
                $depth++;
            } elseif ($tokens[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    return $this->lineOf($tokens, $i);
                }
            }
        }

        return $this->lineOf($tokens, $openIndex);
    }

    /** خطِ token در index داده‌شده (برگشت به عقب تا اولین token آرایه‌ای) */
    private function lineOf(array $tokens, int $index): int
    {
        for ($i = $index; $i >= 0; $i--) {
            if (is_array($tokens[$i])) {
                return (int) ($tokens[$i][2] ?? 0);
            }
        }

        return 0;
    }
}
