<?php

declare(strict_types=1);

/**
 * درخت جستجوی دودویی (Binary Search Tree)
 *
 * خاصیت BST: همه‌ی کلیدهای زیردرخت چپ < کلید گره < همه‌ی کلیدهای زیردرخت راست.
 * نتیجه: پیمایش in-order همیشه مرتب است.
 *
 * جدول پیچیدگی (درخت متوازن):
 * | عملیات | پیچیدگی | بدترین حالت (درخت زرده/نامتوازن) |
 * |--------|---------|-------------------------------|
 * | insert / search / delete | O(log n) | O(n) — مثل لیست پیوندی! |
 * | min / max | O(log n) | O(n) |
 * | پیمایش‌ها (traverse) | O(n) | O(n) |
 * | height | O(n) | O(n) |
 */

final class BstNode
{
    public ?BstNode $left = null;
    public ?BstNode $right = null;

    public function __construct(
        public readonly string $key,
        public mixed $value,
    ) {
    }
}

final class BinarySearchTree
{
    private ?BstNode $root = null;
    private int $size = 0;

    public function insert(string $key, mixed $value): void
    {
        if ($this->root === null) {
            $this->root = new BstNode($key, $value);
            $this->size++;
            return;
        }
        $node = $this->root;
        while (true) {
            $cmp = $key <=> $node->key;
            if ($cmp === 0) {
                $node->value = $value; // کلید تکراری: بروزرسانی
                return;
            }
            if ($cmp < 0) {
                if ($node->left === null) {
                    $node->left = new BstNode($key, $value);
                    $this->size++;
                    return;
                }
                $node = $node->left;
            } else {
                if ($node->right === null) {
                    $node->right = new BstNode($key, $value);
                    $this->size++;
                    return;
                }
                $node = $node->right;
            }
        }
    }

    /** مقدار کلید یا null — جستجوی تکراری از ریشه */
    public function search(string $key): mixed
    {
        return $this->searchWithSteps($key)['value'];
    }

    /** @return array{found: bool, steps: int, value: mixed} — برای شمردن گام‌های جستجو */
    public function searchWithSteps(string $key): array
    {
        $node = $this->root;
        $steps = 0;
        while ($node !== null) {
            $steps++;
            $cmp = $key <=> $node->key;
            if ($cmp === 0) {
                return ['found' => true, 'steps' => $steps, 'value' => $node->value];
            }
            $node = $cmp < 0 ? $node->left : $node->right;
        }
        return ['found' => false, 'steps' => $steps, 'value' => null];
    }

    /** حذف کلید؛ سه حالت: برگ، یک فرزند، دو فرزند (جانشین = کمینه‌ی زیردرخت راست) */
    public function delete(string $key): bool
    {
        $parent = null;
        $node = $this->root;
        while ($node !== null && $node->key !== $key) {
            $parent = $node;
            $node = ($key <=> $node->key) < 0 ? $node->left : $node->right;
        }
        if ($node === null) {
            return false; // نبود
        }
        if ($node->left !== null && $node->right !== null) {
            // کمینه‌ی زیردرخت راست (جانشین in-order)
            $succParent = $node;
            $succ = $node->right;
            while ($succ->left !== null) {
                $succParent = $succ;
                $succ = $succ->left;
            }
            // گره‌ی جانشین را به‌جای گره‌ی حذف‌شده می‌گذاریم (کلید readonly است؛ کپی ممنوع!)
            // succ حداکثر یک فرزندِ راست دارد.
            $this->replaceChild($parent, $node, $succ);
            $succ->left = $node->left;
            if ($succ !== $node->right) {
                $succParent->left = $succ->right; // فرزندِ راستِ جانشین را وصل می‌کنیم
                $succ->right = $node->right;
            }
        } else {
            $child = $node->left ?? $node->right;
            $this->replaceChild($parent, $node, $child);
        }
        $this->size--;
        return true;
    }

    private function replaceChild(?BstNode $parent, BstNode $old, ?BstNode $new): void
    {
        if ($parent === null) {
            $this->root = $new;
        } elseif ($parent->left === $old) {
            $parent->left = $new;
        } else {
            $parent->right = $new;
        }
    }

    /** کمینه — همیشه چپ‌ترین گره */
    public function min(): string
    {
        $this->assertNotEmpty();
        $node = $this->root;
        while ($node->left !== null) {
            $node = $node->left;
        }
        return $node->key;
    }

    /** بیشینه — همیشه راست‌ترین گره */
    public function max(): string
    {
        $this->assertNotEmpty();
        $node = $this->root;
        while ($node->right !== null) {
            $node = $node->right;
        }
        return $node->key;
    }

    /** @return array<string, mixed> پیمایش in-order — کلیدها صعودی */
    public function inOrder(): array
    {
        $out = [];
        $this->walkInOrder($this->root, $out);
        return $out;
    }

    /** @return array<string, mixed> پیمایش pre-order (اول والد، بعد فرزندان) */
    public function preOrder(): array
    {
        $out = [];
        $this->walkPreOrder($this->root, $out);
        return $out;
    }

    /** @return array<string, mixed> پیمایش post-order (اول فرزندان، بعد والد) */
    public function postOrder(): array
    {
        $out = [];
        $this->walkPostOrder($this->root, $out);
        return $out;
    }

    /** ارتفاع درخت (تعداد یال‌ها در طول‌ترین مسیر) — شاخصِ توازن */
    public function height(): int
    {
        return $this->computeHeight($this->root) - 1;
    }

    public function count(): int
    {
        return $this->size;
    }

    /** @param array<string, mixed> $out */
    private function walkInOrder(?BstNode $node, array &$out): void
    {
        if ($node === null) {
            return;
        }
        $this->walkInOrder($node->left, $out);
        $out[$node->key] = $node->value;
        $this->walkInOrder($node->right, $out);
    }

    /** @param array<string, mixed> $out */
    private function walkPreOrder(?BstNode $node, array &$out): void
    {
        if ($node === null) {
            return;
        }
        $out[$node->key] = $node->value;
        $this->walkPreOrder($node->left, $out);
        $this->walkPreOrder($node->right, $out);
    }

    /** @param array<string, mixed> $out */
    private function walkPostOrder(?BstNode $node, array &$out): void
    {
        if ($node === null) {
            return;
        }
        $this->walkPostOrder($node->left, $out);
        $this->walkPostOrder($node->right, $out);
        $out[$node->key] = $node->value;
    }

    private function computeHeight(?BstNode $node): int
    {
        if ($node === null) {
            return 0;
        }
        return 1 + max($this->computeHeight($node->left), $this->computeHeight($node->right));
    }

    private function assertNotEmpty(): void
    {
        if ($this->root === null) {
            throw new RuntimeException('درخت خالی است');
        }
    }
}
