# 🎓 دوره جامع چندزبانه: از آموزش زبان تا معماری ۲۹۴ سیستم

> **مسیر یادگیری کامل:** برای هر یک از ۱۳ زبان (JavaScript, TypeScript, PHP, Python, Java, Go, Lua, Dart, Ruby, C, C++, C#) یک بسته آموزشی کامل ساخته شده که شامل: آموزش زبان به ترتیب، مثال‌های درس‌به‌درس، پیاده‌سازی الگوهای فایل زمینه (Router, Middleware, Container, Event و...) و یک پروژه کامل مینی‌فریم‌ورک است.

---

## 📖 روش استفاده از این دوره

هر پوشه زبان (`01-php` تا `12-csharp`) این ساختار را دارد:

```
NN-language/
├── README.md          ← 📚 آموزش کامل زبان (از صفر، به ترتیب) + راهنمای مطالعه
├── examples/          ← 💡 مثال‌های درس‌به‌درس (فایل‌های کوچک قابل اجرا)
│   └── ...            ← هر فایل = یک درس: ابتدا آموزش در README، سپس کد
└── project/           ← 🚀 پروژه کامل مینی‌فریم‌ورک (پیاده‌سازی الگوهای فایل زمینه)
    ├── README.md      ← مستندات پروژه: معماری، اجرا، تست، نقشه سیستم‌ها
    └── src/...        ← سورس‌کد پروژه (بدون وابستگی خارجی، قابل اجرا)
```

**ترتیب پیشنهادی مطالعه هر بسته:**

1. `README.md` اصلی بسته را بخوانید (آموزش زبان، فصل‌به‌فصل).
2. در هر فصل، فایل(های) `examples/` مربوطه را باز کنید، بخوانید و اجرا کنید.
3. بعد از پایان فصل‌ها، وارد پوشه `project/` شوید و README آن را بخوانید.
4. پروژه را اجرا کنید و خروجی را ببینید؛ بعد کدها را خط‌به‌خط بخوانید.
5. تمرین‌های انتهای هر README را انجام دهید (راه‌حل‌ها در همان فایل است).

---

## 🗺️ چرا این ترتیب؟ (نقشه راه)

فایل زمینه (`سیستم.md`) یک نقشه راه ۱۰ مرحله‌ای برای تسلط بک‌اند تعریف می‌کند:

| مرحله | موضوع | سیستم‌های فایل زمینه |
|-------|--------|----------------------|
| ۱ | Core Foundation | Routing, Request, Response, Config, Env, Container, DI, Middleware, Exception |
| ۲ | Database & Data | Database, Query Builder, Model, ORM, Migration, Validation, Pagination |
| ۳ | Auth & Security | Auth, Session, Cookie, Token, JWT, Role, Permission, Policy, Security |
| ۴ | App Management | User, Admin, CMS, Article, Category, Comment, Like, Rating |
| ۵ | File & Communication | Upload, Storage, Notification, Email, Chat |
| ۶ | Commerce & Finance | Cart, Coupon, Order, Payment, Wallet, Invoice |
| ۷ | Background Processing | Event, Queue, Job, Worker, Scheduler, Retry, Webhook |
| ۸ | Performance & Infra | Cache, Logger, Monitoring, Optimization |
| ۹ | Advanced Architecture | Multi-Tenancy, Plugin, Module, Workflow, Feature Flags |
| ۱۰ | Deployment & Maintenance | Testing, CLI, Versioning, CI/CD, Rollback |

در هر بسته زبان، **آموزش زبان** با همین ترتیب پیش می‌رود و **پروژه پایانی** هر بسته، یک مینی‌فریم‌ورک است که دقیقاً سیستم‌های مرحله ۱ تا ۴ فایل زمینه را پیاده می‌کند:

- Routing System (GET/POST/PUT/DELETE)
- HTTP Request/Response
- Middleware Pipeline
- Service Container + Dependency Injection
- Config + Environment (.env)
- Event System + Observer
- Exception Handling
- In-Memory Repository (جایگزین ORM/Database برای قابلیت حمل)
- Validation System
- Authentication (login/register) + Session/Token
- Authorization (Role + Permission + Policy)
- CMS Application (Article + Category + Comment + Like + Auth)

این یعنی بعد از پایان هر بسته، شما یک بار دیگر **الگوهای فایل زمینه را در یک زبان دیگر** پیاده‌سازی کرده‌اید — و این دقیقاً همان چیزی است که "تسلط چندزبانه" می‌سازد.

---

## 📦 محتوای دوره (۱۳ بسته)

| # | زبان | نوع اجرا | پروژه پایانی |
|---|------|-----------|----------------|
| 1 | PHP | مفسّر | `minifw` — مینی‌فریم‌ورک MVC با Container/DI |
| 2 | JavaScript (Node) | مفسّر | `minifw` — مینی‌فریم‌ورک با EventEmitter |
| 3 | TypeScript | کامپایلر (tsc / node native) | `minifw` با تایپ کامل اینترفیس‌ها |
| 4 | Python | مفسّر | `minifw` با dataclass + type hints |
| 5 | Java | کامپایلر (javac) | `minifw` با Generic Container |
| 6 | Go | کامپایلر (go) | `minifw` با interface + goroutine |
| 7 | Lua | مفسّر | `minifw` با Table-based Container |
| 8 | Dart | SDK (dart) | `minifw` با class + mixin middleware |
| 9 | Ruby | مفسّر | `minifw` با block-based DSL |
| 10 | C | کامپایلر (gcc) | `minic` — هسته HTTP با structs + function pointers |
| 11 | C++ | کامپایلر (g++) | `minifw` با STL + class hierarchy |
| 12 | C# | dotnet | `minifw` با interface + DI داخلی |

---

## ⚙️ پیش‌نیازهای اجرا

هیچ بسته‌ای وابستگی خارجی (پکیج/فریم‌ورک) ندارد؛ فقط به ران‌تایم خود زبان نیاز دارد:

| زبان | ران‌تایم | دستور اجرای مثال‌ها |
|------|----------|----------------------|
| PHP | PHP 8+ | `php examples/01_hello.php` |
| JavaScript | Node 20+ | `node examples/01_hello.js` |
| TypeScript | Node 20+ (native TS) یا tsc | `node examples/01_hello.ts` |
| Python | Python 3.10+ | `python3 examples/01_hello.py` |
| Java | JDK 17+ | `java examples/Hello.java` (single-file) یا `javac` |
| Go | Go 1.21+ | `go run project` |
| Lua | Lua 5.4 | `lua examples/01_hello.lua` |
| Dart | Dart 3+ | `dart examples/01_hello.dart` |
| Ruby | Ruby 3+ | `ruby examples/01_hello.rb` |
| C | gcc / clang | `gcc src/*.c -o app && ./app` |
| C++ | g++ / clang++ | `g++ -std=c++17 src/*.cpp -o app && ./app` |
| C# | .NET SDK 8+ | `dotnet run` (پروژه csproj) |

---

## 🔁 یک سیستم، سیزده زبان

برای اینکه ببینید یک الگوی واحد چطور در زبان‌های مختلف "ترجمه" می‌شود، این جدول نشان می‌دهد سیستم **Routing** در همه بسته‌ها چگونه پیاده شده:

| زبان | نمونه ثبت مسیر |
|------|----------------|
| PHP | `$app->get('/users', [UserController::class, 'index']);` |
| JavaScript | `app.get('/users', (req, res) => res.json(users))` |
| TypeScript | `app.get('/users', handler(userIndex))` |
| Python | `app.get('/users', user_controller.index)` |
| Java | `app.get("/users", ctx -> userController.index(ctx))` |
| Go | `app.Get("/users", userController.Index)` |
| Lua | `app:get('/users', function(req, res) ... end)` |
| Dart | `app.get('/users', (req, res) => res.json(...))` |
| Ruby | `app.get '/users' do ... end` |
| C | `router_add(router, "GET", "/users", user_index)` |
| C++ | `router.add("GET", "/users", handler)` |
| C# | `app.MapGet("/users", () => ...)` |

در README هر بسته، فصل «پیاده‌سازی الگوهای فایل زمینه» همین جدول را برای همه سیستم‌ها (Container, Middleware, Event, Auth, ...) با کد واقعی همان زبان نشان می‌دهد.

---

## 🎯 هدف نهایی

فایل زمینه می‌گوید: «هدف نهایی فقط مصرف‌کننده Laravel نباشی؛ بتوانی بفهمی Laravel و سیستم‌های مشابه چطور ساخته شده‌اند.» این دوره دقیقاً برای همین طراحی شده است:

1. **زبان** را کامل یاد بگیرید (فصل‌های README + مثال‌ها).
2. **الگوها** را در همان زبان پیاده کنید (مثال‌های بخش الگوها).
3. **پروژه** را بسازید (مینی‌فریم‌ورک کامل هر بسته).
4. با تکرار در ۱۳ زبان، الگوها از حافظه‌تان وارد "دستتان" می‌شوند.

> پیشنهاد: بسته‌ها را به ترتیب شماره نخوانید؛ PHP را اول بخوانید چون فایل زمینه با PHP نوشته شده و مثال‌های آن با نمونه‌های فایل زمینه (Laravel-like) یک‌به‌یک قابل مقایسه هستند.

خوش بخوانید! 🚀
