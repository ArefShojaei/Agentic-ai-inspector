# هسته ۷ — Design Patterns (الگوهای طراحی)

> **راهنمای فارسی هستهٔ الگوها — ۶ الگوی حیاتی، همه به سبک لاراول**
>
> پروژهٔ همراه: **PatternsBox** — پیاده‌سازی‌های واقعیِ Singleton،
> Factory/Manager، Strategy، Observer (Event Dispatcher)، Decorator و
> Facade — نه مثال‌های دنیای Animal/Shape، بلکه درگاه پرداخت، کش سبد
> خرید و رخداد سفارش.

---

## ۱) چرا این شش الگو؟

چون **لاراول از همین‌ها ساخته شده** — و ۹۰٪ نیاز روزمرهٔ PHP ارشد را
می‌پوشانند:

| الگو | در لاراول | کاربرد روزمره |
|---|---|---|
| Singleton (در Container) | `$app->singleton()` | Logger / Config |
| Factory + Manager | `CacheManager`, `LogManager` | درگاه پرداخت، پیامک |
| Strategy | driver های Cache/Queue | قیمت‌گذاری، روش ارسال |
| Observer | `Event::listen` / Listeners | جداسازی اثرات جانبی |
| Decorator | لایه‌های کش روی repo | کش، لاگ، retry |
| Facade | `Cache::`, `Log::` | API استاتیک تمیز |

## ۲) نمونه‌ها و نکات هر الگو (خلاصهٔ تصمیم‌های طراحی)

### Singleton — `src/Singleton.php`
- سازندهٔ `private` + `static instance()` با `??=`.
- **خطرش:** global state و سختی تست. در لاراول ترجیحاً به‌جایش
  binding singleton در Container (هستهٔ ۳ را ببین).

### Factory/Manager — `src/Factory.php`
- `$payments->driver()->charge(...)` — کد مصرف‌کننده فقط `PaymentGateway`
  interface را می‌شناسد؛ تعویض zarinpal↔stripe = یک خط config.
- `Extend()` برای driver های زمان اجرا (plugin) — همان
  `Manager::extend()` لاراول.

### Strategy — `src/Strategy.php`
- `if ($type === 'express') {...} elseif (...)` پنج‌شاخه را با
  `ShipmentCalculator + PostStrategy/ExpressStrategy/PickupStrategy`
  جایگزین کردیم؛ افزودن روش جدید = کلاس جدید، بدون دست‌زدن به موجود
  (**Open/Closed**).

### Observer — `src/Observer.php`
- `OrderPlaced` رخداد؛ `SendInvoice/NotifyWarehouse` شنونده.
- publisher هیچ‌کدام از subscriber ها را نمی‌شناسد → اثرات جانبی
  (ایمیل، انبار، امتیاز) از کد سفارش جدا می‌شوند.
- معادل دقیق: `Event::listen()` + Listener های queued لاراول.

### Decorator — `src/Decorator.php`
- `CachedProductRepository( InMemoryProductRepository )` — همان interface،
  رفتارِ کش‌شده. TTL ساده هم دارد (`hits()` برای اثبات در دمو).
- زنجیر کنید: `Logging( Cached( Real ) )` — مثل پشتهٔ middleware.

### Facade — `src/Facade.php`
- `__callStatic` به نمونهٔ واقعی service عبور می‌کند؛
  `CartFacade::add('kb-01')` → `(new Cart)->add('kb-01')`.
- **نکتهٔ تست‌پذیری:** `swap($mock)` — همان `Cache::swap()` لاراول
  در تست‌ها. فساد واقعی لاراول نمونه را از Container می‌گیرد.

## ۳) اجرا

```bash
cd 07-design-patterns
php demo.php
```

خروجی: تک‌نمونه بودن Logger، دو رسید از دو درگاه پرداخت، سه نقل‌قول
ارسال، اجرای دو شنونده، کش موفق ۲/۳ و کارکرد swap برای فساد.

## ۴) قانون انتخاب الگو (مهم‌تر از خود الگوها)

1. **الگو ابزار است نه هدف.** اول مسئله را با اصطلاح دامنه شرح بده؛
   اگر «عوض‌شدنِ رفتار در زمان اجرا» در جمله بود → Strategy.
2. **اول ساده، بعد الگو.** یک `if` با Strategy سه‌کلاسه جایگزین نکن.
3. **هر الگو هزینه دارد** (کلاس بیشتر، درجاست بیشتر) — فقط وقتی بپرداز
   که تغییرِ بعدی را ارزان کند.
4. در لاراول، **Container را جای Singleton دستی** و **Event system را
   جای Observer دستی** بگذار — ساخته‌شده و تست‌شده است.

## ۵) تمرین برای تو

- `LoggingProductRepository` بنویس که `Cached` را wrap کند و هر miss را
  لاگ کند — Decorator دوم روی Decorator اول.
- یک `ChainHandler` (Chain of Responsibility) بساز: validation →
  pricing → charge مثل job pipeline لاراول.
- `CartFacade` را طوری تغییر بده که نمونه را از `Container` (هستهٔ ۳)
  بگیرد — دقیقاً کاری که فساد واقعی لاراول می‌کند.
