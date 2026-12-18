<?php

/**
 * کلاس پایه‌ی مدل (Base Model / Mini-ORM)
 * -------------------------------------------
 * Maping خودکار بین جدول دیتابیس و اشیای PHP.
 *
 * یک مدل فعال (Active Record ساده‌شده — همان سبک Eloquent):
 *
 *   class Post extends Model {
 *       protected string $table = 'posts';
 *       protected array $fillable = ['title', 'body', 'user_id'];
 *   }
 *
 *   $post = Post::create(['title' => 'سلام', 'body' => '...']);
 *   $post->title = 'تغییر عنوان';
 *   $post->save();
 *   $post->delete();
 *
 * مفاهیم پیاده‌سازی‌شده:
 *   - fillable: جلوگیری از Mass Assignment (حمله‌ی ارسال فیلد ناخواسته!)
 *   - find / where / first:  قراردادهای دسترسی به داده
 *   - soft delete: حذف منطقی با ستون deleted_at
 *   - timestamps: نگهداری خودکار created_at/updated_at
 *
 * نکته‌ی الگو:
 *   در پروژه‌های بزرگ، الگوی Repository (در ماژول Users) از Active Record
 *   ترجیح داده می‌شود چون تست‌پذیرتر است؛ این‌جا هر دو را می‌بینی.
 */

declare(strict_types=1);

namespace App\Database;

use App\Core\Exceptions\NotFoundException;
use DateTime;
use RuntimeException;

abstract class Model
{
    /** نام جدول — در کلاس فرزند تعیین می‌شود */
    protected string $table = '';

    /** فیلدهای مجاز برای درج/به‌روزرسانی دسته‌ای */
    protected array $fillable = [];

    /** اگر true باشد delete() فقط deleted_at را پر می‌کند */
    protected bool $softDelete = false;

    /** تاریخچه‌ی خودکار created_at / updated_at */
    protected bool $timestamps = true;

    /** مقادیر فعلی ردیف */
    protected array $attributes = [];

    /** آیا این مدل در دیتابیس وجود دارد (برای تشخیص INSERT/UPDATE) */
    protected bool $exists = false;

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    // ------------------------------------------------------------------
    // API استاتیک — شبیه Eloquent
    // ------------------------------------------------------------------

    public static function query(): QueryBuilder
    {
        $model = new static();
        return $model->newQuery();
    }

    /** پیدا کردن با id — یا 404 */
    public static function find(int $id): ?static
    {
        $row = static::query()->where('id', $id)->first();
        return $row === null ? null : (new static())->hydrate($row);
    }

    public static function findOrFail(int $id): static
    {
        $model = static::find($id);
        if ($model === null) {
            throw new NotFoundException(static::class . " with id {$id} not found.");
        }
        return $model;
    }

    /** همه‌ی ردیف‌ها (با حذف‌شده‌های منطقی کنار گذاشته شده) */
    public static function all(): array
    {
        return array_map(
            static fn(array $row): static => (new static())->hydrate($row),
            static::query()->get()
        );
    }

    /** ساخت رکورد جدید در دیتابیس */
    public static function create(array $attributes): static
    {
        $model = new static($attributes);
        $model->save();
        return $model;
    }

    // ------------------------------------------------------------------
    // عملیات روی نمونه
    // ------------------------------------------------------------------

    /** پر کردن امن فیلدها (فقط fillableها) — بار اول وجود خارجی را دور می‌ریزد */
    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, $this->fillable, true)) {
                $this->attributes[$key] = $value;
            }
        }
        return $this;
    }

    /** ذخیره: اگر وجود دارد UPDATE وگرنه INSERT */
    public function save(): self
    {
        if ($this->table === '') {
            throw new RuntimeException('Model $table is not set in ' . static::class);
        }

        $data = array_intersect_key($this->attributes, array_flip($this->fillable));

        if ($this->timestamps) {
            $now = (new DateTime())->format('Y-m-d H:i:s');
            $data['updated_at'] = $now;
            if (!$this->exists) {
                $data['created_at'] = $now;
            }
        }

        if ($this->exists) {
            $this->newQuery()->where('id', $this->attributes['id'])->update($data);
        } else {
            $id = $this->newQuery()->insert($data);
            $this->attributes['id'] = $id;
            $this->exists = true;
        }

        return $this;
    }

    /** حذف — منطقی یا فیزیکی */
    public function delete(): void
    {
        if (!$this->exists) {
            return;
        }

        if ($this->softDelete) {
            $this->newQuery()
                ->where('id', $this->attributes['id'])
                ->update(['deleted_at' => (new DateTime())->format('Y-m-d H:i:s')]);
            return;
        }

        $this->newQuery()->where('id', $this->attributes['id'])->delete();
    }

    /** بازیابی رکورد حذف‌شده‌ی منطقی */
    public function restore(): void
    {
        if ($this->softDelete && $this->exists) {
            $this->newQuery()
                ->where('id', $this->attributes['id'])
                ->update(['deleted_at' => null]);
        }
    }

    // ------------------------------------------------------------------
    // دسترسی و کارهای داخلی
    // ------------------------------------------------------------------

    /** خواندن مقدار: $post->title */
    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    /** نوشتن مقدار: $post->title = '...' */
    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    protected function newQuery(): QueryBuilder
    {
        $query = $this->connection()->table($this->table);
        if ($this->softDelete) {
            $query->whereNull('deleted_at'); // حذف‌شده‌ها را مخفی کن
        }
        return $query;
    }

    protected function hydrate(array $row): static
    {
        $this->attributes = $row;
        $this->exists = true;
        return $this;
    }

    protected function connection(): Connection
    {
        return \App\Core\Application::getInstance()->get('db');
    }
}
