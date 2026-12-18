<?php

/**
 * مهاجرت ۰۰۲ — جداول اجتماعی: follows, post_likes, bookmarks,
 * ratings, comments, post_revisions, activities, notifications
 */

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema;
use App\Database\Blueprint;

return Migration::define(
    '002_create_social_tables',
    function (Schema $schema): void {
        // دنبال‌کردن‌ها
        $schema->create('follows', function (Blueprint $t): void {
            $t->foreignId('follower_id');
            $t->foreignId('following_id');
            $t->timestamps();
        });
        $schema->connection()->execute(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_follow_unique ON follows (follower_id, following_id)'
        );

        // لایک‌ها
        $schema->create('post_likes', function (Blueprint $t): void {
            $t->foreignId('post_id');
            $t->foreignId('user_id');
            $t->timestamps();
        });
        $schema->connection()->execute(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_like_unique ON post_likes (post_id, user_id)'
        );

        // ذخیره‌شده‌ها
        $schema->create('bookmarks', function (Blueprint $t): void {
            $t->foreignId('post_id');
            $t->foreignId('user_id');
            $t->timestamps();
        });
        $schema->connection()->execute(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_bookmark_unique ON bookmarks (post_id, user_id)'
        );

        // امتیازها (رأی یکتا به ازای کاربر/منبع)
        $schema->create('ratings', function (Blueprint $t): void {
            $t->id();
            $t->string('resource_type');
            $t->foreignId('resource_id');
            $t->foreignId('user_id');
            $t->integer('score');
            $t->timestamps();
        });
        $schema->connection()->execute(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_rating_unique ON ratings (resource_type, resource_id, user_id)'
        );

        // نظرات (درختی با parent_id)
        $schema->create('comments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('post_id');
            $t->foreignId('user_id');
            $t->foreignId('parent_id');
            $t->text('body');
            $t->string('status')->default('pending');
            $t->timestamps();
        });

        // نسخه‌های پست (Revision History)
        $schema->create('post_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('post_id');
            $t->string('title');
            $t->text('body');
            $t->foreignId('editor_id');
            $t->timestamps();
        });

        // فید فعالیت
        $schema->create('activities', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('actor_id');
            $t->string('verb');
            $t->string('object_type');
            $t->foreignId('object_id');
            $t->text('meta');
            $t->timestamps();
        });

        // اعلان‌ها
        $schema->create('notifications', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id');
            $t->string('title');
            $t->text('message');
            $t->text('meta');
            $t->integer('read_at')->nullable();
            $t->timestamps();
        });
    },
    function (Schema $schema): void {
        foreach (['follows', 'post_likes', 'bookmarks', 'ratings', 'comments', 'post_revisions', 'activities', 'notifications'] as $table) {
            $schema->dropIfExists($table);
        }
    }
);
