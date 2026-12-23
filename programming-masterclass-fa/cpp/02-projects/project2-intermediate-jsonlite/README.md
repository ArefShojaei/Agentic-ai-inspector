<div dir="rtl">

# پروژهٔ ۲ — jsonlite: کتابخانهٔ JSON و ابزار CLI

پروژهٔ **متوسط**: یک کتابخانهٔ JSON کامل با parser بازگشتی (recursive descent)، data model با `std::variant` بازگشتی، serialization دو حالته (pretty/compact)، API شبه-STL و یک ابزار خط فرمان.

## معرفی

`jsonlite` دو بخش دارد:

1. **کتابخانه** (`json.hpp` / `json.cpp`) — قابل استفاده در هر برنامهٔ C++20
2. **CLI** (`cli.cpp`) — برای بررسی، مرتب‌سازی و استخراج مقدار از فایل‌های JSON در ترمینال

```bash
./jsonlite pretty  config.json 4     # چاپ مرتب با تورفتگی ۴
./jsonlite compact config.json       # یک‌خطی
./jsonlite get     config.json "server.ports[0]"
./jsonlite type    config.json "server"
./jsonlite check   config.json       # اعتبارسنجی با شمارهٔ خط/ستون خطا
```

## مفاهیم آموزشی مرتبط (فصل‌های ۲، ۳، ۷، ۱۰، ۱۱)

| مفهوم | کجا |
|---|---|
| `std::variant` بازگشتی ( tagged union امن) | `Json::Value` — قلب data model |
| Recursive descent parsing | `detail::Parser::parseValue/parseObject/...` |
| پیام خطا با **خط/ستون** | `ParseError`, `fail()` در `Parser` |
| exception در برابر `optional` | `parse()` (throw) و `tryParse()` (بدون throw) |
| `string_view` به‌عنوان ورودی بدون کپی | امضای `parse(std::string_view)` |
| rule of zero | `Json` — هیچ dtor/copy/move دستی |
| `operator[]` / `at` / `emplace` شبه-STL | API کلاس `Json` |
| escape/unescape + `\uXXXX` و UTF-8 | `parseString`, `escapeTo` |
| فرمت عدد صحیح/اعشاری | `numberTo` (صحیح بدون ممیز، `%.17g` برای round-trip) |
| `std::from_chars` | پارس سریع و بدون exception عددی |

## معماری

```
cli.cpp                    ← لایهٔ UI: argv، خروجی/خطا، exit code
   │
json.hpp / json.cpp        ← کتابخانهٔ عمومی
   ├─ Json                 ← value model (variant بازگشتی)
   │    ├─ JsonArray  = std::vector<Json>
   │    └─ JsonObject = std::vector<std::pair<std::string, Json>>  (ترتیب درج حفظ می‌شود)
   ├─ detail::Parser  ← recursive descent + شمارش خط/ستون
   └─ dump()/escapeTo ← serializer (pretty + compact)

tests/                     ← فایل‌های JSON نمونه + run_tests.sh
```

**چرا `vector<pair>` برای object نه `map`؟** سه دلیل: (۱) `std::map` با نوع ناقص (`Json`) در لحظهٔ تعریف تضمین‌شده نیست، (۲) ترتیب درج کلیدها حفظ می‌شود — برای diff و pretty چاپ، (۳) برای JSONهای کوچک/متوسط cache locality بهتر است. هزینه: جستجوی کلید O(n) — در JSONهای خیلی بزرگ (صدها کلید در یک object) map بهتر است (تمرین!).

## پیش‌نیاز

- g++ ≥ ۱۲ (C++20) و bash

## ساخت و اجرا (لینوکس)

```bash
cd 02-projects/project2-intermediate-jsonlite
make            # ساخت ./jsonlite
make test       # اجرای ۳۸ تست خودکار (پارس معتبر/نامعتبر، round-trip، مسیرها، type)
make clean
```

### استفاده از کتابخانه در کد خودتان

