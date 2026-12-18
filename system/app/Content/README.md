# ماژول Content — سیستم محتوا (CMS)

## چی هست؟
چرخه‌ی کامل محتوا: Draft → Review → Published (State Machine کوچک).

## فایل‌ها
| فایل | نقش |
|---|---|
| `PostService.php` | CRUD پست + انتقال وضعیت با رویداد (`post.published` و …) |
| `SlugGenerator.php` | slug یکتا و فارسی: «آموزش PHP» → `آموزش-php` (SEO) |
| `SeoService.php` | متا تگ + Open Graph + robots |
| `CategoryService.php` | دسته‌بندی درختی |
| `TagService.php` | many-to-many + Tag Cloud |
| `CommentService.php` | نظر درختی + صف بررسی (Moderation) |
| `RevisionService.php` | snapshot نسخه‌ها (مثل ویکی‌پدیا) — undo ممکن است |

## مثال
```php
$post = $posts->create($authorId, ['title' => '...', 'body' => '...']);
$posts->transition($post['id'], PostService::STATUS_PUBLISHED);
$tags->syncPostTags($post['id'], ['php', 'queue']);
$meta = $seo->metaForPost($post);  // آماده برای layout
```

## فیچرهای قابل ساخت
- بلاگ کامل، مجله‌ی خبری با سردبیر، دانش‌نامه‌ی داخلی، پنل تأیید محتوا
