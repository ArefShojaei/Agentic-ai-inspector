# ماژول Core — هسته‌ی برنامه (قلب فریمورک شما)

## چی هست؟
زیرساخت HTTP و معماری برنامه: همان چیزی که هر فریمورکی (Laravel/Symfony)
قبل از هر فیچری به آن نیاز دارد. این ماژول مثل «موتور» است و بقیه‌ی
ماژول‌ها مثل «قطعات» روی آن سوار می‌شوند.

## فایل‌ها و نقش هرکدام
| فایل | نقش |
|---|---|
| `Application.php` | نقطه‌ی شروع برنامه؛ کانتینر + چرخه‌ی درخواست (Request→Router→Middleware→Controller→Response) |
| `Container.php` | کانتینر تزریق وابستگی؛ ساخت خودکار اشیا با Reflection |
| `Router.php` | مسیریابی با پارامتر `{id}`، گروه‌بندی، نام‌گذاری مسیر |
| `Request.php` / `Response.php` | شیءهای تمیز HTTP به‌جای $_GET/$_POST |
| `MiddlewarePipeline.php` | زنجیره‌ی میدل‌ویرها به سبک «پیاز» |
| `Config.php` / `Env.php` | تنظیمات با کلید نقطه‌دار + فایل .env |
| `Events/EventDispatcher.php` | سیستم رویداد (Observer) — قلب اتصال loosened ماژول‌ها |
| `Exceptions/*` | سلسله‌مراتب استثنا با کد HTTP (401/403/404/422/429) |
| `Middleware/*` | CSRF، هدرهای امنیتی، CORS آماده |

## مثال استفاده
```php
$app = Application::create(__DIR__);
$app->registerProviders([AppServiceProvider::class]);

$router = $app->get(Router::class);
$router->get('/posts/{id:\d+}', [PostController::class, 'show']);

$response = $app->handle(Request::capture());
```

## در پروژه‌ی واقعی به چه دردی می‌خورد؟
- هر API و سایت PHP به این‌ها نیاز دارد؛ به‌جای Laravel فقط «پوسته» بگیرید
- فهم عمیق اینکه لاراول زیر کاپوت چه می‌کند (نگرش شما به فریمورک عوض می‌شود)

## فیچرهایی که می‌توانید با آن بسازید
- API اختصاصی، سایت چندزبانه، هر وب‌اپی که مسیر و درخواست دارد
- سیستم پلاگین (روی Event Dispatcher)، لایه‌ی admin جدا
