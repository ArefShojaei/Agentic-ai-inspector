<?php

/**
 * مدیر طرح‌واره (Schema Builder)
 * ---------------------------------
 * ساخت و تغییر جداول دیتابیس با کد PHP به‌جای نوشتن SQL خام:
 *
 *   $schema->create('posts', function (Blueprint $table) {
 *       $table->id();
 *       $table->string('title');
 *       $table->text('body')->nullable();
 *       $table->timestamps();  // created_at + updated_at
 *   });
 *
 * نکته‌ی آموزشی:
 *   این همان کاری است که Migrationهای لاراول انجام می‌دهند؛
 *   هدف: «نسخه‌بندی ساختار دیتابیس» مثل نسخه‌بندی کد.
 *
 * چرا Blueprint؟
 *   SQL زبان خوبی برای این کار نیست وقتی می‌خواهی بین SQLite و MySQL
 *  便携 باشد؛ Blueprint تفاوت‌های نوع داده را مخفی می‌کند.
 */

declare(strict_types=1);

namespace App\Database;

class Blueprint
{
    /** ستون‌ها: name => definition */
    private array $columns = [];

    public function id(string $name = 'id'): void
    {
        $this->columns[] = "{$name} INTEGER PRIMARY KEY AUTOINCREMENT";
    }

    public function string(string $name, ?int $length = null): self
    {
        $this->columns[] = "{$name} VARCHAR" . ($length !== null ? "({$length})" : '');
        return $this;
    }

    public function text(string $name): self
    {
        $this->columns[] = "{$name} TEXT";
        return $this;
    }

    public function integer(string $name): self
    {
        $this->columns[] = "{$name} INTEGER";
        return $this;
    }

    public function boolean(string $name): self
    {
        $this->columns[] = "{$name} INTEGER DEFAULT 0"; // SQLite بولین ندارد؛ 0/1
        return $this;
    }

    public function decimal(string $name, int $precision = 10, int $scale = 2): self
    {
        $this->columns[] = "{$name} NUMERIC({$precision}, {$scale})";
        return $this;
    }

    public function foreignId(string $name): self
    {
        $this->columns[] = "{$name} INTEGER";
        return $this;
    }

    /** کلید خارجی — روی رابطه‌ی بین جداول نظم می‌گذارد */
    public function foreign(string $column, string $referencesTable, string $referencesColumn = 'id'): self
    {
        $this->columns[] = "FOREIGN KEY ({$column}) REFERENCES {$referencesTable}({$referencesColumn})";
        return $this;
    }

    /**
     * افزودن UNIQUE به ستون.
     * بدون نام → آخرین ستونِ تعریف‌شده (برای زنجیره: $t->string('x')->unique())
     * با نام → همان ستون پیدا و UNIQUE می‌شود.
     */
    public function unique(?string $name = null): self
    {
        if ($name === null) {
            $last = array_key_last($this->columns);
            $this->columns[$last] .= ' UNIQUE';
            return $this;
        }

        foreach ($this->columns as $i => $column) {
            if (str_starts_with($column, $name . ' ')) {
                $this->columns[$i] = $column . ' UNIQUE';
                break;
            }
        }
        return $this;
    }

    public function nullable(): self
    {
        $last = array_key_last($this->columns);
        $this->columns[$last] .= ' NULL';
        return $this;
    }

    public function default(mixed $value): self
    {
        $last = array_key_last($this->columns);
        $rendered = is_string($value) ? "'{$value}'" : var_export($value, true);
        $this->columns[$last] .= " DEFAULT {$rendered}";
        return $this;
    }

    public function timestamps(): void
    {
        $this->columns[] = "created_at DATETIME DEFAULT (datetime('now'))";
        $this->columns[] = "updated_at DATETIME";
    }

    /** خروجی SQL بخش ستون‌ها */
    public function toSql(): string
    {
        return implode(', ', $this->columns);
    }
}
