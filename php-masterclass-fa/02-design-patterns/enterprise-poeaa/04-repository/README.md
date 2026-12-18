# ۴. مخزن (Repository)

> رابطی مجموعه‌مانند روی دامنه که منطق جست‌وجوی دامنه را از پیاده‌سازی ذخیره‌سازی جدا می‌کند.

> 💡 نکته‌ی طلایی: Repository شروعِ خوبی است اما انتهایش تله دارد — Repository برای موجودیت‌های مهمِ دامنه (Aggregate Rootها) ساخته می‌شود، نه به‌ازای هر جدول. اگر برای هر مدل یک Repository ساختید، فقط یک لایه‌ی بی‌خاصیتِ ترجمه روی ORM گذاشته‌اید و هنوز همان مشکلات را دارید.

## 🎯 چه مشکلی را حل می‌کند؟

کد سرویسی داریم که مستقیم با ORM/دیتابیس کار می‌کند:

```php
// ❌ قبل از Repository: سرویس به جزئیات ذخیره‌سازی چسبیده
final class UserService
{
    public function __construct(
        private readonly PDO $pdo, // سرویس باید بداند «چطور» ذخیره می‌شود
    ) {
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ?'); // SQL داخل سرویس
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function register(string $name, string $email): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO users (name, email) VALUES (?, ?)');
        $stmt->execute([$name, $email]);
    }
}

// حالا برای تست همین دو متد باید دیتابیس واقعی بالا بیاورید؛
// و وقتی فردا MySQL به PostgreSQL یا API تغییر کند، کل سرویس بازنویسی می‌شود.
```

درد اصلی:

- **تست‌ناپذیری:** برای تست سرویس باید دیتابیس واقعی (یا تست‌دیتابیس) بالا بیاورید — کند، شکننده و نیازمند داده‌ی آماده.
- **وابستگی سخت به فناوری ذخیره‌سازی:** سرویس (که باید منطق کسب‌وکار باشد) به PDO و SQL چسبیده است.
- **تکرار کوئری‌ها:** همان `findByEmail` در ده سرویس دیگر هم با کپی‌پیست وجود دارد.
- **نبود زبان دامنه در جست‌وجو:** `$users->findActiveAdminsSince($date)` معنا دارد؛ `SELECT ... WHERE is_admin = 1 AND ...` فقط نویز است.

Repository می‌گوید: «پشت یک Interface مجموعه‌مانند پنهان شو؛ هر کی خواست، هر جور خواست پیاده‌ات کند.»

## 🧩 مفهوم و تعریف

**Repository** یک لایه‌ی ساده‌ی شبیه‌سازی به «مجموعه» (Collection) است: انگار همه‌ی کاربرانِ دنیا در یک آرایه در حافظه‌اند و شما با متدهایی مجموعه‌ای (`findById`، `findByEmail`، `save`، `delete`) با آن‌ها کار می‌کنید — در حالی که پیاده‌سازی زیر آن می‌تواند SQL، Redis یا هر چیز دیگری باشد.

نکات تعریفِ فاولری:

- Repository **زبان دامنه** را صحبت می‌کند، نه زبان دیتابیس (متدهای معنادار دامنه، نه `SELECT`).
- یک Repository به‌ازای هر **موجودیت ریشه‌ی دامنه** (Aggregate Root) — نه هر جدول.
- برای خواندن، موجودیت کامل برمی‌گرداند (نه رکورد خام مثل Gateway).

تشبیه از دنیای واقعی: Repository مثل **کتابدار کتابخانه** است. شما به کتابدار می‌گویید «کتابِ نویسنده‌ی فلان با ترجمه‌ی فلان را بده» — به زبان کتاب. کتابخانه‌دار می‌داند آن کتاب در کدام قفسه، در کدام شعبه یا حتی در انبار است. شما با قفسه‌ها کار ندارید؛ اگر کتابخانه سیستم چیدمانش را عوض کند، شما همچنان همان جمله را به کتابدار می‌گویید.

## 🔍 حل گام‌به‌گام

1. **Interface مجموعه‌مانند تعریف کنید:** `UserRepositoryInterface` با متدهای `save`، `findById`، `findByEmail`، `findAll`، `delete`. این Interface از این‌به‌after تنها چیزی است که سرویس‌ها می‌شناسند.
2. **موجودیت دامنه را خالص بسازید:** `User` بدون هیچ متد ذخیره‌سازی (مثل مبحث Data Mapper).
3. **پیاده‌سازی درون‌حافظه بنویسید:** `InMemoryUserRepository` با یک آرایه — برای تست‌های واحدِ صفر‌میلی‌ثانیه‌ای.
4. **پیاده‌سازی دائمی بنویسید:** `SqlUserRepository` که همان متدها را با کوئری اجرا می‌کند (در این آموزش روی `InMemoryDatabase` با لاگ SQL).
5. **تزریق Interface بدهید، نه کلاس:** `new AdminPanel($repository)` — در تست `InMemory`، در تولید `Sql` بدهید. سوییچ، فقط یک خط تغییر است.

