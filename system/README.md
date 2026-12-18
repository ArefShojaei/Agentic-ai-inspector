# 🐘 PHP Backend System Library
### کتابخانه‌ی آموزشی سیستم‌های Backend با PHP خالص (Pure PHP 8+)

> **هدف:** فقط مصرف‌کننده‌ی Laravel نباشی — بفهمی زیر کاپوت چطور ساخته شده،
> و خودت سیستم‌های استاندارد، تمیز و قابل‌استفاده‌مجدد بسازی.

---

## 🚀 اجرا (۳۰ ثانیه)

```bash
php console demo        # دموی کامل همه‌ی سیستم‌ها (چاپ رنگی ترمینال)
php console migrate     # اجرای migrationها
php console db:seed     # داده‌ی اولیه
php console queue:work  # اجرای worker صف
php console schedule:run
```

**پیش‌نیاز:** PHP 8.1+ با `pdo_sqlite` (در XAMPP/Laragon به‌صورت پیش‌فرض هست).
هیچ Composer و هیچ دیتابیسی نصب نمی‌خواهد — SQLite درجا ساخته می‌شود.

**دمو چه می‌کند؟** یک «شبکه اجتماعی + فروشگاه + ربات تلگرام» را از صفر بالا می‌آورد:
ثبت‌نام → JWT → brute-force قفل می‌شود → پست منتشر می‌شود → لایک → اعلان →
نظر تأیید می‌شود → صف ایمیل می‌فرستد → سبد+تخفیف → پرداخت کیف پول → فاکتور → ربات جواب می‌دهد → داشبورد.

---

## 📁 ساختار پروژه

```
app/
├── Core/          هسته: Container، DI، Router، Request/Response، Middleware، Event، Exception
├── Database/      Connection، QueryBuilder، Model، Migration، Schema، Seeder، Pagination
├── Utils/         Str، Arr، Validator، Sanitizer، Crypto، Logger
├── Auth/          Guards (Session/JWT)، RateLimiter، RBAC/Gate، Reset، 2FA، Audit
├── Users/         Profile (Repository/Service)، Follow
├── Content/       Post، Slug، SEO، Category، Tag، Comment+Moderation، Revision
├── Social/        Like، Bookmark، Rating، ActivityFeed، Timeline
├── Notification/  ۴ کانال + Template + Preferences
├── Cache/         Array/File، Tags، Lock (ضد Stampede)
├── Queue/         صف دیتابیسی، Worker+Retry، Scheduler (cron در کد)
├── Commerce/      Product، Inventory اتمیک، Cart، Coupon، Order، Payment، Wallet(Ledger)، Invoice
├── Telegram/      Client، Transport، Update، CommandRouter
├── Jobs/          نمونه‌ی Jobهای صف
├── Http/          کنترلرهای REST نمونه
└── Providers/     AppServiceProvider — اتصال همه‌چیز به هم (نقطه‌ی Dependency Graph)

database/migrations/   ۳ migration با up/down
config/                app / database / cache
demo/showcase.php      دموی یکپارچه
console                CLI (مثل artisan)
```

هر پوشه **README.md فارسی** دارد: چی هست، به چه دردی می‌خورد، مثال، و فیچرهایی که می‌توانی با آن بسازی.

---

## 🧭 نقشه‌ی ۲۹۴ سیستمی شما → این کتابخانه

