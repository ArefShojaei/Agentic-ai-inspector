<?php

declare(strict_types=1);

/**
 * کامنت — گره‌ی درخت با فرزندان.
 * accept فقط «خودش را تحویل می‌دهد» و پیمایش فرزندان را هم همین‌جا هدایت می‌کند؛
 * هیچ عملیاتِ خارجی (اکسپورت، اسپم‌چک و...) در این کلاس وجود ندارد.
 */
final class Comment
{
    /** @var Comment[] */
    private array $children = [];

    public function __construct(
        public readonly string $author,
        public readonly string $text,
    ) {
    }

    public function addReply(Comment $reply): self
    {
        $this->children[] = $reply;

        return $this; // برای زنجیره‌کردن
    }

    /** پذیرش بازدیدکننده: خودش، بعد همه‌ی فرزندان (پیمایش عمقی) */
    public function accept(CommentVisitor $visitor, int $depth = 0): void
    {
        $visitor->visitComment($this, $depth);

        foreach ($this->children as $child) {
            $child->accept($visitor, $depth + 1);
        }
    }

    /** @return Comment[] */
    public function children(): array
    {
        return $this->children;
    }
}
