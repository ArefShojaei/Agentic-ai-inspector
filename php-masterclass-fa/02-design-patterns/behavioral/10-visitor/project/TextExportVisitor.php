<?php

declare(strict_types=1);

/**
 * بازدیدکننده‌ی ۱: صادرکردن درخت کامنت به متن تورفته‌ی خوانا.
 * عملیاتی «جدید» که بدون یک خط تغییر در Comment نوشته شد.
 */
final class TextExportVisitor implements CommentVisitor
{
    private string $output = '';

    public function visitComment(Comment $comment, int $depth): void
    {
        $indent = str_repeat('    ', $depth); // تورفتگی بر اساس عمق
        $this->output .= sprintf(
            "%s↳ %s: %s%s",
            $indent,
            $comment->author,
            $comment->text,
            PHP_EOL,
        );
    }

    public function result(): string
    {
        return $this->output;
    }
}
