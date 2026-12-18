<?php

declare(strict_types=1);

/**
 * دموی مینیمال Data Mapper — همه‌چیز در یک فایل.
 * موجودیت Post هیچ چیزی از ذخیره‌سازی نمی‌داند؛ PostMapper ترجمه‌ی دو طرفه را انجام می‌دهد.
 */

/** جدول آرایه‌ای ساده */
final class PostsTable
{
    /** @var array<int, array<string, mixed>> */
    private array $rows = [];
    private int $nextId = 1;

    public function insert(array $row): int
    {
        $id = $this->nextId++;
        $row['id'] = $id;
        $this->rows[$id] = $row;

        return $id;
    }

    public function byId(int $id): ?array
    {
        return $this->rows[$id] ?? null;
    }
}

/** موجودیت خالص — فقط رفتار دامنه */
final class Post
{
    private ?int $id = null;

    public function __construct(
        private string $title,
        private string $slug,
    ) {
    }

    public static function write(string $title): self
    {
        return new self($title, strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title) ?? '', '-')));
    }

    public function rename(string $title): void
    {
        $this->title = $title; // منطق دامنه؛ هیچ اثری از SQL نیست
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function assignId(int $id): void
    {
        $this->id ??= $id;
    }
}

/** Mapper — تنها جایی که «شکل ذخیره‌سازی» را می‌داند */
final class PostMapper
{
    public function __construct(
        private readonly PostsTable $table,
    ) {
    }

    public function save(Post $post): void
    {
        if ($post->id() === null) {
            $post->assignId($this->table->insert([
                'title' => $post->title(), // نگاشت صفت‌ها به ستون‌ها
                'slug'  => $post->slug(),
            ]));

            return;
        }
        // (در دموی کوچک، update را نداریم؛ در پروژه‌ی اصلی هست)
    }

    public function find(int $id): ?Post
    {
        $row = $this->table->byId($id);
        if ($row === null) {
            return null;
        }

        $post = Post::write($row['title']); // بازسازی موجودیت از رکورد
        $post->assignId((int) $row['id']);

        return $post;
    }
}

// ----- اجرای دمو -----
$table = new PostsTable();
$mapper = new PostMapper($table);

$post = Post::write('Data Mapper in PHP');
$mapper->save($post);
echo "ذخیره شد با شناسه {$post->id()} و slug «{$post->slug()}»\n";

$loaded = $mapper->find($post->id());
$loaded->rename('Data Mapper در PHP');
echo "عنوان پس از بازسازی و تغییر: {$loaded->title()}\n";
