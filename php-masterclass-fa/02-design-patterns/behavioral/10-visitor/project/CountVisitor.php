<?php

declare(strict_types=1);

/**
 * بازدیدکننده‌ی ۳: شمارش گره‌های درخت.
 * کوچک‌ترین عملیات ممکن — چند خط، بدون یک خط تغییر در Comment.
 */
final class CountVisitor implements CommentVisitor
{
    public int $count = 0;

    public function visitComment(Comment $comment, int $depth): void
    {
        $this->count++;
    }
}