```cpp
#include "json.hpp"

auto cfg = jsonlite::Json::parse(R"({"host":"localhost","ports":[8080,8443]})");
std::cout << cfg["host"].asString() << '\n';          // localhost
std::cout << cfg["ports"][1].asInt() << '\n';         // 8443

// ساخت برنامه‌ای (incremental)
jsonlite::Json out;
out["name"] = "jsonlite";
out["tags"].emplace_back("cpp");
out["tags"].emplace_back("json");
out["version"] = 2;
std::cout << out.dump(2);                             // pretty

// پارس بدون exception
jsonlite::ParseError err;
if (auto j = jsonlite::Json::tryParse("[1, 2", &err))
    use(*j);
else
    std::cerr << err.formatted() << '\n';             // line 1, column 5: ...
```

## توضیح نکات کلیدی کد

- **variant بازگشتی:** `Json` شامل `variant<..., vector<Json>, vector<pair<string,Json>>>` است — union امنِ tagged که `std::get`/`std::get_if` در نوع اشتباه exception/باصدا خطا می‌دهند (برخلاف union خام C که ساکت‌سوءرفتار می‌کند).
- **parser error recovery نیست — دقیق است:** هر خطای ساختاری فوراً با موقعیت line/column پرتاب می‌شود؛ مثلاً روی `invalid_trailing_comma.json`: `line 3, column 1: expected string key in object`.
- **عدد صحیح/اعشاری جدا:** عدد بدون `.` و `e` به `long long` می‌رود (بدون خطای ممیز شناور) و بقیه به `double`. round-trip تضمینی با `%.17g`.
- **`operator[]` const یک `null` استاتیک برمی‌گرداند** برای کلید غایب (رفتار رایج jsoncpp/JS)، ولی `at()` پرتاب `std::out_of_range` می‌کند — دو ابزار، دو قرارداد.
- **`tryParse`** همان الگوی «expected» فصل ۱۱ است: `optional<Json>` + `ParseError*` خروجی — بدون exception برای caller.

## تست‌ها

`tests/` شامل:

- ۷ فایل **معتبر**: object/array خالی، اسکالرها، escapeها، یونیکد فارسی، تودرتوی عمیق، whitespaceهای مختلف
- ۱۴ فایل **نامعتبر**: trailing comma، literal ناقص، string بی‌پایان، عدد خراب (`1.`، `1e`، `01`)، کاما/کولن جاافتاده، کلید بی‌کوتیشن، بایت دودویی، کاراکتر کنترل خام، محتوای اضافه بعد از مقدار
- تست‌های **round-trip** (pretty/compact → parse دوباره)
- تست‌های **مسیر** (`get`) و **نوع** (`type`) و **exit code** مسیر ناموجود

اجرای دستی:

```bash
bash tests/run_tests.sh ./jsonlite
```

## تمرین‌ها (۵+)

1. **عمق تودرتوی محدود:** یک پارامتر `maxDepth` به parser اضافه کنید که در تودرتوی بیشتر از N (مثلاً ۱۰۰) خطای «nesting too deep» بدهد — جلوگیری از stack overflow با ورودی خصمانه.
2. **`map` برای objectهای بزرگ:** یک سیاست hybrid بسازید: اگر تعداد کلیدها از آستانه‌ای گذشت به `std::map` سوئیچ کن (یا در parse اگر از قبل کلیدها sort بودند binary_search).
3. **دستور `set`:** `jsonlite set file.json "a.b" '"new value"'` — مقدار را عوض کن و فایل را بازنویسی کن (اول به string، بعد dump).
4. **streaming parser (SAX):** به‌جای ساخت کل درخت، callback رویدادها را صدا بزن — حافظهٔ O(1) برای فایل‌های چندگیگابایتی.
5. **بزرگ‌ترین عدد را پیدا کن:** دستور `stats file.json` که با پیمایش بازگشتی تعداد nodeهای هر نوع، عمق ماکزیمم و طول طولانی‌ترین string را گزارش کند.
6. **تست با ASAN:** با `-fsanitize=address,undefined` بیلد کنید و `make test` را اجرا کنید (باید بدون خطا پاس شود).
7. **`\uXXXX` بدون surrogate:** حالت surrogate تکی (بدون جفت) را که الان fail می‌شود به‌صورت replacement character `U+FFFD` دربیاورید (رفتاری که برخی parserها دارند) — و یک تست برایش بنویسید.

</div>
