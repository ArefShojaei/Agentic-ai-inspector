<?php

declare(strict_types=1);

namespace Mini\Http;

use Mini\Core\{AppError, ForbiddenError, RouteNotFoundError, ValidationError};
use Mini\Cms\{ArticleService, CategoryService, CommentService, LikeService};
use function Mini\Auth\{gate, can};
use Mini\Validation\Validator;

/**
 * Controller System (#6) — منطق مسیرها + اعمال Gate/Policy
 */
final class Controllers
{
    public function __construct(
        private readonly ArticleService $articles,
        private readonly CategoryService $categories,
        private readonly CommentService $comments,
        private readonly LikeService $likes,
        private readonly \Mini\Auth\AuthService $auth,
        private readonly \Mini\Queue\Queue $queue,
    ) {}

    public function health(): array
    {
        return ['status' => 'ok', 'app' => 'MiniFW-PHP'];
    }

    // ---------------- Auth ----------------
    public function register(Context $ctx): array
    {
        $data = (new Validator([
            'name' => ['required', 'min:3'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed:password_confirm'],
        ]))->validate($ctx->request->body);

        $user = $this->auth->register(...[
            'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
        ]);
        // Queue (#169): ایمیل پس از پاسخ — کاربر معطل نمی‌شود
        $this->queue->push('email.welcome', function (array $p): void {
            echo "  📧 (queue) ایمیل خوش‌آمد به {$p['email']}\n";
        }, ['email' => $data['email']]);
        return ['message' => 'ثبت‌نام موفق', 'user' => $user];
    }

    public function login(Context $ctx): array
    {
        $data = (new Validator([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]))->validate($ctx->request->body);
        return $this->auth->login($data['email'], $data['password']);
    }

    public function logout(Context $ctx): array
    {
        $token = $ctx->request->header('x-auth-token') ?? '';
        return ['loggedOut' => $this->auth->logout($token)];
    }

    public function me(Context $ctx): array
    {
        return ['user' => $ctx->user];
    }

    // ---------------- Articles ----------------
    public function listArticles(Context $ctx): array
    {
        return $this->articles->published($ctx->request->query);
    }

    public function showArticle(Context $ctx): array
    {
        return $this->articles->read($ctx->request->params['id']);
    }

    public function createArticle(Context $ctx): array
    {
        if (!gate($ctx->user, 'article.create')) {
            throw new ForbiddenError('برای ساخت مقاله مجوز ندارید');
        }
        $data = (new Validator([
            'title' => ['required', 'min:3', 'max:120'],
            'content' => ['required', 'min:10'],
            'categoryId' => ['numeric'],
        ]))->validate($ctx->request->body);
        return $this->articles->create($ctx->userId(), $data);
    }

    public function updateArticle(Context $ctx): array
    {
        $data = (new Validator([
            'title' => ['min:3'],
            'content' => ['min:10'],
        ]))->validate($ctx->request->body);
        return $this->articles->updateFor($ctx->request->params['id'], $data, (array) $ctx->user);
    }

    public function deleteArticle(Context $ctx): array
    {
        $this->articles->deleteFor($ctx->request->params['id'], (array) $ctx->user);
        return ['deleted' => true];
    }

    public function publishArticle(Context $ctx): array
    {
        return $this->articles->publish($ctx->request->params['id'], (array) $ctx->user);
    }

    // ---------------- Social ----------------
    public function addComment(Context $ctx): array
    {
        $data = (new Validator(['content' => ['required', 'min:2']]))->validate($ctx->request->body);
        $comment = $this->comments->add($ctx->request->params['id'], $ctx->userId(), $data['content']);
        return ['message' => 'دیدگاه ثبت شد و منتظر تأیید است', 'comment' => $comment];
    }

    public function listComments(Context $ctx): array
    {
        return ['data' => $this->comments->forArticle($ctx->request->params['id'])];
    }

    public function moderateComment(Context $ctx): array
    {
        $decision = (string) ($ctx->request->body['decision'] ?? '');
        return $this->comments->moderate($ctx->request->params['id'], $decision, (array) $ctx->user);
    }

    public function toggleLike(Context $ctx): array
    {
        return $this->likes->toggle($ctx->request->params['id'], $ctx->userId());
    }

    // ---------------- Categories ----------------
    public function listCategories(): array
    {
        return ['data' => $this->categories->all()];
    }

    public function createCategory(Context $ctx): array
    {
        $data = (new Validator(['name' => ['required', 'min:2']]))->validate($ctx->request->body);
        return $this->categories->create($data['name']);
    }

    // ---------------- Admin (#54) ----------------
    public function dashboard(): array
    {
        return [
            'articles' => $this->articles instanceof ArticleService
                ? $this->articleCount() : 0,
            'pendingComments' => count($this->comments->pending()),
            'users' => count($this->auth->all()),
        ];
    }

    public function pendingComments(): array
    {
        return ['data' => $this->comments->pending()];
    }

    private int $articleCountCache = -1;

    private function articleCount(): int
    {
        if ($this->articleCountCache === -1) {
            $this->articleCountCache = (int) ($this->articles->published(['perPage' => 1000])['meta']['total'] ?? 0);
        }
        return $this->articleCountCache;
    }
}
