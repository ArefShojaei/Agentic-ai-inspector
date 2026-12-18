<?php

declare(strict_types=1);

/**
 * توکنایزر زبان جستجو: رشته‌ی خام → توکن‌ها.
 * انواع: number (عدد)، string (رشته‌ی داخل "..."، مثلاً نام برند فارسی)،
 * op (عملگر > < >= <= =)، colon (نوشتار کوتاهِ برابری: brand:"سامسونگ")،
 * lparen/rparen (گروه‌بندی)، ident (نام فیلد و کلیدواژه‌ی AND/OR).
 */
final class QueryTokenizer
{
    /** @return list<array{0: string, 1: float|string}> */
    public static function tokenize(string $input): array
    {
        $tokens = [];
        $length = strlen($input);
        $i = 0;

        while ($i < $length) {
            $ch = $input[$i];

            if (ctype_space($ch)) {
                $i++;
                continue;
            }

            // رشته‌ی نقل‌قولی: brand:"سامسونگ" — تا نقل‌قول بعدی
            if ($ch === '"') {
                $end = strpos($input, '"', $i + 1);

                if ($end === false) {
                    throw new InvalidArgumentException('نقل‌قول باز شده اما بسته نشده است');
                }

                $tokens[] = ['string', substr($input, $i + 1, $end - $i - 1)];
                $i = $end + 1;
                continue;
            }

            // عملگرهای دوکاراکتری قبل از تک‌کاراکتری
            $twoChars = substr($input, $i, 2);

            if ($twoChars === '>=' || $twoChars === '<=') {
                $tokens[] = ['op', $twoChars];
                $i += 2;
                continue;
            }

            if (str_contains('<>=', $ch)) {
                $tokens[] = ['op', $ch];
                $i++;
                continue;
            }

            if ($ch === '(') {
                $tokens[] = ['lparen', $ch];
                $i++;
                continue;
            }

            if ($ch === ')') {
                $tokens[] = ['rparen', $ch];
                $i++;
                continue;
            }

            // جداکننده‌ی برابری کوتاه: brand:"سامسونگ"
            if ($ch === ':') {
                $tokens[] = ['colon', $ch];
                $i++;
                continue;
            }

            // عدد: 100000 یا 4.5
            if (ctype_digit($ch)) {
                $j = $i;

                while ($j < $length && (ctype_digit($input[$j]) || $input[$j] === '.')) {
                    $j++;
                }

                $number = (float) substr($input, $i, $j - $i);
                $tokens[] = ['number', $number === (int) $number ? (int) $number : $number];
                $i = $j;
                continue;
            }

            // شناسه: نام فیلد (price) و کلیدواژه‌ها (AND / OR)
            if (ctype_alpha($ch) || $ch === '_') {
                $j = $i;

                while ($j < $length && (ctype_alnum($input[$j]) || $input[$j] === '_')) {
                    $j++;
                }

                $tokens[] = ['ident', substr($input, $i, $j - $i)];
                $i = $j;
                continue;
            }

            throw new InvalidArgumentException("کاراکتر ناشناخته در عبارت جستجو: «{$ch}»");
        }

        return $tokens;
    }
}
