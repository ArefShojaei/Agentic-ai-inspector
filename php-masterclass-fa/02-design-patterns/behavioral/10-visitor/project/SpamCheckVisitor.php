<?php

declare(strict_types=1);

/**
 * بازدیدکننده‌ی ۲: بررسی اسپم.
 * کامنت‌های دارای کلمات مشکوک یا لینک را با ذکر عمق گزارش می‌کند.
 */
final class SpamCheckVisitor implements CommentVisitor
{
    private const SUSPICIOUS = ['تخفیف ویژه', 'کلیک کنید', 'درآمد میلیونی', 'http'];

    /** @var array<int, string> عمق => گزارش */
    public array $flagged = [];

    public function visitComment(Comment $comment, int $depth): void
    {
        foreach (self::SUSPICIOUS as $word) {
            if (str_contains($comment->text, $word)) {
                $this->flagged[] = sprintf(
                    'عمق %d | نویسنده «%s» | علت: «%s»',
                    $depth,
                    $comment->author,
                    $word,
                );

                return; // یک دلیل کافی است
            }
        }
    }

    public function report(): string
    {
        if ($this->flagged === []) {
            return 'کامنت اسپمی پیدا نشد.';
        }

        return 'کامنت‌های مشکوک:' . PHP_EOL . '  '
            . implode(PHP_EOL . '  ', $this->flagged);
    }
}
