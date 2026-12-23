# هسته ۳ — Architecture (معماری نرم‌افزار)

> **راهنمای فارسی هستهٔ معماری — بازسازی کوچک قلب لاراول در ۶ فایل**
>
> پروژهٔ همراه: **MicroKernel** — یک اسکلت کامل MVC با Service Container،
> Router، Middleware Pipeline و کنترلرِ نازک. جریان درخواست دقیقاً همان
> چرخهٔ لاراول است: `Request → Router → Middleware → Controller → Response`.

---

## ۱) معماری لایه‌ای که این هسته پیاده می‌کند

```
        HTTP (ورودی دنیای بیرون)
                 │
        ┌────────▼────────┐
        │   Kernel        │  هماهنگی چرخه (app/Http/Kernel در لاراول)
        ├─────────────────┤
        │   Middleware     │  تقاطع‌های عرضی: auth، لاگ، CORS، زمان‌سنج
        ├─────────────────┤
        │   Router         │  کدام کنترلر؟ با چه پارامترهایی؟
        ├─────────────────┤
        │   Controller     │  نازک — فقط هماهنگی، بدون منطق
        ├─────────────────┤
        │   Service        │  منطق دامنه (OrderService)
        ├─────────────────┤
        │   Repository     │  قرارداد داده (interface) + پیاده‌سازی
        └─────────────────┘
                 │
        Container (در همهٔ لایه‌ها وابستگی‌ها را می‌سازد و تزریق می‌کند)
```

**قانون طلایی جریان وابستگی:** هر لایه فقط لایهٔ پایین‌تر را می‌شناسد، و
همیشه **قرارداد** (interface) را می‌خواهد نه پیاده‌سازی را — این همان
Dependency Inversion است که Repository هنا نشان می‌دهد.

## ۲) نگاشت فایل به معادل لاراول

| فایل | معادل در Laravel |
|---|---|
| `src/Container.php` | `Illuminate\Container\Container` (bind/singleton/make) |
| `src/Router.php` | `Illuminate\Routing\Router` + `routes/api.php` |
| `src/Pipeline.php` | `Illuminate\Pipeline\Pipeline` (موتور middleware) |
| `src/Kernel.php` | `app/Http/Kernel.php` + `bootstrap/app.php` |
| `src/Http.php` | `Request` / `Response` فسادهای لاراول |
| `src/OrderFeature.php` | Controller + Service + Repository یکجا برای دمو |

## ۳) مهم‌ترین تصمیم‌های طراحی و چرایی‌شان

### ۳.۱ Container = چسب معماری
```php
$container->singleton(OrderRepository::class, InMemoryOrderRepository::class);
```
- یک خط عوض کنید، کل برنامه با دیتابیس/In-memory/fake تست کار می‌کند.
- **auto-wiring:** `OrderController` سازنده‌اش `OrderService` می‌خواهد؛
  `OrderService` خودش `OrderRepository`. `Container::make(OrderController::class)`
  کل زنجیره را بازگشتی می‌سازد — بدون `new` نوشتن در هیچ‌جای کد.

### ۳.۲ Middleware به‌صورت Pipeline «پیازی»
```php
// هر لایه قبلِ next کارش را انجام می‌دهد و بعد از پاسخ هم می‌تواند
function (Request $req, callable $next): Response {
    $start = microtime(true);          // قبل: رفت
    $result = $next($req);             // برو به قلبِ امر
    printf('%.2f ms', ...);            // برگشت: دوباره کار کن
    return $result;
}
```
همین ساختار است که در لاراول `auth`، `throttle` و `log` را ممکن می‌کند.

### ۳.۳ Controller نازک، Service چاق
```php
public function show(Request $request, array $params): Response
{
    $order = $this->service->findOrder($params['id']);   // منطق اینجا نیست
    return $order ? Response::json($order) : Response::json(['error' => '...'], 404);
}
```
کنترلری که SQL یا شرط بیزینس دارد در تست قابل اجرا نیست — چون HTTP لازم دارد.
سرویس با آرایه/DTO تست می‌شود بدون وب.

## ۴) نحوهٔ اجرا

```bash
cd 03-architecture
php demo.php
```

خروجی: چرخهٔ کامل ۴ request (GET/POST/404-سرویس/404-روت) با لاگ و
زمان‌سنجِ middleware دیده می‌شود.

## ۵) اصولی که باید از این هسته ببری

1. **جریان وابستگی به پایین + قراردادها به بالا.** `OrderService` هرگز
   `InMemoryOrderRepository` را نمی‌شناسد، فقط `OrderRepository` (interface) را.
2. **هر کلاس یک دلیل برای تغییر** (SRP): Router فقط تطبیق می‌کند، Pipeline
   فقط لایه می‌چیند، Kernel فقط هماهنگ می‌کند.
3. **خطای صریح به‌جای null خاموش:** پارامتر تزریق‌ناپذیر → Exception با پیام
   فارسی، نه `null` که سه لایه بعدتر منفجر شود.
4. **تست‌پذیری از روز اول:** `singleton(OrderRepository::class, FakeRepo::class)`
   و کل چرخه بدون دیتابیس تست می‌شود.

## ۶) تمرین برای تو

- یک middleware `auth` بنویس که اگر هدر `Authorization` نبود، قبل از
  controller یک `Response::json(['error' => 'unauthorized'], 401)` برگرداند.
- Router را با پشتیبانی از محدود کردن پارامتر (`{id:\d+}`) گسترش کن.
- `Container` را طوری کامل کن که Closure ها را contextual bind کند —
  یعنی برای دو consumer مختلف از یک interface دو پیاده‌سازی متفاوت بدهد.
