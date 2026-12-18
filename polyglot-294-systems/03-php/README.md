# 🟩 آموزش کامل PHP — از صفر تا معماری سیستم‌ها

> فایل زمینه (سیستم.md) دقیقاً درباره‌ی PHP نوشته شده: «هدف این است که بتوانی هسته‌ای شبیه Laravel بسازی، اما با ساختار ساده‌تر و قابل‌درک‌تر.» این بسته PHP را **به ترتیب و از پایه** آموزش می‌دهد؛ در فصل‌های آخر، الگوهای فایل زمینه (Router، Container، Middleware، Event و...) را با همان سبک و نمونه‌های خود فایل زمینه پیاده می‌کنیم و در پایان، پروژه‌ی کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم — با همان APIهایی که در فایل زمینه دیده‌اید (`$app->get(...)`, `$container->bind(...)`).

**روش مطالعه و اجرا (PHP 8+):**

```bash
php examples/01_hello.php
php examples/02_variables.php
# ... به ترتیب
php project/src/main.php     # پروژه پایانی
```

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع: echo، syntax، کامنت‌ها | `01` |
| ۲ | متغیرها، انواع، عملگرها | `02` |
| ۳ | رشته‌ها و string functions | `03` |
| ۴ | شرط‌ها و حلقه‌ها | `04` |
| ۵ | توابع (با type declarations) | `05` |
| ۶ | آرایه‌ها (associated) و توابع آرایه | `06` |
| ۷ | کلاس‌ها: OOP کامل (constructor promotion، static،Late static binding) | `07` |
| ۸ | وراثت، interface، abstract، trait | `08` |
| ۹ | namespace و autoloading | `09` |
| ۱۰ | خطاها: exception hierarchy | `10` |
| ۱۱ |Closure ها و arrow functions | `11` |
| ۱۲ | ترکیب کوچک: کلاس‌های کاربردی | `12` |
| ۱۳ | الگوهای فایل زمینه در PHP | `13` تا `20` |
| ۱۴ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

PHP زبان سمت‌سرور وب است؛ هر فایل `.php` بین تگ‌های HTML می‌تواند قرار بگیرد اما این دوره PHP را به‌صورت CLI و شی‌گرا یاد می‌گیریم (دقیقاً چیزی که برای ساخت فریم‌ورک لازم است).

```php
<?php
echo "سلام دنیا!\n";
// کامنت یک‌خطی
# کامنت یک‌خطی دیگر
/* کامنت
   چندخطی */
echo "نسخه PHP: " . PHP_VERSION . "\n";
```

- تگ شروع `<?php` الزامی است؛ تگ بسته‌ی `?>` در فایل‌های pure-PHP **ننوشته می‌شود** (استاندارد PSR-12).
- نقطه (`.`) عملگر اتصال رشته‌هاست.
- `PHP_EOL` خط جدید مستقل از پلتفرم است.

📁 `examples/01_hello.php`

## فصل ۲ — متغیرها و انواع

```php
$name = "علی";            // رشته — متغیرها همیشه با $ شروع می‌شوند
$age = 25;                // int
$price = 19.99;           // float
$active = true;           // bool
$nothing = null;          // null
$items = [1, 2, 3];       // array
$closure = fn($x) => $x;  // callable

echo gettype($age);       // "integer"
var_dump($price);         // float(19.99)

// type juggling — مواظب باشید:
echo "5" + 3;             // 8   — رشته‌ی عددی تبدیل می‌شود
echo 0 == "";             // true (==)  ⚠️
echo 0 === "";            // false (===) ✅ همیشه === استفاده کنید
```

📁 `examples/02_variables.php`

## فصل ۳ — رشته‌ها

```php
$str = "Hello";
echo strtoupper($str);                  // HELLO
echo strlen("سلام");                    // 8 (بایت‌ها! mb_strlen برای کاراکتر)
echo substr("abcdef", 1, 3);            // bcd
echo str_replace("world", "دنیا", "Hello world");
echo sprintf("%s has %d items", "Cart", 3);
echo trim("  padded  ");
echo explode(",", "a,b,c");             // ["a","b","c"]
echo implode(" - ", ["a","b","c"]);     // a - b - c
// heredoc:
$text = <<<TXT
چندخطی بدون نگرانی از کوتیشن
TXT;
```

📁 `examples/03_strings.php`

## فصل ۴ — کنترل جریان