## 📁 ساختار فایل‌ها

```
04-repository/
├── README.md                        ← همین فایل
├── example/
│   └── repository_demo.php         ← دموی مینیمال: کتابخانه + InMemoryBookRepository
└── project/
    ├── index.php                    ← تست واحد با InMemory + سوییچ به SQL + لاگ کوئری‌ها
    └── src/
        ├── InMemoryDatabase.php     ← دیتابیس درون‌حافظه (جایگزین PDO در این آموزش)
        ├── User.php                 ← موجودیت خالص کاربر
        ├── UserRepositoryInterface.php ← قرارداد مجموعه‌مانند
        ├── InMemoryUserRepository.php  ← پیاده‌سازی حافظه‌ای (برای تست)
        └── SqlUserRepository.php        ← پیاده‌سازی SQL (برای تولید)
```

## 💻 مثال ساده (پوشه example/)

سمت قرارداد — فقط زبان دامنه، خبری از SQL نیست:

```php
interface BookRepositoryInterface
{
    public function add(string $title): int;
    public function findByTitle(string $title): ?array;
    public function all(): array;
}
```

سمت مصرف‌کننده — کتابخانه فقط Interface را می‌شناسد:

```php
final class Library
{
    public function __construct(
        private readonly BookRepositoryInterface $books, // نه کلاس مشخص، فقط قرارداد
    ) {
    }

    public function howManyBooks(): int
    {
        return count($this->books->all());
    }
}
```

پیاده‌سازی درون‌حافظه، رفتار یک «مجموعه در حافظه» را شبیه‌سازی می‌کند — انگار همه‌ی کتاب‌ها از قبل لود شده‌اند. کد کامل در `example/repository_demo.php` — با `php example/repository_demo.php` اجرا کنید.

## 🚀 مینی‌پروژه (پوشه project/)

**مینی‌پروژه: مدیریت کاربران با یک Interface و دو پیاده‌سازی.** سناریو در سه پرده:

1. **تست واحد با پیاده‌سازی حافظه‌ای:** چهار assertion (بازیابی با ایمیل، شناسه‌ی خودکار، لیست، حذف) بدون حتی یک دیتابیس — همین‌جا می‌بینید چرا تست‌ها عاشق Repository هستند.
2. **همان قرارداد با پیاده‌سازی SQL:** کلاس `AdminPanel` (که فقط Interface را می‌شناسد) با `SqlUserRepository` کار می‌کند — هیچ خطی از کدش عوض نمی‌شود.
3. **لاگ کوئری‌های SQL:** کوئری‌هایی که پیاده‌سازی SQL اجرا کرد چاپ می‌شود تا «تعویض موتور» ملموس باشد.

نحوه‌ی اجرا:

```bash
/home/z/tools/php project/index.php
```

نمونه‌ی خروجی واقعی (کپی از ترمینال):

```text
=== الگوی Repository — یک Interface، دو پیاده‌سازی ===

۱) «تست واحد» با InMemoryUserRepository (سرعت: فقط آرایه):
   ۴ assertions پاس شد (بدون حتی یک دیتابیس!)

۲) همان سناریو با SqlUserRepository (تعویض پیاده‌سازی، بدون تغییر کد):
   مدیرها از دید AdminPanel (که فقط Interface را می‌شناسد):
   - علی نوری <ali@example.com>
   - حسین رستمی <hossein@example.com>

۳) کوئری‌های SQL واقعی که پیاده‌سازی SQL اجرا کرد:
   1. INSERT INTO users (...) VALUES (...)
   2. INSERT INTO users (...) VALUES (...)
   3. INSERT INTO users (...) VALUES (...)
   4. SELECT * FROM users

نتیجه: سرویس و تست‌ها به Interface وابسته‌اند؛
InMemory برای تست سریع، SQL برای تولید — سوییچ بین آن‌ها فقط یک خط است.
```

## ✅ مزایا

- **تست‌پذیری واقعی:** پیاده‌سازی InMemory تست‌ها را از دیتابیس بی‌نیاز می‌کند — سریع، تکرارپذیر و بدون داده‌ی آماده. (این پروژه همین حالا با آرایه، سرویس را تست کرد.)
- **جدا شدن منطق دامنه از زیرساخت:** سرویس‌ها فقط Interface می‌بینند؛ تغییر MySQL به هر چیز دیگر فقط یک binding در Composition Root عوض می‌شود.
- **زبان دامنه در جست‌وجو:** `findByEmail` به‌جای SQL؛ خوانایی و قابلیت جست‌وجوی متدها در IDE.
- **نقطه‌ی واحد برای کوئری‌ها:** مثل Gateway، ولی در سطح دامنه؛ کش، بهینه‌سازی و تغییر ساختار همه در یک کلاس.
- **هم‌کاری با الگوهای دیگر:** روی Data Mapper سوار می‌شود و در کنار Unit of Work و Identity Map یک ORM کامل می‌سازد (مباحث ۵ و ۶).

