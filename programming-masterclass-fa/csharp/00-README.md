# بستهٔ آموزشی C# ۱۲ / .NET ۸ — فارسی

این بستهٔ آموزشی کامل برای یادگیری «C# مدرن» به زبان فارسی است؛ مخاطب آن برنامه‌نویسِ متوسط است که می‌خواهد از سطح زبان تا ساختن فریم‌ورک وب پیش برود. همهٔ کدها فقط با **BCL** (کتابخانهٔ پایهٔ دات‌نت) نوشته شده‌اند — بدون هیچ پکیج NuGet خارجی — و روی **.NET 8 (LTS)** تست شده‌اند.

## ساختار بسته

```
csharp/
├── 00-README.md                        ← همین فایل (نقشهٔ بسته)
│
├── 01-tutorial/                        ← آموزش جامع نظری + عملی
│   ├── README.md                       ← ۱۲ فصل عمیق فارسی (C# 12 / .NET 8 محور)
│   └── examples/                       ← ۲۱ فایل مثالِ اجرایی (Ch01..Ch12)
│       ├── Examples.csproj             ← پروژهٔ واحد مثال‌ها
│       ├── Program.cs                  ← dispatcher انتخاب مثال
│       ├── Ch01Hello.cs … Ch12Patterns.cs
│       └── …
│
└── 02-projects/                        ← سه پروژهٔ عملی با سختی صعودی
    ├── project1-basic-notesapp/        ← دفترچهٔ یادداشت CLI (record + LINQ + JSON)
    ├── project2-intermediate-sharpserve/ ← وب‌سرور از صفر (HttpListener + routing + template)
    └── project3-advanced-minimvc/      ← فریم‌ورک MVC از صفر (reflection + DI + ViewEngine)
```

## پیش‌نیازها

- **SDK دات‌نت ۸**. نصب روی لینوکس (بدون root):

```bash
curl -sSL https://dot.net/v1/dotnet-install.sh | bash -s -- --channel 8.0 --install-dir ~/tools/dotnet
export PATH=~/tools/dotnet:$PATH
export DOTNET_ROOT=~/tools/dotnet
export DOTNET_CLI_TELEMETRY_OPTOUT=1
dotnet --version   # → 8.0.x
```

- هیچ پکیج NuGet خارجی لازم نیست؛ restore کاملاً از کش/implicit SDK انجام می‌شود.

## مسیر پیشنهادی یادگیری

| مرحله | کجاست | چه می‌آموزید |
|---|---|---|
| ۱ | `01-tutorial/README.md` فصل‌های ۱-۴ | مبانی: نوع‌ها، control flow، رشته‌ها، Span |
| ۲ | فصل‌های ۵-۶ | OOP کامل + مدل حافظه و GC |
| ۳ | فصل‌های ۷-۹ | LINQ، generics، exception |
| ۴ | فصل‌های ۱۰-۱۲ | async/await، delegate/event، اکوسیستم و الگوها |
| ۵ | `02-projects/project1-basic-notesapp/` | پروژهٔ کوچک واقعی (CRUD + JSON + async I/O) |
| ۶ | `02-projects/project2-intermediate-sharpserve/` | وب‌سرورِ دست‌ساز (network + parsing) |
| ۷ | `02-projects/project3-advanced-minimvc/` | فریم‌ورک‌سازی (reflection، DI، Razor-lite) |

هر جا README آموزش اشاره به مثال کرد (`Ch07Linq` و…)، در پوشهٔ `01-tutorial/examples` همان را اجرا کنید:

```bash
cd 01-tutorial/examples
dotnet run                  # فهرست مثال‌ها
dotnet run -- Ch06Memory    # مثال حافظه و GC
```

## اجرای پروژه‌ها (خلاصه)

```bash
# پروژهٔ ۱ — دفترچهٔ یادداشت CLI
cd 02-projects/project1-basic-notesapp
dotnet run            # حالت REPL
dotnet run -- test    # self-test داخلی

# پروژهٔ ۲ — وب‌سرور SharpServe (روی http://localhost:4080)
cd 02-projects/project2-intermediate-sharpserve
dotnet run
# سپس در ترمینال دیگر:
curl http://localhost:4080/
curl http://localhost:4080/api/posts

# پروژهٔ ۳ — MiniMVC (روی http://localhost:5080)
cd 02-projects/project3-advanced-minimvc
dotnet run
curl http://localhost:5080/
curl http://localhost:5080/posts
```

جزئیات معماری، توضیح کد و تمرین‌ها در README هر پروژه.

## اصول نگارش این بسته

- **فارسی روانِ حرفه‌ای** با اصطلاحات فنی پرکاربرد لاتین (IL، JIT، GC، async/await و…).
- نقل‌قول «» و نیم‌فاصله درست («می‌شود»، «نوع‌ها»).
- کامنت‌های کد ترکیبی: آموزشی/کلیدی به فارسی + تکنیکال کوتاه به انگلیسی.
- همهٔ کدها build/run شده و خروجی‌شان در زمان QA بررسی شده است.

## وضعیت QA

- ✅ هر ۲۱ فایل مثال: `dotnet build` بدون error و بدون warning؛ اجرا بررسی شد.
- ✅ پروژهٔ ۱: build + self-test (۱۳ assertion) سبز.
- ✅ پروژهٔ ۲: build + اجرا + curl روی صفحات HTML و JSON API.
- ✅ پروژهٔ ۳: build + اجرا + curl روی routing/model binding/validation/ViewEngine.

(جزئیات در گزارش نهایی؛ خطای پیدا شده در حین QA اصلاح و retest شد.)
