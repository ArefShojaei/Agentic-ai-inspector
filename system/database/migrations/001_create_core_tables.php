<?php

/**
 * مهاجرت ۰۰۱ — جداول اصلی: users, categories, posts, tags, post_tag
 */

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema;
use App\Database\Blueprint;

return Migration::define(
    '001_create_core_tables',
    function (Schema $schema): void {
        // جدول کاربران
        $schema->create('users', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role')->default('member');
            $t->text('bio')->nullable();
            $t->string('avatar')->nullable();
            $t->string('website')->nullable();
            $t->string('totp_secret')->nullable();
            $t->timestamps();
        });

        // دسته‌بندی‌ها (درختی با parent_id)
        $schema->create('categories', function (Blueprint $t): void {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->integer('parent_id')->nullable();
            $t->timestamps();
        });

        // پست‌ها
        $schema->create('posts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id');
            $t->foreignId('category_id');
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('body');
            $t->string('status')->default('draft');
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->timestamps();
            $t->integer('published_at')->nullable();
            $t->integer('deleted_at')->nullable(); // soft delete
        });

        // برچسب‌ها + رابطه‌ی many-to-many
        $schema->create('tags', function (Blueprint $t): void {
            $t->id();
            $t->string('name')->unique();
            $t->string('slug');
            $t->timestamps();
        });

        $schema->create('post_tag', function (Blueprint $t): void {
            $t->foreignId('post_id');
            $t->foreignId('tag_id');
        });

        // کلید یونیک جفتِ (post_id, tag_id) در سطح دیتابیس
        $schema->connection()->execute(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_post_tag_unique ON post_tag (post_id, tag_id)'
        );
    },
    function (Schema $schema): void {
        $schema->dropIfExists('post_tag');
        $schema->dropIfExists('tags');
        $schema->dropIfExists('posts');
        $schema->dropIfExists('categories');
        $schema->dropIfExists('users');
    }
);