```php
if ($age >= 18) { echo "بزرگسال"; }
elseif ($age >= 13) { echo "نوجوان"; }
else { echo "کودک"; }

// match — switch مدرن PHP 8 (expression است!):
$type = match(true) {
    $age >= 65 => "بازنشسته",
    $age >= 18 => "بزرگسال",
    default    => "نوجوان",
};

for ($i = 0; $i < 5; $i++) { echo $i; }
foreach ($user as $key => $value) { }   // حلقه‌ی اصلی PHP
while ($n > 0) { $n--; }

// جایگزین‌های سینتکسی برای قالب HTML:
$total = 5; ?>
<?php if ($total > 0): ?>
  <p>موجودی مثبت است</p>
<?php endif; ?>
```

📁 `examples/04_control_flow.php`

## فصل ۵ — توابع با type declarations

```php
function add(int $a, int $b): int {
    return $a + $b;
}

// nullable و union:
function find(?int $id): ?string { ... }
function process(int|string $input): void { ... }

// مقادیر پیش‌فرض و named arguments (PHP 8):
function paginate(int $page = 1, int $perPage = 10): array { ... }
paginate(perPage: 25);      // named argument

// spread:
function sum(...$nums): int { return array_sum($nums); }

// متغیرهای بیرونی با use داخل closure:
$rate = 0.09;
$tax = fn($p) => $p * $rate;   // arrow fn — use خودکار
```

📁 `examples/05_functions.php`

## فصل ۶ — آرایه‌ها (دل PHP)

آرایه‌ی PHP در واقع ordered map است — هم list هم dict:

```php
$list = [10, 20, 30];
$map  = ["name" => "سارا", "role" => "admin"];
$nested = ["user" => ["tags" => ["a", "b"]]];

echo $map["name"];
$count = count($list);
[$a, $b] = [1, 2];                      // destructuring
["name" => $n] = $map;                  // assoc destructuring

// توابع پرکاربرد:
array_map(fn($x) => $x * 2, $list);     // [20,40,60]
array_filter($list, fn($x) => $x > 10); // [20,30]
array_reduce($list, fn($c, $x) => $c + $x, 0); // 60
in_array(20, $list);                    // true
array_search(30, $list);                // 2
array_keys($map); array_values($map);
usort($list, fn($a, $b) => $b - $a);    // sort با callback
array_column($users, "name");           // ستون از آرایه‌ی اشیا
```

📁 `examples/06_arrays.php`

## فصل ۷ — کلاس‌ها و شی‌گرایی

```php
class Article
{
    public function __construct(
        private string $title,          // constructor promotion (PHP 8)
        private int $views = 0,
    ) {}

    public function read(): int {
        return ++$this->views;
    }
    public function getTitle(): string { return $this->title; }

    public static function compare(Article $a, Article $b): int {
        return $b->views <=> $a->views;  // spaceship operator
    }
}

$art = new Article("TS");      // new بدون پرانتز برای سازنده‌ی بدون آرگومان
$art->read();
```

- properties: `public` / `protected` / `private`، typed properties (`private int $views`).
- `readonly` properties (PHP 8.1)، enums (8.1)، `first-class callable` (8.1).
- `::class` ثابت جادویی برای FQCN.

📁 `examples/07_classes.php`

## فصل ۸ — وراثت، Interface، Abstract، Trait

```php
interface Repository {
    public function find(int $id): ?array;
    public function create(array $data): array;
}

abstract class BaseRepository implements Repository {
    abstract protected function table(): string;
    public function find(int $id): ?array { /* ... */ }
}

class ArticleRepository extends BaseRepository {
    protected function table(): string { return "articles"; }
}

trait Cacheable {
    public function flushCache(): void { }
}
class CachedArticleRepo extends BaseRepository {
    use Cacheable;                // trait — horizontal reuse
}
```