## ❌ معایب و هزینه‌ها

- **کد تشریفاتی:** Interface + پیاده‌سازی(های) متعدد به‌ازای هر موجودیت؛ در CRUD ساده فقط کپی لایه‌ی ORM با اسم‌های متفاوت.
- **تله‌ی «Repository برای هر مدل»:** بدون درک Aggregate، تعداد کلاس‌ها منفجر می‌شود و سرویس‌ها به بهانه‌ی «تمیزی» فیلترها را به Repository نشت می‌دهند (`findUsersWithNameContainingAndStatusAnd...` با ۸ پارامتر).
- **انتزاع نشتی (Leaky Abstraction):** `save()` آرایه‌ای از ۱۰هزار رکورد را که بدهید، پیاده‌سازی SQL دچار مشکل حافظه می‌شود؛ ناچار جزئیات pagination به Interface نشت می‌کند.
- **جست‌وجوهای پیچیده جای خوبی ندارند:** گزارش‌های چندجدولی و `GROUP BY`های سنگین طبیعتاً به QueryBuilder مستقیم نیاز دارند؛ Repository وسوسه می‌شود به یک God-Interface تبدیل شود.

## 🤔 چه زمانی استفاده کنیم؟

- دامنه‌ای با موجودیت‌های اصلی مشخص (Aggregate Root) که سرویس‌ها مدام با آن‌ها کار می‌کنند.
- پروژه‌ای که تست‌پذیری و تعویض منبع داده در اولویت است.
- وقتی می‌خواهید منبع داده را در تست‌ها fake کنید — این پروژه نشان داد با `InMemoryUserRepository` تست واحدِ واقعی بدون دیتابیس شد.
- وقتی چند منبع داده (دیتابیس + API + کش) باید پشت یک قرارداد پنهان شوند.

## 🚫 چه زمانی استفاده نکنیم؟

- اپ‌های کوچک CRUD که ORM خودش Interface‌ی کافی (`Model::where`) می‌دهد؛ Repository اضافه فقط یک فایل بدهکارانه است.
- وقتی کد جست‌وجوی پیچیده‌ی گزارش‌محور دارید و Repository فقط یک عبوردهنده (pass-through) به QueryBuilder است.
- اگر تیم هنوز ملاک «Aggregate Root» را درک نکرده و صرفاً یک Repository به‌ازای هر جدول می‌سازد — یا آموزش ببینید یا با همان ORM ساده بمانید.

## 🏗️ در فریم‌ورک‌ها

- **Doctrine:** Repository الگوی رسمی و درونی است؛ هر Entity می‌تواند `EntityRepository` داشته باشد:

  ```php
  /** @extends EntityRepository<User> */
  final class UserRepository extends EntityRepository
  {
      public function findByEmail(string $email): ?User
      {
          return $this->findOneBy(['email' => $email]);
      }
  }
  // در سرویس: $this->em->getRepository(User::class)->findByEmail(...)
  ```

- **Laravel:** Repository در لاراول رسمی نیست؛ جامعه‌ی لاراول معمولاً یک Interface مثل `UserRepositoryInterface` می‌سازد، پیاده‌سازی‌اش را به Eloquent می‌دهد و در Service Container بایند می‌کند:

  ```php
  // AppServiceProvider
  $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
  ```

  در تست هم می‌توان بایند را به `InMemoryUserRepository` عوض کرد — دقیقاً همان سوییچی که در مینی‌پروژه دیدید. (`getRepository` Doctrine و `Repository` لاراولی تفاوتی دارند که در خواندن `find()` هرکدام معلوم می‌شود.)

## 📚 تمرین برای شما

1. یک متد `findActiveAdmins(): array` به `UserRepositoryInterface` اضافه کنید و در هر دو پیاده‌سازی بنویسید. بعد `AdminPanel::listAdmins()` را عوض کنید که از این متد جدید استفاده کند — و ببینید هر تغییر قرارداد، چند فایل را می‌گیرد (این هزینه‌ی Interface است؛ صادقانه با آن کنار بیایید).
2. سومین پیاده‌سازی بسازید: `ApiUserRepository` که فرض می‌کند کاربرها از یک REST API می‌آیند (خودتان یک آرایه را «پاسخ API» فرض کنید). اگر `AdminPanel` بدون تغییر کار کرد، یعنی انتزاع شما سالم است؛ اگر مجبور شدید چیزی را تغییر دهید، نشتی دارید — پیدا و رفعش کنید.
