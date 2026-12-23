<?php

declare(strict_types=1);

namespace Cores\Quality;

/**
 * QualityChecker — linter خط‌محور (سبک PHP_CodeSniffer).
 *
 * تفاوت با «اسکنر ایستا» (هستهٔ ۵): اینجا قواعد «سبک و خوانایی»
 * روی متنِ سطرها اعمال می‌شوند؛ آنجا تحلیل ساختاری با token انجام می‌شود.
 */
final class QualityChecker
{
    private const MAX_LINE_LENGTH = 120;
    private const MAX_FUNCTION_LINES = 40;

    /** @return Violation[] */
    public function check(string $code): array
    {
        $violations = [];

        $lines = explode("\n", $code);

        $violations = [
            ...$violations,
            ...$this->checkStrictTypes($lines),
            ...$this->checkLineLength($lines),
            ...$this->checkDebugCalls($lines),
            ...$this->checkTodoComments($lines),
            ...$this->checkMethodNaming($lines),
            ...$this->checkTrailingWhitespace($lines),
        ];

        usort($violations, fn (Violation $a, Violation $b) => $a->line <=> $b->line);

        return $violations;
    }

    /** @return Violation[] */
    private function checkStrictTypes(array $lines): array
    {
        // فقط ۵ خط اول را ببین — declare باید همان ابتدا باشد
        foreach (\array_slice($lines, 0, 5) as $i => $line) {
            if (\str_contains($line, 'declare(strict_types=1)')) {
                return [];
            }
        }

        return [
            new Violation(1, 'strict_types', 'فایل declare(strict_types=1) ندارد', Severity::Warning),
        ];
    }

    /** @return Violation[] */
    private function checkLineLength(array $lines): array
    {
        $found = [];

        foreach ($lines as $i => $line) {
            if (\mb_strlen($line) > self::MAX_LINE_LENGTH) {
                $found[] = new Violation(
                    $i + 1,
                    'line_length',
                    \sprintf('طول خط %d > %d کاراکتر (PSR-12)', \mb_strlen($line), self::MAX_LINE_LENGTH),
                    Severity::Info,
                );
            }
        }

        return $found;
    }

    /** @return Violation[] */
    private function checkDebugCalls(array $lines): array
    {
        $found = [];

        // var_dump / print_r / dd خاموش — در کد production جرم است
        foreach ($lines as $i => $line) {
            if (\preg_match('/\b(var_dump|print_r|dd|var_export)\s*\(/', $line) === 1
                && !\str_contains($line, '// allow:')) {
                $found[] = new Violation(
                    $i + 1,
                    'debug_call',
                    'فراخوانی دیباگ (var_dump/dd/print_r) در کد — حذف کن یا از Logger استفاده کن',
                    Severity::Error,
                );
            }
        }

        return $found;
    }

    /** @return Violation[] */
    private function checkTodoComments(array $lines): array
    {
        $found = [];

        foreach ($lines as $i => $line) {
            if (\preg_match('/\b(TODO|FIXME|HACK)\b/', $line) === 1) {
                $found[] = new Violation(
                    $i + 1,
                    'todo_comment',
                    'تعهد باز (TODO/FIXME) — به issue tracker منتقل شود',
                    Severity::Info,
                );
            }
        }

        return $found;
    }

    /** @return Violation[] */
    private function checkMethodNaming(array $lines): array
    {
        $found = [];

        // متد snake_case → PSR-12 camelCase می‌خواهد
        foreach ($lines as $i => $line) {
            if (\preg_match('/\bfunction\s+([a-z][a-z0-9]*_[a-z0-9_]*)\s*\(/', $line, $m) === 1) {
                $found[] = new Violation(
                    $i + 1,
                    'method_naming',
                    \sprintf('متد «%s» snake_case است؛ PSR-12: camelCase', $m[1]),
                    Severity::Warning,
                );
            }
        }

        return $found;
    }

    /** @return Violation[] */
    private function checkTrailingWhitespace(array $lines): array
    {
        $found = [];

        foreach ($lines as $i => $line) {
            if (\trim($line) !== '' && \rtrim($line) !== $line) {
                $found[] = new Violation(
                    $i + 1,
                    'trailing_whitespace',
                    'فضای خالی انتهای خط — git diff آلوده می‌کند',
                    Severity::Info,
                );
            }
        }

        return $found;
    }

    /**
     * خروجی CI: اگر حتی یک ERROR باشد باید false برگردد
     * (درست مثل exit code های phpcs / pint)
     */
    public function passes(array $violations): bool
    {
        foreach ($violations as $violation) {
            if ($violation->severity === Severity::Error) {
                return false;
            }
        }

        return true;
    }
}
