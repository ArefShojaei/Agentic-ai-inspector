<?php

declare(strict_types=1);

/**
 * درخت پیشوندی (Trie / Prefix Tree)
 *
 * هر کاراکترِ کلید یک گره است؛ مسیر از ریشه = پیشوندِ کلمه.
 * کلمات هم‌پیشوند، شاخه‌ی مشترک دارند — بعد از پیشوندِ مشترک جدا می‌شوند.
 *
 * جدول پیچیدگی (m = طول کلمه):
 * | عملیات                    | پیچیدگی | توضیح |
 * |---------------------------|---------|-------|
 * | insert / search / delete  | O(m)    | مستقل از تعداد کل کلمات! |
 * | startsWith / wordsWithPrefix | O(p + k) | p طول پیشوند، k تعداد نتایج |
 *
 * برای مقایسه: جستجوی پیشوندی در آرایه = O(n × m) (linear scan روی همه‌ی کلمات).
 */

final class TrieNode
{
    /** @var array<string, TrieNode> کاراکتر بعدی → گره‌ی بعدی */
    public array $children = [];
    public bool $isEnd = false;   // پایان یک کلمه‌ی کامل است؟
    public int $frequency = 0;   // چند بار این کلمه درج شده (برای رتبه‌بندی پیشنهاد)
}

final class Trie
{
    private TrieNode $root;
    private int $distinctWords = 0;

    public function __construct()
    {
        $this->root = new TrieNode();
    }

    /** درج کلمه؛ اگر تکراری باشد فقط فرکانس بالا می‌رود */
    public function insert(string $word): void
    {
        $node = $this->root;
        foreach ($this->chars($word) as $ch) {
            $node = $node->children[$ch] ??= new TrieNode();
        }
        if (!$node->isEnd) {
            $node->isEnd = true;
            $this->distinctWords++;
        }
        $node->frequency++;
    }

    /** آیا این کلمه‌ی کامل درخت است؟ */
    public function search(string $word): bool
    {
        $node = $this->walk($word);
        return $node !== null && $node->isEnd;
    }

    /** آیا کلمه‌ای با این پیشوند وجود دارد؟ */
    public function startsWith(string $prefix): bool
    {
        return $this->walk($prefix) !== null;
    }

    /** @return array<string, int> همه‌ی کلمه‌های کاملِ زیر این پیشوند: کلمه => فرکانس */
    public function wordsWithPrefix(string $prefix): array
    {
        $node = $this->walk($prefix);
        if ($node === null) {
            return [];
        }
        $out = [];
        $this->collect($node, $prefix, $out);
        return $out;
    }

    /** حذف کلمه‌ی کامل؛ شاخه‌های بی‌استفاده هرس می‌شوند */
    public function delete(string $word): bool
    {
        if (!$this->search($word)) {
            return false;
        }
        $this->prune($this->root, $this->chars($word), 0);
        $this->distinctWords--;
        return true;
    }

    /** تعداد کلمات متمایز */
    public function count(): int
    {
        return $this->distinctWords;
    }

    /** گره‌ی انتهایی مسیر یا null */
    private function walk(string $prefix): ?TrieNode
    {
        $node = $this->root;
        foreach ($this->chars($prefix) as $ch) {
            $node = $node->children[$ch] ?? null;
            if ($node === null) {
                return null;
            }
        }
        return $node;
    }

    /** @param array<string, int> $out */
    private function collect(TrieNode $node, string $soFar, array &$out): void
    {
        if ($node->isEnd) {
            $out[$soFar] = $node->frequency;
        }
        foreach ($node->children as $ch => $child) {
            $this->collect($child, $soFar . $ch, $out);
        }
    }

    /** بازگشتی: اگر زیردرخت خالی و انتهای کلمه نیست، گره حذف می‌شود */
    private function prune(TrieNode $node, array $chars, int $i): bool
    {
        if ($i === count($chars)) {
            $node->isEnd = false;
            $node->frequency = 0;
        } else {
            $child = $node->children[$chars[$i]];
            if ($this->prune($child, $chars, $i + 1)) {
                unset($node->children[$chars[$i]]);
            }
        }
        // این گره حذف‌شدنی است اگر نه کلمه‌ای را تمام می‌کند و نه فرزندی دارد
        return !$node->isEnd && $node->children === [];
    }

    /** شکستن رشته‌ی UTF-8 به آرایه‌ی کاراکتر (بدون نیاز به mbstring) */
    private function chars(string $word): array
    {
        return preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
