<?php

declare(strict_types=1);

namespace Mini\Cms;

use Mini\Core\{AppError, ForbiddenError, NotFoundError};
use Mini\Events\Dispatcher;
use Mini\Repository\Repository;

/**
 * Article System (#57) + Slug (#72) + Draft/Publish (#69/#70)
 */
final class ArticleService
{
    public function __construct(
        private readonly Repository $repo,
        private readonly Dispatcher $events,
    ) {}

    public static function slugify(string $title): string
    {
        $slug = mb_strtolower(trim($title));
        $slug = preg_replace('/[\s_]+/u', '-', $slug) ?? '';
        $slug = preg_replace('/[^a-z0-9\x{0600}-\x{06FF}-]/u', '', $slug) ?? '';
        $slug = preg_replace('/-{2,}/', '-', $slug) ?? '';
        return trim($slug, '-') ?: 'post';
    }

    public function create(int $userId, array $data): array
    {
        $article = $this->repo->create([
            'title' => $data['title'],
            'slug' => $data['slug'] ?? self::slugify($data['title']),
            'content' => $data['content'] ?? '',
            'categoryId' => $data['categoryId'] ?? null,
            'authorId' => $userId,
            'status' => $data['status'] ?? 'draft',       // Draft System (#69)
            'views' => 0,
        ]);
        $this->events->dispatch('article.created', [
            'articleId' => $article['id'], 'title' => $article['title'],
        ]);
        return $article;
    }

    public function publish(int|string $id, array $user): array
    {
        $article = $this->repo->find($id);
        if ($article === null) throw new NotFoundError('مقاله');
        if (!($user['role'] === 'admin' || $article['authorId'] === $user['id'])) {
            throw new ForbiddenError('فقط نویسنده یا مدیر می‌تواند مقاله را منتشر کند');
        }
        $updated = $this->repo->update($id, ['status' => 'published', 'publishedAt' => date('c')]);
        $this->events->dispatch('article.published', [
            'articleId' => $updated['id'], 'title' => $updated['title'],
        ]);
        return $updated;
    }

    public function read(int|string $id): array
    {
        $article = $this->repo->find($id);
        if ($article === null || $article['status'] !== 'published') {
            throw new NotFoundError('مقاله');
        }
        return $this->repo->update($id, ['views' => $article['views'] + 1]) ?? $article;
    }

    public function published(array $query = []): array
    {
        $filter = ['status' => 'published'];
        if (!empty($query['categoryId'])) $filter['categoryId'] = (int) $query['categoryId'];
        return $this->repo->all([
            'page' => (int) ($query['page'] ?? 1),
            'perPage' => (int) ($query['perPage'] ?? 5),
            'filter' => $filter,
            'search' => $query['q'] ?? null,
            'searchFields' => ['title', 'content'],
            'sort' => ['by' => 'id', 'dir' => 'desc'],
        ]);
    }

    public function updateFor(int|string $id, array $changes, array $user): array
    {
        $article = $this->repo->find($id);
        if ($article === null) throw new NotFoundError('مقاله');
        if (!\Mini\Auth\ArticlePolicy::update($user, $article)) {
            throw new ForbiddenError('اجازه‌ی ویرایش این مقاله را ندارید');
        }
        $updated = $this->repo->update($id, $changes);
        $this->events->dispatch('article.updated', ['articleId' => $id]);
        return $updated ?? $article;
    }

    public function deleteFor(int|string $id, array $user): true
    {
        $article = $this->repo->find($id);
        if ($article === null) throw new NotFoundError('مقاله');
        if (!\Mini\Auth\ArticlePolicy::delete($user, $article)) {
            throw new ForbiddenError('اجازه‌ی حذف این مقاله را ندارید');
        }
        $this->repo->delete($id);                        // Soft Delete (#147)
        $this->events->dispatch('article.deleted', ['articleId' => $id]);
        return true;
    }
}

/**
 * Category System (#58)
 */
final class CategoryService
{
    public function __construct(private readonly Repository $repo) {}

    public function create(string $name): array
    {
        if ($this->repo->all(['filter' => ['name' => $name]])['data'] !== []) {
            throw new AppError('این دسته قبلاً ثبت شده است', 409);
        }
        return $this->repo->create(['name' => $name]);
    }

    public function all(): array
    {
        return $this->repo->all(['perPage' => 100])['data'];
    }
}

/**
 * Comment System (#60) + Moderation (#66)
 */
final class CommentService
{
    public function __construct(
        private readonly Repository $repo,
        private readonly Dispatcher $events,
    ) {}

    public function add(int|string $articleId, int $userId, string $content): array
    {
        if (mb_strlen(trim($content)) < 2) {
            throw new AppError('متن دیدگاه خیلی کوتاه است', 422);
        }
        $comment = $this->repo->create([
            'articleId' => (int) $articleId,
            'userId' => $userId,
            'content' => trim($content),
            'status' => 'pending',                        // تا تأیید مدیر پنهان است
        ]);
        $this->events->dispatch('comment.created', [
            'commentId' => $comment['id'], 'articleId' => $comment['articleId'],
        ]);
        return $comment;
    }

    public function moderate(int|string $id, string $decision, array $user): array
    {
        if (!\Mini\Auth\can($user, 'comment.moderate')) {
            throw new ForbiddenError('برای مدیریت دیدگاه‌ها مجوز ندارید');
        }
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new AppError('تصمیم نامعتبر است', 422);
        }
        $updated = $this->repo->update($id, ['status' => $decision, 'moderatedBy' => $user['id']]);
        if ($updated === null) throw new NotFoundError('دیدگاه');
        return $updated;
    }

    public function forArticle(int|string $articleId): array
    {
        return $this->repo->all([
            'filter' => ['articleId' => (int) $articleId, 'status' => 'approved'],
            'perPage' => 100,
        ])['data'];
    }

    public function pending(): array
    {
        return $this->repo->all(['filter' => ['status' => 'pending'], 'perPage' => 100])['data'];
    }
}

/**
 * Like System (#61)
 */
final class LikeService
{
    public function __construct(
        private readonly Repository $repo,
        private readonly Dispatcher $events,
    ) {}

    public function toggle(int|string $articleId, int $userId): array
    {
        $existing = $this->repo->all([
            'filter' => ['articleId' => (int) $articleId, 'userId' => $userId],
        ])['data'][0] ?? null;

        $liked = false;
        if ($existing !== null) {
            $this->repo->delete($existing['id']);
        } else {
            $this->repo->create(['articleId' => (int) $articleId, 'userId' => $userId]);
            $liked = true;
        }
        $total = count($this->repo->all([
            'filter' => ['articleId' => (int) $articleId], 'perPage' => 1000,
        ])['data']);
        $this->events->dispatch('like.toggled', [
            'articleId' => (int) $articleId, 'userId' => $userId, 'liked' => $liked,
        ]);
        return ['liked' => $liked, 'totalLikes' => $total];
    }
}
