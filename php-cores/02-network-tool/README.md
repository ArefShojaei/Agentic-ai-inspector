# هسته ۲ — Network Tool (ابزار شبکه / HTTP Client)

> **راهنمای فارسی هستهٔ شبکه — کلاینت HTTP فلوئنت به سبک لاراول**
>
> پروژهٔ همراه: **Httpz** — یک HTTP client کوچک با API زنجیره‌ای
> (`withToken()->timeout()->retry()->post()`)، لایهٔ Transport قابل تعویض و
> سرور ساختگی برای تست. این دقیقاً بازسازی کوچک‌شدهٔ `Illuminate\Http\Client`
> (فساد `Http`) لاراول است.

---

## ۱) این هسته چه مشکلی را حل می‌کند؟

هر برنامهٔ امروزی باید با API های بیرونی حرف بزند: درگاه پرداخت، پیامک،
احراز هویت، وب‌هوک. نیازهای واقعی:

- **API خوانا** — پشت سر هم زنجیره‌ای، نه ۱۰ پارامتر پشت سر هم
- **تزریق وابستگی** — کلاس تست بتواند «شبکه» را عوض کند (Transport)
- **تلاش مجدد هوشمند** — فقط برای خطاهای اَمتنا (۵xx/timeout)، نه ۴xx
- **قابل تست بدون اینترنت** — Fake + assertSent

## ۲) نگاشت به لاراول

| در Httpz | معادل دقیق در Laravel |
|---|---|
| `Httpz::make()` | `Http::` facade |
| `->withToken()` | `Http::withToken($jwt)` |
| `->retry(3, 200)` | `Http::retry(3, 200)` |
| `->throwing()` | `Http::throw()` |
| `new FakeTransport()` + `stub()` | `Http::fake([...])` |
| `$fake->assertSent(...)` | `Http::assertSent(...)` |
| `CurlTransport` | `GuzzleHandler` داخل لاراول |

## ۳) معماری داخلی

```
کد بیزینس ──> Httpz (فلوئنت + retry + headerها)
                  │
                  ▼
             Transport (interface)      ← Strategy
              ├── CurlTransport         ← پیاده‌سازی واقعی (curl_*)
              └── FakeTransport         ← پیاده‌سازی تست (stub + assert)
```

- **Httpz** از Transport هیچ خبری ندارد؛ فقط آرایهٔ option می‌فرستد.
- هر متد `with*` یک `clone` برمی‌گرداند → آبجکتِ تنظیم «نامتغیر» است
  (Immutable Builder) و بین چند سرویس قابل اشتراک است بدون اثر جانبی.

## ۴) مثال اصلی (از src/Httpz.php)

```php
$api = Httpz::make($fake)
    ->withToken('jwt-token-xyz')
    ->timeout(5);

$user = $api->get('https://api.example.ir/v1/users/7', ['expand' => 'profile']);
echo $user->json()['name'];

$order = $api->retry(3, 100)->post('https://api.example.ir/v1/orders', [
    'items' => [['sku' => 'kb-01', 'qty' => 2]],
]);
```

و تست بدون شبکه:

```php
$fake = new FakeTransport();
$fake->stub('POST', 'https://api.example.ir/v1/orders', 201, ['order_id' => 1001]);

$api   = Httpz::make($fake);
$order = $api->post('https://api.example.ir/v1/orders', [...]);

assert($order->status() === 201);
assert($fake->assertSent('POST', '/v1/orders'));
```

## ۵) نحوهٔ اجرا

```bash
cd 02-network-tool
php demo.php        # کاملاً آفلاین با FakeTransport اجرا می‌شود
```

برای فراخوانی واقعی، `CurlTransport` (نیازمند اکستنشن curl) استفاده می‌شود —
در demo.php بخش ۴ نمونهٔ کامنت‌شده را ببین.

## ۶) قواعدی که در کد رعایت شده (و باید در کد تو هم رعایت شود)

1. **تایم‌اوت اجباری.** یک request بدون timeout یعنی یک worker قفل‌شده به مدت
   نامشخص. پیش‌فرض اینجا ۱۰ ثانیه است؛ برای لاراول هم timeout ست کن.
2. **SSL verify هرگز خاموش نمی‌شود.** `CURLOPT_SSL_VERIFYPEER => false`
   یعنی درِ باز برای man-in-the-middle.
3. **Retry فقط برای ۵xx/شبکه.** تلاش مجدد روی ۴xx (مثلاً ۴۰۱) هم بی‌فایده است
   هم دشمنِ rate-limit.
4. **Exception در لایهٔ درست.** خطای curl به `RuntimeException` ترجمه می‌شود تا
   بیزینس با `curl_errno` آلوده نشود.
5. **ثبت درخواست‌ها (fake->sentRequests)** همان کاری است که لاگِ چانل شبکه در
   لاراول (وضعیت `Http` در `LogChannel`) انجام می‌دهد — دیباگ بدون
   packet-sniffer.

## ۷) تمرین برای تو

- `CurlTransport` را طوری کامل کن که هدرهای پاسخ را با
  `CURLOPT_HEADERFUNCTION` جمع کند و `Response->header()` را پر کند.
- Backoff را از خطی به **exponential با jitter** تغییر بده
  (`delay * 2^attempt + random(0..100ms)`) — استاندارد صنعتی.
- یک `LoggingTransport` بنویس که Transport دیگر را wrap کند (Decorator) و
  هر request/response را در فایل لاگ کند.