| دسته‌ی لیست شما | شماره‌ها | پیاده‌شده در این پروژه |
|---|---|---|
| هسته (Core) | ۱–۲۰ | Router✅ Request/Response✅ Middleware✅ Container✅ DI✅ Config✅ Env✅ Event✅ Dispatcher✅ Observer✅ Lifecycle✅ Exception✅ Helper✅ Provider✅ |
| احراز هویت و امنیت | ۲۱–۵۰ | Auth✅ Register/Login/Logout✅ Session✅ Cookie✅ Token/JWT✅ 2FA✅ Reset✅ Role/Permission/Gate✅ RateLimiter✅ CSRF✅ XSS✅ SQL-Injection✅ Security Headers✅ Login History✅ Audit✅ Encryption✅ |
| مدیریت کاربر و محتوا | ۵۱–۷۵ | User✅ Profile✅ Dashboard(دمو)✅ CMS✅ Article✅ Category✅ Tag✅ Comment✅ Rating✅ Bookmark✅ Moderation✅ Draft/Publish✅ Revision✅ Slug✅ SEO✅ |
| ارتباطات | ۷۶–۹۶ | Notification✅ Email/SMS(log)✅ Telegram✅ Templates✅ Preferences✅ |
| فروشگاه و مالی | ۹۷–۱۲۳ | Product✅ Inventory✅ Cart✅ Order✅ Payment Gateway(قرارداد+Fake)✅ Wallet(Ledger)✅ Coupon/Discount✅ Invoice✅ |
| داده و دیتابیس | ۱۲۴–۱۵۰ | Connection✅ QueryBuilder✅ Model✅ Repository✅ Migration✅ Seeder✅ Transaction✅ Validation✅ Pagination(Offset+Cursor)✅ Soft Delete✅ |
| فایل و رسانه | ۱۵۱–۱۶۸ | ⏳ فاز بعدی (Upload/Storage/ImageProcessing — ساختار Storage-ready) |
| پس‌زمینه و اتوماسیون | ۱۶۹–۱۸۸ | Queue✅ Job✅ Worker✅ Scheduler✅ Cron✅ Retry✅ Failed Jobs✅ Priority(صف)✅ |
| API | ۱۸۸–۲۰۴ | REST✅ API Auth(JWT)✅ Rate Limiting✅ Resource/Formatter✅ HTTP Client(Telegram)✅ Webhook(ربات)✅ |
| کش و کارایی | ۲۰۵–۲۲۴ | Cache✅ File Cache✅ Tags✅ Invalidation✅ Lock/Stampede✅ Lazy(remember)✅ |
| مانیتورینگ | ۲۲۵–۲۴۱ | Logger✅ کانال‌ها✅ Error Reporting✅ Audit✅ Activity Log✅ |
| توسعه و نگهداری | ۲۴۲–۲۶۱ | Autoloading✅ CLI✅ Versioning(Migration batches)✅ |
| پیشرفته | ۲۶۲–۲۹۴ | Slug فارسی✅ Template(Email/Notification)✅ QR(otpauth URI برای 2FA)✅ |

شماره‌ها دقیقاً مطابق جدول‌های لیست خودت است. ⏳ یعنی در فاز بعدی همین
ساختار را گسترش می‌دهیم (Upload، Search، Realtime با WebSocket و …).

---

## 🎯 SOLID کجاست؟ (نمونه‌های واقعی در همین کد)

- **S** — `AuthService` فقط احراز هویت؛ SQL در `UserRepository`، اعلان در `NotificationManager`
- **O** — کانال اعلان جدید = یک کلاس `implements NotificationChannel`؛ بدون دست‌زدن به Manager
- **L** — `FakePaymentGateway` و درگاه واقعی، هر دو `PaymentGateway` — سرویس فرقی حس نمی‌کند
- **I** — `GuardInterface` فقط ۳ متد دارد؛ Guardها را فقط همان‌ها می‌خواهند
- **D** — `ProfileService` به `ProfileRepositoryInterface` تکیه می‌کند نه به SQL؛ پیاده‌سازی از کانتینر می‌آید

الگوها هم ببین: **Singleton (Application)**، **Strategy (Discount در Coupon)**،
**Observer (EventDispatcher)**، **Decorator (TagDecorator)**، **Factory (CacheManager)**،
**Repository، Active Record، Ports & Adapters (Telegram Transport)**.

---

## 🗺 مسیر پیشنهادی یادگیری (مطابق roadmap خودت)

۱. `Core` (Container → Router → Middleware) ۲. `Database` (QueryBuilder → Migration)
۳. `Auth` (Guard → JWT → RBAC) ۴. `Content`+`Social` ۵. `Notification`+`Queue`
۶. `Commerce` ۷. `Telegram` ۸. در آخر `Providers/AppServiceProvider` را بخوان تا
«اتصال» را بفهمی — این مهم‌ترین فایل آموزشی پروژه است.

هر فایل با کامنت آموزشی فارسی شروع می‌شود: چرا این کلاس هست، چه مشکلی را حل می‌کند.