- `instanceof` برای بررسی نوع.
- یک کلاس فقط یک والد دارد اما چند trait می‌گیرد.
- interface = قرارداد خالص؛ abstract class = قرارداد + پیاده‌سازی مشترک — پایه‌ی Repository System (#128).

📁 `examples/08_inheritance.php`

## فصل ۹ — Namespace و Autoloading

```php
namespace App\Core;

class Container { }
// استفاده:
use App\Core\Container;
$c = new Container();
echo Container::class;      // "App\Core\Container"
```

PSR-4 Autoloading — همان چیزی که Composer انجام می‌دهد:

```php
spl_autoload_register(function (string $class): void {
    // App\Core\Container → src/Core/Container.php
    $path = str_replace('\\', '/', $class) . '.php';
    if (file_exists("src/$path")) require "src/$path";
});
```

در پروژه همین autoloader ساده را استفاده می‌کنیم (بدون Composer) تا مکانیزم کاملاً دستتان بیاید.

📁 `examples/09_namespaces.php`

## فصل ۱۰ — Exception Handling

```php
class AppError extends RuntimeException {
    public function __construct(string $msg, public int $status = 500) {
        parent::__construct($msg);
    }
}
class ValidationError extends AppError {}

try {
    throw new ValidationError("ایمیل نامعتبر", 422);
} catch (ValidationError $e) {
    echo $e->status;                     // 422
} catch (AppError $e) {
    // ...
} finally {
    // همیشه
}
```

فایل زمینه: Exception Handler (#15) و Error Handler (#16) — پایه‌اش همین سلسله‌مراتب است: خطای خاص → catch خاص؛ خطای عمومی → هندلر مرکزی که پاسخ 500/404/422 JSON می‌سازد.

📁 `examples/10_exceptions.php`

## فصل ۱۱ — Closure و Arrow Functions

```php
$counter = function (): callable {
    $count = 0;
    return function () use (&$count): int {   // & = by-reference
        return ++$count;
    };
};
$next = $counter();
$next();  // 1
$next();  // 2

$double = fn($x) => $x * 2;                  // arrow fn — use خودکار by-value
```

Closure پایه‌ی route handlerها و middlewareها در فریم‌ورک ماست.

📁 `examples/11_closures.php`

## فصل ۱۲ — کلاس‌های PHP مدرن (enum، readonly، Collections)

```php
enum Status: string {                       // enum backed (PHP 8.1)
    case Draft = 'draft';
    case Published = 'published';
}
Status::from('draft');       // Status::Draft
Status::tryFrom('x');         // null

final class Money {
    public function __construct(private readonly int $amount) {}
}
```

📁 `examples/12_modern.php`

## فصل ۱۳ — الگوهای فایل زمینه در PHP ⭐

این فصل قلب بسته است — سیستم‌های دسته‌ی اول فایل زمینه را با **همان سبک API** فایل زمینه پیاده می‌کنیم:

| مثال | سیستم (شماره فایل زمینه) | API شبیه فایل زمینه |
|------|---------------------------|----------------------|
| `13_routing.php` | Routing System (1) | `$app->get('/users', fn)` |
| `14_container.php` | Service Container (7) + DI (8) | `$container->bind(UserRepository::class, MySQLRepo::class)` |
| `15_middleware.php` | Middleware System (5) | pipeline onion |
| `16_config_env.php` | Configuration (9) + Environment (10) | `Config::get('app.name')` |
| `17_validation.php` | Data Validation (134) | `Validator::make($rules)` |
| `18_auth_roles.php` | Authentication (21) + Role (35) + Policy (37) | `Gate::allows('article.create', $user)` |
| `19_repository.php` | Repository (128) | `ArticleRepository::find($id)` |
| `20_events_queue.php` | Event Dispatcher (12) + Queue (169) | `$events->dispatch(new UserRegistered($user))` |

در هر مثال، کد API فایل زمینه را اول آورده‌ایم و بعد پیاده‌سازی‌اش را.

## فصل ۱۴ — پروژه پایانی: `minifw`

در `project/` — دقیقاً «هسته‌ای شبیه Laravel اما ساده‌تر» (طبق فایل زمینه):

- **Routing** — `$app->get/post/put/delete` با پارامترهای `{id}` (رایج در Laravel/Slim)
- **HTTP Kernel** — Request/Response آبجکت‌ها
- **Middleware Pipeline** — onion، با `auth` و `rate-limiter` آماده
- **Service Container + DI** — bind/singleton/auto-resolve (constructor injection با Reflection!)
- **Config + Env** — `config/app.php` + `.env` + dotenv ساده
- **Event System** — Dispatcher + Listener + wildcard
- **Repository** — in-memory با interface (جایگزین‌پذیر با Eloquent بعداً)
- **Validation** — fluent rule builder با پیام فارسی
- **Auth** — register/login/logout + session-token + gate/policy
- **CMS** — Article/Category/Comment/Like + moderation + draft/publish
- **Queue** — job با retry و failed-jobs
- **Exception Handler** — خطاها به JSON با status درست
- **Autoloader PSR-4** — بدون Composer

📄 معماری کامل و راهنمای اجرا در `project/README.md`.

---

## تمرین‌های پایانی

1. یک middleware بنویسید که اگر هدر `X-API-Key` نداشت 401 بدهد و آن را به pipeline اضافه کنید.
2. متد `PUT /articles/{id}` را اضافه کنید (update با policy نویسنده).
3. Event `ArticlePublished` اضافه کنید که یک job ایمیل به صف بفرستد.
4. Enum `Status` را جایگزین رشته‌های `'draft'|'published'` در پروژه کنید.
5. `RateLimiter` را با ذخیره در فایل بسازید (نه حافظه) تا بین چند process کار کند.

> 💡 تمرین ۲ و ۳ در خود پروژه پیاده شده‌اند — کد را بخوانید و بازنویسی کنید؛ ۱، ۴ و ۵ را خودتان انجام دهید.

موفق باشید! 🚀
