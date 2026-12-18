<?php

declare(strict_types=1);

/** بازدیدکننده‌ی درخت کامنت: یک متد برای هر نوع گره */
interface CommentVisitor
{
    public function visitComment(Comment $comment, int $depth): void;
}
