# آموزش جامع C# ۱۲ / .NET ۸ — از صفر تا حرفه‌ای

> این راهنما برای مخاطبِ «متوسط» نوشته شده است: کسی که برنامه‌نویسی می‌داند (هر زبانی) و حالا می‌خواهد C# مدرن را عمیق و درست بیاموزد. اصطلاحات فنی پرکاربرد (IL، JIT، GC، async/await و…) را به همان شکل لاتین نگه داشته‌ایم، چون در ادبیات روزمرهٔ مهندسان همین‌طور به‌کار می‌روند.

**کد مثال‌ها**: پوشهٔ `examples/` کنار همین فایل — نحوهٔ اجرا در [بخش اجرا](#نحوهٔ-اجرای-مثالها).

**نسخه‌ها**: C# 12 و .NET 8 (LTS) — مطابق فایل‌های `csproj` این بسته.

---

## فهرست

1. [C# و .NET چیست؟](#فصل-۱--c-و-net-چیست)
2. [انواع داده: primitive در برابر reference](#فصل-۲--انواع-داده-از-int-تا-record)
3. [کنترل جریان و متدها](#فصل-۳--کنترل-جریان-و-متدها)
4. [رشته‌ها](#فصل-۴--رشتهها-immutable-و-کارایی)
5. [شیءگرایی (OOP)](#فصل-۵--شیءگرایی-oop-کامل)
6. [مدل حافظه و GC](#فصل-۶--مدل-حافظه-و-gc)
7. [کالکشن‌ها و LINQ](#فصل-۷--کالکشنها-ienumerable-و-linq)
8. [Generics](#فصل-۸--generics)
9. [Exception ها](#فصل-۹--exception-ها)
10. [async/await](#فصل-۱۰--asyncawait-کامل)
11. [Delegate، Event و LINQ query syntax](#فصل-۱۱--delegate-event-و-observer)
12. [اکوسیستم و الگوهای طراحی](#فصل-۱۲--اکوسیستم-داتنت-و-الگوهای-طراحی)

---

## نحوهٔ اجرای مثال‌ها

همهٔ مثال‌ها داخل یک پروژهٔ console واحد جمع شده‌اند:

```bash
cd 01-tutorial/examples

dotnet run                      # فهرست همهٔ مثال‌ها
dotnet run -- Ch01              # فصل ۱: hello world
dotnet run -- Ch07Linq          # فصل ۷: LINQ
dotnet run -- Ch10Async         # فصل ۱۰: async/await
```

> **نکتهٔ تاریخی**: قابلیت «file-based app» یعنی `dotnet run app.cs` بدون csproj، از SDK نسخهٔ ۱۰ (۲۰۲۵) به بعد اضافه شده است. در .NET 8 این قابلیت وجود ندارد؛ به همین دلیل مثال‌ها در قالب یک پروژهٔ console با dispatcher ارائه شده‌اند تا build سریع و کاملاً آفلاین باشد. اگر SDK 10+ دارید می‌توانید هر فایل مثال را در یک پروژهٔ خالی `dotnet new console` هم کپی و اجرا کنید.

هر فصل با کلید خودش در فهرستِ خروجیِ `dotnet run` اجرا می‌شود و اسم هر فایل (`Ch01Hello.cs` و…) در عنوان فصل ذکر شده است.

---

# فصل ۱ — C# و .NET چیست؟

## ۱.۱ تصویر کلی: زبان، پلتفرم و runtime

وقتی می‌گوییم «C#» در واقع سه لایهٔ جدانشدنی را اشاره می‌کنیم:

- **زبان C#**: قواعد نحوی (syntax) و semantics که کامپایلر `csc` آن را به **IL** (Intermediate Language، اسمبلی سطح‌بالای دات‌نت) ترجمه می‌کند.
- **.NET (پلتفرم)**: شامل CLR (Common Language Runtime)، BCL (Base Class Library) و کتابخانه‌های بالاتر.
- **CLR**: ماشین مجازیِ اجرا که IL را با **JIT** (Just-In-Time compilation) به کد بومی CPU تبدیل می‌کند، حافظه را با **GC** مدیریت می‌کند، امنیت type ها را تضمین می‌کند و service های threading/exception را فراهم می‌کند.

مسیر اجرای یک برنامه:

```
Source (.cs)  →  Roslyn compiler  →  Assembly (.dll/.exe شامل IL + metadata)
                                          │
                                          ▼
                              CLR + JIT → machine code
                                          │
                                          ▼  (در حین اجرا، method به method)
                                  اجرا با نظارت GC / type safety
```

**IL** شبیه به یک اسمبلی شیءگراست: دستورهای `call`، `newobj`، `ldfld` و…؛ با فرمت استاندارد و باز و در دسترس. هر assembly علاوه بر IL، **metadata** کامل (type ها، امضاها، attribute ها) دارد — همان چیزی که **reflection** می‌خواند.

**BCL** یعنی همان namespace های آشنا: `System.Collections.Generic`، `System.IO`، `System.Net`، `System.Text.Json` و هزاران نوع دیگر. هرچیزی که در این بستهٔ آموزشی می‌نویسیم فقط با BCL کار می‌کند؛ بدون هیچ NuGet خارجی.

## ۱.۲ تاریخچهٔ کوتاه نسخه‌ها

| نسخه | سال | ویژگی شاخص |
|------|------|-------------|
| C# 1 / .NET 1.0 | 2002 | زبان پایه، OOP کامل |
| C# 2 / .NET 2.0 | 2005 | generics، nullable value types |
| C# 3 / .NET 3.5 | 2007 | LINQ، lambda، var — انقلاب کاربردی |
| C# 4 | 2010 | dynamic، نام‌گذاری آرگومان‌ها |
| C# 5 | 2012 | async/await — انقلاب دوم |
| C# 6 | 2015 | string interpolation، expression-bodied |
| C# 7 | 2017 | tuples، pattern matching، Span آغاز شد |
| C# 8 / .NET Core 3 | 2019 | NRT، switch expression، default interface methods، Range/Index |
| C# 9 / .NET 5 | 2020 | record، top-level statements، init |
| C# 10 / .NET 6 | 2021 | global usings، file-scoped namespace، struct record |
| C# 11 / .NET 7 | 2022 | raw string، list pattern، static abstract (generic math) |
| **C# 12 / .NET 8** | **2023** | **primary constructor، collection expressions `[...]`، alias هر نوع** |

.NET 8 نسخهٔ LTS (پشتیبانی بلندمدت تا نوامبر ۲۰۲۶) است و روی همین نسخهٔ بستهٔ حاضر بنا شده.

## ۱.۳ نصب SDK روی لینوکس

رسمی‌ترین راه، اسکریپت `dotnet-install` است (بدون دسترسی root، داخل پوشهٔ کاربر):

```bash
# دانلود و نصب SDK نسخهٔ 8
curl -sSL https://dot.net/v1/dotnet-install.sh -o dotnet-install.sh
chmod +x dotnet-install.sh
./dotnet-install.sh --channel 8.0 --install-dir ~/tools/dotnet

# متغیرهای محیطی (به ~/.bashrc اضافه کنید)
export PATH=~/tools/dotnet:$PATH
export DOTNET_ROOT=~/tools/dotnet
export DOTNET_CLI_TELEMETRY_OPTOUT=1     # telemetry خاموش

dotnet --version      # → 8.0.xxx
```

توزیع‌های بزرگ (Ubuntu، Fedora، …) بستهٔ رسمی `dotnet-sdk-8.0` هم دارند؛ اسکریپت install مزایی مثل چند-نسخه‌ای کنار هم و بدون نیاز به sudo دارد.

## ۱.۴ dotnet CLI — daily driver

```bash
dotnet new console -o MyApp      # ساخت پروژهٔ console
cd MyApp && dotnet run           # build + اجرا

dotnet build                     # فقط کامپایل
dotnet build -c Release          # پیکربندی Release
dotnet run -- arg1 arg2          # پاس دادن آرگومان به برنامه
dotnet clean                     # پاک‌سازی خروجی‌ها
dotnet publish -c Release -o out # خروجی استقرار
```

فایل `MyApp.csproj` تولیدشده (SDK-style) بسیار کوتاه است:

```xml
<Project Sdk="Microsoft.NET.Sdk">
  <PropertyGroup>
    <OutputType>Exe</OutputType>
    <TargetFramework>net8.0</TargetFramework>
    <ImplicitUsings>enable</ImplicitUsings>
    <Nullable>enable</Nullable>
  </PropertyGroup>
</Project>
```

دو پرچم آخر مهم‌اند: `ImplicitUsings` یعنی `using System;` و چند using پرکاربردِ دیگر به‌صورت سراسری تزریق می‌شوند؛ `Nullable` یعنی **Nullable Reference Types** فعال است (فصل ۲ را ببینید — از تجربهٔ عملی حیاتی است).

## ۱.۵ top-level statements و تحلیل Hello World

کوچک‌ترین برنامهٔ C# مدرن:

```csharp
Console.WriteLine("سلام دنیا");
```

همین یک خط است؛ کامپایلر پشت صحنه کلاس `Program` و متد `static int Main(string[] args)` را تولید می‌کند (entry point synthesis). قواعد:

- فقط **یک فایل** در هر پروژه می‌تواند top-level statements داشته باشد.
- آرگومان‌های خط فرمان در متغیر محلی `args` در دسترس‌اند.
- `return n;` در انتها یعنی exit code.
- می‌توان `await` هم داخلش استفاده کرد (فصل ۱۰).

تحلیل خط‌به‌خط `Console.WriteLine`:

- `Console` کلاسی در `System` namespace است (BCL).
- `WriteLine` متدی static با چند overload (۱۹ امضای مختلف برای انواع مختلف).
- رشتهٔ `"سلام دنیا"` یک شیء immutable روی heap است (فصل ۴).
- در runtime، JIT اولین‌بار که متد صدا زده می‌شود IL آن را کامپایل می‌کند؛ دفعات بعد از کدِ کش‌شدهٔ بومی اجرا می‌شود (tiered compilation: اول با JIT سریعِ کم‌بهینه، بعد با JIT کامل).

**مثال‌های این فصل**: `Ch01Hello.cs` و `Ch01Types.cs`

---

# فصل ۲ — انواع داده: از int تا record

## ۲.۱ دو خانوادهٔ بزرگ: value type و reference type

**Value type** ها (primitive، struct، enum، tuple) مقدارشان «در جا» ذخیره می‌شود: متغیر محلی در stack frame، فیلدِ شیء داخل خودِ شیء. کپی‌برداری یعنی کپیِ کامل مقدار.

**Reference type** ها (class، record، array، string، delegate) خودِ شیء روی heap زندگی می‌کند و متغیر فقط «آدرس» (مرجع) نگه می‌دارد. کپی‌برداری یعنی کپیِ آدرس — دو اسم، یک شیء.

```csharp
int a = 10;
int b = a;          // کپی مقدار — مستقل
b = 99;             // a همچنان 10 است

int[] x = [1, 2, 3];
int[] y = x;        // کپی مرجع — مشترک
y[0] = 99;          // x[0] هم 99 شد!
```

نکتهٔ عملی: نوع‌های عددی، `bool`، `char` و struct های کوچکِ ساده → value type منطقی است (بدون allocation، cache-friendly). هر چیز «هویت» یا «زندگیِ بلند» دارد → reference type.

**boxing**: وقتی value type را داخل `object` (یا اینترفیس) می‌گذاریم، کپیِ مقدار داخل شیءِ جدیدی روی heap جا می‌گیرد. boxing مخفی یکی از منابع اصلی allocation ناخواسته است:

```csharp
object boxed = 42;                  // boxing
int n = (int)boxed;                 // unboxing
```

## ۲.۲ جدول primitive ها

| نوع | اندازه | بازه/دقت | یادداشت |
|------|--------|-----------|---------|
| `sbyte/byte` | 1 | −۱۲۸..۱۲۷ / ۰..۲۵۵ | امضادار/بی‌امضا |
| `short/ushort/int/uint` | 2/2/4/4 | … | `int` پیش‌فرض عدد صحیح |
| `long/ulong` | 8 | ±9.2e18 | پسوند `L` |
| `float` | 4 | ~۷ رقم دقت | پسوند `f` — دقت کم! |
| `double` | 8 | ~۱۵-۱۶ رقم | پیش‌فرض اعشاری |
| `decimal` | 16 | ~۲۸-۲۹ رقم دقیق (base-10) | **پول و شمارش دقیق** |
| `bool` | 1 | true/false | تبدیل ضمنی به عدد ندارد |
| `char` | 2 | UTF-16 code unit | `'س'` با single-quote |

`decimal` برای مباحث مالی الزامی است: `0.1` در `double` دقیقاً قابل نمایش نیست (IEEE754 پایهٔ ۲)، ولی در `decimal` (پایهٔ ۱۰) هست.

## ۲.۳ `var` — type inference، نه dynamic

```csharp
var msg = "hello";     // کامپایلر می‌داند: string
msg = 42;              // ❌ خطای کامپایل
```

`var` فقط اجازه می‌دهد نوع را از سمت راست استنتاج بدهیم؛ کاملاً static typing است. `dynamic` (نادر) runtime binding دارد و در کد روزمرهٔ امن جای ندارد.

## ۲.۴ Nullable Reference Types (NRT) — انقلاب فلسفی C# 8

قبل از C# 8 هر reference type می‌توانست `null` باشد و کامپایلر ساکت بود — میلیون‌ها `NullReferenceException` تاریخ مصرف‌گذشت. با `<Nullable>enable</Nullable>`:

- `string` یعنی «قراردادِ» non-null — اگر `null` بگذارید یا از آن بدون چک استفاده کنید، **هشدار کامپایل** می‌گیرید.
- `string?` یعنی «ممکن است null باشد» — کامپایلر با flow analysis دنبال می‌کند که قبل از استفاده چک شده باشد.

```csharp
string name = GetName();          // هشدار اگر برگشتی nullable باشد
string? maybe = GetName();        // صریح: ممکن است null

int len = maybe.Length;           // ⚠ CS8602 — احتمال null
int safe = maybe?.Length ?? 0;    // ✓ null-conditional + null-coalescing
```

جعبه‌ابزار NRT:

- `?.` — فراخوانی فقط اگر null نبود
- `??` — مقدار جایگزین اگر null
- `??=` — انتساب فقط اگر null
- `x is null` / `x is not null` — الگوی تمیز
- `[NotNullWhen(false)]` و attribute های مشابه — آموزش الگوهای TryX به کامپایلر

⚠️ NRT فقط «annotation و تحلیل کامپایل» است؛ در runtime تضمین نمی‌کند. مرز با کتابخانه‌های قدیمی هنوز سوراخ است — `null!` (suppress) را فقط آگاهانه بنویسید.

## ۲.۵ record — مدل‌سازی دادهٔ مدرن

`record` (C# 9) یک reference type با **value semantics** برای برابری است؛ کامپایلر خودش این‌ها را تولید می‌کند: `Equals`، `GetHashCode`، `==/!=`، `ToString`، `Deconstruct` و پشتیبانی از `with`.

```csharp
public record Person(string Name, int Age, string? Email = null);

var a = new Person("سارا", 28);
var b = new Person("سارا", 28);
a == b;                    // True — برابری مقدار
var older = a with { Age = 29 };   // کپی non-destructive
var (name, age, _) = a;            // deconstruct
```

`record struct` هم داریم (value type با همان امکانات). برای مدل داده (DTO، پیام‌ها، event ها، value immutable) تقریباً همیشه `record` بهتر از `class` است. فصل ۵ مقایسهٔ کامل `record`/`class`/`struct` دارد.

## ۲.۶ switch expression و pattern matching

C# مدرن الگوسازی را از «شرط» به «شکل داده» منتقل کرده:

```csharp
var grade = score switch
{
    < 0             => "نامعتبر",
    >= 0 and < 50   => "مردود",
    >= 50 and < 70  => "قابل قبول",
    >= 70 and < 90  => "خوب",
    _               => "عالی",
};
```

انواع الگوها (همه در `Ch02Pattern.cs`):

- **type pattern**: `Circle c => ...`
- **property pattern**: `{ Age: < 18 }` و ترکیب‌ها
- **positional pattern**: `Rectangle(var w, var h) when w == h`
- **relational/combinator**: `>= 90 and not 100`
- **list pattern** (C# 11): `[var first, .., var last]`
- **is-pattern**: `if (o is string { Length: > 3 } s)`

مزیت واقعی: کامپایلر خستگی‌ناپذیرِ exhaustive بودن را چک می‌کند — با enum یا sealed hierarchy حذف arm پیش‌فرض `== کامپایلر خطا می‌دهد و همهٔ حالت‌ها تضمین می‌شوند.

**مثال‌های این فصل**: `Ch02Types.cs` و `Ch02Pattern.cs`

---

# فصل ۳ — کنترل جریان و متدها

## ۳.۱ ابزارهای کلاسیک + چیزهای مدرن

`if/else`، `for`، `while`، `do/while`، `switch` همگی سر جای‌اند؛ تازه‌ها:

- **Range/Index** (C# 8): `arr[^1]` آخرین عنصر، `arr[2..5]` برش. `^` از انتها می‌شمارد.
- **tuple در شرط**: `(n % 2, n > 10) switch { (0, true) => ... }` — تصمیم روی چند محور بدون if های تودرتو.
- **foreach با deconstruct**: `foreach (var (k, v) in dict)`.
- `goto` فقط در `goto case` و ماشین‌های state تولیدی معنا دارد؛ در کد دستی ممنوع.

## ۳.۲ متدها — همهٔ ابزارها

**Overload** — چند امضای هم‌نام؛ resolution کاملاً compile-time:

```csharp
int Add(int a, int b);
double Add(double a, double b);
```

**Optional/default parameters** — مقدار باید ثابتِ کامپایل باشد:

```csharp
void Greet(string name, string prefix = "جناب ") { ... }
Greet("سارا");
Greet("امیر", prefix: "مهندس ");    // named argument
```

**expression-bodied members**:

```csharp
public int Square => n * n;                  // property
public int Cube() => n * n * n;              // method
```

**local functions** — متدِ داخل متد؛ برتری‌اش نسبت به lambda: بدون allocation دلیگیت، دسترسی مستقیم به متغیرهای محلی، و می‌تواند iterator/async باشد:

```csharp
void Process()
{
    IEnumerable<int> Evens() => nums.Where(n => n % 2 == 0);   // local function
    foreach (var e in Evens()) { ... }
}
```

**`params`** برای تعداد متغیر آرگومان؛ **`ref`/`in`/`out`** برای پاس‌دادن با مرجع (`ref return` هم داریم — `Ch03Methods.cs`)؛ **extension method** برای افزودن متد به نوع‌های موجود (فصل ۱۱ زیربنای LINQ است).

**Primary constructor** (C# 12) — پارامترها مستقیم در اعلان کلاس:

```csharp
public class Employee(string name, string dept)
{
    public string Name { get; } = name;      // capture در فیلد/property
}
```

## ۳.۳ `yield return` — تولید تنبل دنباله‌ها

`yield return` متد را به **state machine** تبدیل می‌کند: هر بار که consumer یک عنصر می‌خواهد، اجرا از همان‌جا ادامه می‌یابد. هیچ لیستی ساخته نمی‌شود:

```csharp
static IEnumerable<int> Fibonacci(int count)
{
    int a = 0, b = 1;
    for (int i = 0; i < count; i++)
    {
        yield return a;
        (a, b) = (b, a + b);
    }
}
```

می‌توان دنبالهٔ **بی‌نهایت** ساخت (`for (;;) yield return i;`) چون فقط با مصرفِ consumer جلو می‌رود — `Take(15)` آن را متوقف می‌کند. `yield break` پایان زودهنگام است. LINQ (فصل ۷) از پایه بر همین مکانیزم بنا شده.

**مثال‌های این فصل**: `Ch03Flow.cs`، `Ch03Methods.cs`، `Ch03Yield.cs`

---

# فصل ۴ — رشته‌ها: immutable و کارایی

## ۴.۱ immutability

`string` تغییرناپذیر است: هر عمل «تغییر» (`+`، `Replace`، `Substring`، `Trim`) شیء جدیدی روی heap می‌سازد. نتیجه:

```csharp
string s = "";
for (int i = 0; i < 5_000; i++) s += "x";     // ~۵۰۰۰ allocation → O(n²)
```

راه‌حل: `StringBuilder` — بافر داخلی با رشد دوبرابری، `Append` ارزان، و `ToString()` در انتها. در `Ch04Strings.cs` اختلاف زمانی را با Stopwatch می‌بینید.

## ۴.۲ interpolation کامل

```csharp
var name = "سارا"; var score = 91.4567;
$"سلام {name}";                        // پایه
$"{score:F1}";                          // فرمت: 91.5
$"{name,10} / {score,-10}";             // هم‌ترازی: راست‌چین/چپ‌چین
$"{score switch { > 90 => "A", _ => "B" }}"   // عبارت داخل interpolation (پرانتز برای ternary)
```

**Raw string literal** (C# 11) — بدون escape برای JSON/regex/مسیر ویندوز:

```csharp
var json = """
    { "name": "سارا", "path": "C:\temp\new" }
    """;

var msg = $$""" مقدار: {{score}} """;    // با $$ شروع interpolation با {{}} می‌شود
```

## ۴.۳ Span\<T\> — پنجرهٔ بدون-کپی

`Span<T>` (و `ReadOnlySpan<char>` برای رشته‌ها) «نمای (شروع، طول)» روی حافظهٔ پیوسته است؛ slicing بدون کپی:

```csharp
ReadOnlySpan<char> s = "id=42;name=sara".AsSpan();
// پارس با IndexOf/Slice — صفر allocation
```

قواعد: `ref struct` است → فقط روی stack (نه فیلد کلاس، نه در async)؛ `Memory<T>` نسخهٔ heap-able برای async. کارایی پارس‌های داغ (JSON، HTTP) در دات‌نت مدرن عمدتاً حاصل همین تکنیک است. مثال کامل: `Ch04Span.cs`.

## ۴.۴ culture — ریشهٔ باگ‌های ظریف

اعداد و تاریخ‌ها وابسته به culture اند. جداکنندهٔ اعشار در fa-IR «/» است و در en-US «.»:

```csharp
double d = 1234.56;
d.ToString("N2", faCulture);          // ۱٬۲۳۴/۵۶
double.TryParse("1234/56", fa)         // → true در culture فارسی!
```

قاعدهٔ عملی: برای دادهٔ «سیستمی» (ذخیره/تبادل) همیشه `CultureInfo.InvariantCulture`؛ برای نمایش به کاربر، culture محلی. و برای تاریخ شمسی، `System.Globalization.PersianCalendar` بدون هیچ کتابخانهٔ خارجی کافی است.

**مثال‌های این فصل**: `Ch04Strings.cs` و `Ch04Span.cs`

---

# فصل ۵ — شیءگرایی (OOP) کامل

## ۵.۱ class و property های مدرن

```csharp
public class Employee(string name, string dept)
{
    public string Name { get; } = name;               // init-onlyِ ضمنی از primary ctor
    public string Dept { get; init; }                 // فقط در object initializer
    public decimal Salary { get; private set; }       // encapsulation: تغییر فقط داخل
    public required int Id { get; init; }             // الزام مقدار هنگام ساخت (CS9035)
}
```

- `init` (C# 9): فقط در constructor/object initializer قابل مقداردهی — immutable-friendly.
- `required` (C# 11): کامپایلر اجازهٔ `new` بدون آن فیلد را نمی‌دهد.
- auto-property با `private set` هنوز بهترین encapsulation روزمره است.
- property علاوه بر encapsulation، binding/serialization/reflection-friendly است — به همین دلیل فیلد public ننویسید.

## ۵.۲ وراثت، abstract و sealed

```csharp
public abstract class Shape
{
    public abstract double Area();                    // باید override شود
    public virtual string Describe() => "شکل";        // می‌شود override کرد
}
public sealed class Circle(double r) : Shape          // sealed: آخرین حلقه
{
    public override double Area() => Math.PI * r * r;
}
```

- `abstract`: قرارداد با پیاده‌سازیِ ناقص؛ قابل instantiation نیست.
- `virtual/override`: چندریختی (polymorphism) — فراخوانی از نوع پایه، اجرای نوع واقعی.
- `sealed`: توقف وراثت. علاوه بر design intent، به JIT اجازهٔ **devirtualization** می‌دهد (چون مطمئن است override دیگری وجود ندارد) — این بهینه‌سازی واقعی است.
- `base.` برای دسترسی به پیاده‌سازی والد.

## ۵.۳ interface — قرارداد مدرن

```csharp
public interface ILogger
{
    void Log(string message);                 // abstract
    void LogError(string msg) => Log("[ERR] " + msg);   // default implementation (C# 8)
}
```

**Default interface methods** اجازه می‌ند extension-like رفتار داخل خود interface باشد؛ برای اضافه‌کردن قابلیت بدون شکستن implementer های موجود. کلاس فقط چیزی را override می‌کند که لازم دارد. (نکته: فراخوانی default impl فقط از طریق متغیرِ نوعِ interface ممکن است.)

interface ها از C# 8: static members؛ از C# 11: `static abstract` (زیربنای generic math). کلاس می‌تواند چند interface را پیاده کند — وراثتِ چندگانهٔ رفتار (نه state).

## ۵.۴ operator overloading

```csharp
public readonly struct Money(decimal amount, string currency)
{
    public static Money operator +(Money a, Money b) { ... }
    public static bool operator >(Money a, Money b) => a.Amount > b.Amount;
    public static implicit operator decimal(Money m) => m.Amount;   // تبدیل بی‌صدا
}
```

قواعد حرفه‌ای: جفت‌های `==`/`!=`، `>`/`<` را همیشه با هم بنویسید؛ `==` را override کردید؟ `Equals` و `GetHashCode` را هم (وگرنه warning). implicit فقط وقتی تبدیل بی‌ضرر و همیشه‌موفق است.

## ۵.۵ record در برابر class در برابر struct — جدول تصمیم

| معیار | `record` | `class` | `struct` |
|--------|----------|---------|----------|
| نوع | reference | reference | value |
| برابری | مقدار (تولیدی) | مرجع (خودتان بنویسید) | مقدار (بایت‌به‌بایت) |
| تغییرپذیری | immutable-friendly (`with`) | آزاد | بهتر است readonly |
| inheritance | بله (بین record ها) | بله | خیر (فقط interface) |
| allocation | heap | heap | stack/inline |
| کِی؟ | داده، DTO، event | سرویس، state، موجودیتِ چرخهٔ عمر | مختصات، مقادیر کوچک (~<۱۶ بایت) |

`record struct`: رفتار value + امکانات record. `readonly struct` تضمین عدم تغییر و بهینه‌سازی copy را می‌دهد.

**مثال‌های این فصل**: `Ch05Oop.cs` و `Ch05Adv.cs`

---

# فصل ۶ — مدل حافظه و GC

## ۶.۱ stack و heap

- **Stack**: فریم‌های متد، متغیرهای محلی، پارامترها. LIFO، فوق‌العاده سریع (حرکت یک pointer)، عمرِ خودکار و deterministic — با خروج از متد، همه‌چیز جمع می‌شود.
- **Heap** (managed): خانهٔ اشیاء reference type و بافرهای بزرگ. تخصیص سریع است (bump allocation در نسل ۰) اما جمع‌آوری به GC وابسته است — nondeterministic.

هر شیءِ heap یک **object header** (type handle + sync block) دارد؛ به همین دلیل هزینهٔ allocation ساختار کوچک صفر نیست. `struct` ها به‌عنوان فیلد یا آرایه، header جدا ندارند — به همین دلیل آرایهٔ `struct` cache-friendly است.

## ۶.۲ نسل‌های GC — چرا بخش‌بندی؟

فرضیهٔ آماریِ generational: «اکثر اشیاء جوان می‌میرند». پس GC نواحی با هزینهٔ نامتناسب می‌سازد:

- **Gen 0**: همهٔ شیءهای تازه. جمع‌آوری بسیار ارزان و مکرر (چند ms یا کمتر).
- **Gen 1**: بازمانده‌های یک جمع‌آوری gen 0 — بافر بین gen 0 و 2.
- **Gen 2**: اشیاء بلندعمر. جمع‌آوری full و گران — دشمن سرورهای با حافظهٔ زیاد.
- **LOH** (Large Object Heap): allocation های بزرگ‌تر از ~۸۵هزار بایت مستقیم اینجا می‌روند (آرایهٔ ۱۰۰هزار `int` = ۴۰۰KB → LOH). جمع‌آوری LOH گران است و fragmentation ایجاد می‌کند؛ از .NET 8 در تنظیم `GCSettings` می‌شود پاک‌سازی فشرده خواست.

شیءِ زنده بعد از هر جمع‌آوری به نسل بالاتر «ارتقا» (promote) می‌شود. diagnostic:

```csharp
GC.CollectionCount(0);                 // تعداد GC های نسل ۰
GC.GetTotalMemory(false);
GC.GetGCMemoryInfo();                  // pause durations، heap size و…
GC.GetAllocatedBytesForCurrentThread();
```

## ۶.۳ حالت‌های GC

- **Workstation GC**: پیش‌فرض برنامه‌های interactive (desktop، ابزارها). GC با UI هم‌زیستی می‌کند (concurrent/background).
- **Server GC**: یک heap و یک thread GC به ازای هر core → throughput بالا به بهای حافظهٔ بیشتر. فعال‌سازی در csproj/runtimeconfig: `<ServerGarbageCollection>true</ServerGarbageCollection>`. برای وب‌سرورها تقریباً همیشه روشنش کنید.
- **GC modes**: `NonConcurrent` (پاوس کامل)، `Background` (پیش‌فرض workstation/server — نسل ۲ در پس‌زمینه، فقط نسل ۰/۱ پاوس کوتاه).

## ۶.۴ Dispose و الگوی IDisposable

GC حافظهٔ **managed** را می‌فهمد؛ file handle، socket، حافظهٔ native را نه. مدیریت این‌ها دست ماست:

```csharp
// حالت ساده و رایج (sealed class):
public sealed class FileResource : IDisposable
{
    public void Dispose()
    {
        if (_handle is null) return;      // idempotent
        // آزادسازی…
        _handle = null!;
        GC.SuppressFinalize(this);
    }
}
```

قواعد استفاده:

```csharp
using (var r = new FileResource()) { r.Work(); }   // scope مشخص
using var r = new FileResource();                   // C# 8: تا پایان scope
await using var ar = new AsyncResource();           // IAsyncDisposable (فصل ۱۰)
```

`using` تضمین می‌کند Dispose حتی هنگام exception هم اجرا شود (try/finally تولید می‌کند).

## ۶.۵ finalizer و SafeHandle — آخرین تور

```csharp
public class NativeBuffer : IDisposable
{
    ~NativeBuffer() => Dispose(false);   // فقط اگر Dispose فراموش شد — زمان‌بندی نامعلوم
    public void Dispose() { Dispose(true); GC.SuppressFinalize(this); }
    protected virtual void Dispose(bool disposing) { ... }
}
```

- finalizer (سینتکس `~Klass()`) فقط توسط GC و در زمان نامشخص اجرا می‌شود؛ شیء را یک نسل زنده‌تر نگه می‌دارد و throughput را می‌گیرد — «شبکهٔ ایمنی» است نه مسیر اصلی.
- **الگوی کامل**: کلاسِ باز باید `Dispose(bool)` و `~Klass()` داشته باشد؛ کلاس sealed نه.
- **SafeHandle** wrapper استاندارد BCL برای handle های native (فایل، …) — CriticalFinalizerObject با تضمین execution؛ هرجا native handle دارید اول دنبال SafeHandle بگردید (`FileStream` داخلش همین کار را می‌کند).

**مثال‌های این فصل**: `Ch06Memory.cs` و `Ch06Dispose.cs`

---

# فصل ۷ — کالکشن‌ها، IEnumerable و LINQ

## ۷.۱ کالکشن‌های BCL و پیچیدگی‌شان

| کالکشن | Add | Lookup | Remove | کاربرد |
|---------|-----|--------|--------|--------|
| `List<T>` | O(1)* | index O(1)، جست‌وجو O(n) | O(n) | دنبالهٔ عمومی |
| `Dictionary<K,V>` | O(1)† | O(1)† | O(1)† | نگاشت کلید→مقدار |
| `HashSet<T>` | O(1)† | O(1)† | O(1)† | مجموعهٔ یکتا |
| `Queue<T>` | Enqueue O(1) | — | Dequeue O(1) | FIFO |
| `Stack<T>` | Push O(1) | — | Pop O(1) | LIFO |
| `SortedList<K,V>` | O(n) | O(log n) | O(n) | مرتب‌شده |

\* amortized (رشد دوبرابریِ capacity) — سایزِ تقریبی را از قبل بدهید.
† میانگین؛ بدترین حالت O(n) در hash collision های بد.

الگوهای کلیدی:

```csharp
dict.TryGetValue("key", out var v);               // بدون exception
counts[c] = counts.GetValueOrDefault(c) + 1;       // شمارش
var set = new HashSet<string>(comparer);           // comparer → رفتار یکتایی
```

## ۷.۲ IEnumerable/IEnumerator — قراردادِ پیمایش

هر چیزی که «می‌شود با foreach پیمود» `IEnumerable<T>` است — فقط یک متد دارد: `GetEnumerator()`. `IEnumerator` حالت پیمایش را نگه می‌دارد (`Current`، `MoveNext()`). این جداسازی یعنی:

- **deferred/lazy**: تولید عنصر در لحظهٔ مصرف (`yield return` فصل ۳).
- **composability**: زنجیرهٔ operator ها بدون ساخت کالکشن میانی.
- هر کالکشن، حتی دنبالهٔ تولیدشده با تابع، همین قرارداد را دارد.

## ۷.۳ LINQ — زبانِ پرس‌وجوی داخلی

```csharp
var top = students
    .Where(s => s.Grade >= 85)              // فیلتر
    .OrderByDescending(s => s.Grade)        // مرتب‌سازی
    .Select(s => new { s.Name, s.Grade })   // projection (anonymous type)
    .ToList();                              // materialize
```

operator های پرکاربرد:

- **فیلتر/پرش**: `Where`، `Skip`/`Take`، `Distinct`، `First`/`SingleOrDefault`/`Any`/`All`
- **پرتاب**: `Select`، `SelectMany` (flatten!)، `Cast`/`OfType`
- **گروه‌بندی**: `GroupBy` → `IEnumerable<IGrouping<K,T>>`
- **اتصال**: `Join` (inner) و `GroupJoin` (grouped/left-like)
- **تجمیع**: `Sum`/`Average`/`Min`/`Max`/`Count`/`Aggregate` (کاهش آزاد)
- **مجموعه**: `Union`/`Intersect`/`Except`/`Zip`

`Aggregate` برای هر «جمع‌کردنِ» سفارشی:

```csharp
var total = items.Aggregate(seed, (acc, x) => acc + x.Price);
```

## ۷.۴ deferred در برابر immediate — مفهومی که must-know است

ساخت query اجرایی در کار نیست؛ فقط «توصیف» ساخته می‌شود. اجرا هنگام **شمارش** (foreach، ToList، Count، …) رخ می‌دهد:

```csharp
var q = list.Where(Filter);     // هیچ اتفاقی نیفتاد
var n = q.Count();              // اجرا ۱
var m = q.Max();                // اجرا ۲ — دوباره از صفر!
```

**خطای multiple enumeration**: اگر منبع سربار دارد (پایگاه داده، فایل) یا نتیجهٔ محاسباتی است، هر شمارش = هزینهٔ کامل. راه‌حل: یک بار `ToList()/ToArray()` و مصرفِ نتیجه.

جدول:

| Deferred (تا مصرف) | Immediate (همان‌جا) |
|---|---|
| `Where`، `Select`، `OrderBy`، `GroupBy`، `Skip/Take`، `SelectMany`… | `ToList/ToArray/ToDictionary/ToHashSet`، `Count`، `First`، `Any`، `Sum`، `Max`، `Aggregate`… |

نکتهٔ ظریف: `OrderBy` خودش deferred است ولی هنگام اجرا **کل** دنباله را بافر می‌کند (مرتب‌سازیِ eager در دلِ lazy pipeline).

**مثال‌های این فصل**: `Ch07Collections.cs` و `Ch07Linq.cs`

---

# فصل ۸ — Generics

## ۸.۱ چرا generics؟

قبل از generics همه چیز `object` بود → casting + boxing + خطای runtime. generics ها **reified** اند: هر instantiation (مثلاً `List<int>` در برابر `List<string>`) کد native جدا و type-safe دارد — برخلاف Java که با type erasure پارامترها را پاک می‌کند. یعنی کارایی و امنیتِ کامپایل، هم‌زمان.

## ۸.۲ constraints با `where T:`

```csharp
public class Repository<T> where T : class, INamed, new()
{ ... }
```

| Constraint | معنا |
|---|---|
| `where T : struct` / `: class` | value / reference type |
| `where T : new()` | سازندهٔ بدون پارامتر دارد → `new T()` |
| `where T : BaseClass` | پایه یا فرزندش |
| `where T : ISomeInterface` | قرارداد را پیاده می‌کند |
| `where T : notnull` | غیر-null (برای NRT) |
| `where T : unmanaged` | بدون مرجعِ داخل (interop/pointer) |
| `where T : U` | نوع‌دوست: `U` derived از/مصرف‌کنندهٔ `T` |

بدون constraint روی `T` فقط `object` operations در دسترس است؛ constraint درها را باز می‌کند.

## ۸.۳ variance — `out` و `in`

```csharp
IEnumerable<Animal> animals = new List<Cat>();     // ✓ covariance (out)
Action<Animal> feed = feedCat;                      // ✓ contravariance (in) — برعکسِ جهت وراثت
List<Animal> list = new List<Cat>();               // ✗ List<T> invariant است
```

قاعدهٔ طلایی:

- **`out T` (covariance)**: `T` فقط «خروجی» است (تولید می‌کند) → می‌شود نوعِ دقیق‌تر را جای نوع پایه گذاشت. مثل `IEnumerable<out T>`، `Func<in T, out TResult>`.
- **`in T` (contravariance)**: `T` فقط «ورودی» است (مصرف می‌کند) → برعکس. مثل `Action<in T>`، `IComparer<in T>`.
- اگر `T` هم ورودی هم خروجی است (مثل `List<T>` که `Add(T)` و `this[T]` دارد) → invariant اجباری است، وگرنه type safety می‌شکند.

## ۸.۴ default و generic math

```csharp
T x = default;                    // صفر/باطنِ T
T? y = default;                   // Nullable<T> برای struct، null برای reference
```

**Generic math** (C# 11/.NET 7): interface های `System.Numerics` با `static abstract` members — عملگرها را به interface می‌برند تا یک الگوریتم روی همهٔ عدد ها کار کند:

```csharp
static T Sum<T>(params T[] values) where T : System.Numerics.INumber<T>
{
    T total = T.Zero;
    foreach (var v in values) total += v;
    return total;
}
```

`INumber<T>` سلسله‌مراتب کامل `IAdditionOperators`، `IComparisonOperators` و… را جمع می‌کند؛ `T.Zero`، `T.One` و operator ها همه static abstract اند. مثال کاربردی در `Ch08Generics.cs` و بحث مفهومی static abstract در `Ch05Oop.cs`.

**مثال این فصل**: `Ch08Generics.cs`

---

# فصل ۹ — Exception ها

## ۹.۱ مدل استثنای دات‌نت

Exception در دات‌نت شیءای است که با `throw` پرتاب و با `catch` گرفته می‌شود و stack را «unwind» می‌کند. سلسله‌مراتب: `Exception` → `SystemException` → ... مهم‌ها: `ArgumentNullException`، `ArgumentException`، `InvalidOperationException`، `FormatException`، `IndexOutOfRangeException`، `DivideByZeroException`، `NullReferenceException`.

قواعد بکارگیری:

```csharp
try
{
    risky();
}
catch (DivideByZeroException ex) when (context.IsRecoverable)   // filter!
{
    // فقط همین نوع و فقط با این شرط
}
catch (InvalidOperationException)                 // ترتیب: خاص → عمومی
{
}
finally
{
    // همیشه — پاک‌سازی/لاگ؛ حتی هنگام return یا exception جدید
}
```

- **ترتیب catch ها** از خاص به عمومی؛ وگرنه کد غیرقابل‌دسترس (error کامپایل).
- **re-throw درست**: `throw;` (StackTrace اصلی حفظ می‌شود) در برابر `throw ex;` (StackTrace از این نقطه reset می‌شود — باگِ شایع تحلیل خطا!). برای catch-و-نگه‌داشتن بین لایه‌ها: `ExceptionDispatchInfo.Capture(ex).Throw()`.

## ۹.۲ exception filter با `when`

فیلترها (C# 6) قبل از ورود به catch ارزیابی می‌شوند — حتی StackTrace دست‌نخورده می‌ماند چون فریم قبل از unpack چک می‌شود:

```csharp
catch (HttpRequestException ex) when (ex.StatusCode is HttpStatusCode.TooManyRequests)
{
    // فقط retry منطقی همین‌جا
}
```

## ۹.۳ custom exception استاندارد

```csharp
[Serializable]
public class InsufficientFundsException : Exception
{
    public int Requested { get; }
    public int Available { get; }

    public InsufficientFundsException(int requested, int available)
        : base($"موجودی کافی نیست: درخواست {requested}، موجود {available}")
        => (Requested, Available) = (requested, available);

    public InsufficientFundsException(string message, Exception inner)
        : base(message, inner) { }
}
```

قواعد: نام با پسوند `Exception`؛ ارث از `Exception` (نه از ApplicationException منسوخ)؛ constructor های (message) و (message, inner)؛ property های context را readonly بدهید؛ در `.ctor` کاملِ پیام بسازید تا logging معنا داشته باشد.

## ۹.۴ StackTrace و debugging

`ex.StackTrace` متن فریم‌هاست؛ برای تحلیل برنامه‌ای: `new StackTrace(ex, fNeedFileInfo: false)` → فریم‌ها، فایل و شمارهٔ خط (فایل/خط فقط در Debug یا PDB موجود). `ex.InnerException` زنجیرهٔ علت‌ها — wrap کنید: `throw new BatchException("دسته شکست خورد", inner);`. هرگز `InnerException` را هنگام wrap گم نکنید.

## ۹.۵ الگوی try-parse — خطای «منتظَر» استثنا نیست

ورودی کاربر و دادهٔ بیرونی خطای «عادی» اند نه استثنایی؛ exception برایشان گران و شلوغ است:

```csharp
if (int.TryParse(input, out int n)) { ... }          // bool + out
if (DateTime.TryParseExact(s, "yyyy/MM/dd", fa, DateTimeStyles.None, out var dt)) { ... }
```

در .NET 8 جایگزین مدرن `IParsable<T>.TryParse` با generic math است (فصل ۸). الگوی گسترش: متد private خودتان `bool TryXxx(input, out result)` بسازید.

## ۹.۶ Exception در برابر Result — مقایسهٔ مهندسی

| | Exception | Result/Option (کشتِ Go/Rust) |
|---|---|---|
| مخاطب | «شرایط غیرعادی» (disk، null داخلی، panic منطقی) | «خطای موردِ انتظار» (validation، not-found، business rule) |
| هزینه | unwind + allocation + StackTrace | تقریباً صفر (struct) |
| خوانایی | flow جدا از خروجی — نقطهٔ ضعف و قوت | flow صریح در امضا — caller را وادار به رسیدگی |
| compose | با try/finally | با pattern matching |

در C# بومی Result نداریم؛ تیم‌ها گاهی خودشان `Result<T, E>` می‌سازند. توصیهٔ عملی: استثنا را «استثنایی» نگه دارید؛ برای خطای مورد انتظار TryParse یا Result.

**مثال این فصل**: `Ch09Exceptions.cs`

---

# فصل ۱۰ — async/await کامل

## ۱۰.۱ مدل

`async/await` (C# 5) مدل continuation است که کامپایلر آن را به state machine ترجمه می‌کند:

- `Task` — قولِ اتمامِ عملیاتی بدون خروجی.
- `Task<T>` — قولِ نتیجهٔ `T`.
- `await t` — «تا اتمام t صبر کن، ولی thread را آزاد بگذار؛ ادامهٔ متد را بعدش اجرا کن».

```csharp
public async Task<string> FetchTitleAsync(string url)
{
    var html = await new HttpClient().GetStringAsync(url);
    return ExtractTitle(html);
}
```

پس از `await`، ادامهٔ متد دوباره زمان‌بندی می‌شود — روی چه thread ی؟ به **SynchronizationContext** بستگی دارد (پایین‌تر). در console/ASP.NET Core کد بعد از await روی thread pool ادامه می‌یابد؛ نکتهٔ مهم: «ممکن است thread عوض شود» — به state مشترکِ بدون lock حساس باشید.

**قانون نام‌گذاری**: متدهای async با پسوند `Async`؛ عادتِ کل اکوسیستم است.

## ۱۰.۲ SynchronizationContext و ConfigureAwait

- UI framework ها (WinForms/WPF/MAUI) یک `SynchronizationContext` دارند: continuation بعد از await باید به UI thread برگردد (وگرنه دسترسی به کنترل‌ها exception می‌دهد).
- `ConfigureAwait(false)` یعنی «برگشتن لازم نیست، هر thread pool ی باشد ادامه بده».

قاعدهٔ عملی:

| کد | ConfigureAwait |
|---|---|
| Application (UI/به‌طور کلی لایهٔ app) | لازم نیست (تا به context برگردد) |
| **کتابخانه/کلاس‌های عمومی** | **همیشه `ConfigureAwait(false)`** — قفل‌نکردن caller + کارایی |

console و ASP.NET Core اساساً context ندارند → خطر deadlock تقریباً صفر، ولی کتابخانهٔ نوشته‌شده باید هر دو دنیا را پشتیبانی کند.

## ۱۰.۳ ترکیب Task ها

```csharp
var results = await Task.WhenAll(t1, t2, t3);    // همهٔ موازی I/O — جمع ~max نه sum
var first   = await Task.WhenAny(t1, t2);        // اولین کامل‌شده (race/timeout)
await Task.Delay(100, token);                    // await-able sleep
```

`Task.WhenAll` اگر چندتا fail شوند، `AggregateException` (یا اولین) را می‌دهد — برای دیدن همهٔ خطاها تک‌تک Task ها را چک کنید. الگوی timeout: `await Task.WhenAny(work, Task.Delay(ms))`.

## ۱۰.۴ Task.Run در برابر true async

- **Task.Run** = صف‌کردن کارِ CPU روی thread pool. در app های دسکتاپ برای UI-free عالی؛ در سرورها فقط برای work های سنگینِ جدا (نه per-request — thread pool starvation می‌سازد).
- **True async** = API که واقعاً I/O را async کامل می‌کند (`Stream.ReadAsync`، `HttpListener`…) — thread مصرف نمی‌کند.
- قانون: از sync API با Task.Run «async ساختگی» نسازید مگر در لایهٔ UI.

## ۱۰.۵ CancellationToken — مفصل

Cancellation در دات‌نت **cooperative** است: هیچ‌کس از بیرون متد شما را نمی‌کُشد؛ شما باید token را بپرسید و پاس بدهید:

```csharp
public async Task ProcessFeedAsync(CancellationToken token)
{
    foreach (var url in urls)
    {
        token.ThrowIfCancellationRequested();          // چک‌پوینت
        var html = await http.GetStringAsync(url, token);   // پاس‌دادن به پایین
    }
}
```

- `CancellationTokenSource` (CTS) منبع است: `Cancel()`، `CancelAfter(ms)`، `new CTS(TimeSpan)`.
- `token.IsCancellationRequested` (bool) یا `token.ThrowIfCancellationRequested()` (exception `OperationCanceledException`).
- استثنای لغو باید «عادی» خوانده شود؛ لغوِ کاربر خطا نیست. اگر خودتان OCE پرتاب می‌کنید، همان token را داخل exception بگذارید.
- الگوی API: هر متدِ async عمومی باید پارامتر آخرش `CancellationToken token = default` باشد.
- ثبت منابع: `token.Register(() => cleanup())` و `linked = CancellationTokenSource.CreateLinkedTokenSource(t1, t2)`.

## ۱۰.۶ ValueTask و ValueTask\<T\>

اگر متد اغلب **بدون رفتن به مسیر async** نتیجه می‌دهد (cache hit)، `Task<T>` همیشه allocation دارد؛ `ValueTask<T>` می‌تواند نتیجه را مستقیم برگرداند:

```csharp
public ValueTask<int> GetAsync(string key)
    => _cache.TryGetValue(key, out var v)
       ? new ValueTask<int>(v)                 // sync path — صفر allocation
       : new ValueTask<int>(LoadSlowAsync(key));
```

محدودیت‌ها: فقط **یک بار** قابل await؛ `.Result` فقط بعد از completion؛ به `AsTask()` تبدیل کنید اگر ذخیره/چندبار-مصرف لازم است. پیش‌فرض Task بماند؛ ValueTask وقتی profile نشان داد.

## ۱۰.۷ دام‌ها — فهرست کامل

1. **async void**: exception آن قابل catch نیست و process را می‌ترکاند؛ فقط برای event handler های UI. → همیشه `async Task`.
2. **fire-and-forget**: `DoAsync();` بدون await — exception بلعیده می‌شود و ترتیب اجرا نامرئی. اگر عمدی است: `_ = DoAsync();` + try/catch داخل متد + کامنت.
3. **`.Result`/`.Wait()`**: در context دار deadlock کامل (پایین)؛ در context-less هم thread را می‌بلعد. → `await`. (تنها bridge: `GetAwaiter().GetResult()` در main قدیمی/سازگاری).
4. **deadlock کلاسیک**: Thread A منتظر `.Result` می‌ماند؛ continuation برای اجرا باید به همان context (A) برگردد → بن‌بست. حل: await تا انتها یا ConfigureAwait(false) در کتابخانه.
5. **async بدون await** (CS1998): متد sync است با wrapper بیهوده — async را حذف کنید و مستقیم Task برگردانید.
6. **Token ندادن**: کاربر نمی‌تواند توقف بخواهد؛ در سرورها shutdown طول می‌کشد.
7. **Task.Run در ASP.NET per-request**: starvation thread pool.

جدول don't/do (همان چیزی که در `Ch10Traps.cs` چاپ می‌شود):

| ✗ نکن | ✓ بکن |
|---|---|
| `async void` (جز event handler) | `async Task` / `async Task<T>` |
| `.Result` / `.Wait()` | `await` |
| `Task.Run` برای I/O | native async API |
| async بدون await | حذف async یا `return Task` |
| fire-and-forget بدون try/catch | logging داخل متد + `_ =` صریح |
| خالی‌گرفتن CancellationToken | پاس‌دادن token در همهٔ لایه‌ها |

**مثال‌های این فصل**: `Ch10Async.cs` و `Ch10Traps.cs`

---

# فصل ۱۱ — Delegate، Event و Observer

## ۱۱.۱ delegate — نوعِ «تابع»

```csharp
public delegate int Transformer(int n);     // امضا را به‌عنوان نوع تعریف کن

Transformer t = Square;                     // متد نام‌دار
Transformer l = static n => n * n;          // lambda؛ static → بدون capture
```

دو delegate عمومیِ همه‌جا حاضر (تقریباً دیگر delegate سفارشی نمی‌نویسند):

```csharp
Func<int, int, int> add = (a, b) => a + b;   // آخرین generic = خروجی
Action<string> print = Console.WriteLine;    // void
Predicate<int> even = n => n % 2 == 0;       // bool (قدیمی؛ Func<int,bool> مدرن‌تر)
```

**Multicast**: `+`/`+=` چند متد را زنجیر می‌کند (هر delegate در واقع لیستی از invocation هاست). رفتار خطا: اگر یکی exception بدهد، بقیه اجرا نمی‌شوند — برای فراخوانی امنِ multicast از `GetInvocationList()` بگذرید.

**Lambda و closure**: lambda متغیرهای بیرونی را capture می‌کند (به closure class تبدیل می‌شود) — دقت کنید حلقه‌ای `for` کلاسیک متغیر مشترک دارد (این باگ معروف pre-C#5 دیگر در foreach حل شده)؛ در حلقه‌های async هنوز با `foreach` یا متغیر محلی کپی بگیرید.

## ۱۱.۲ event — notification امن

event یک multicast delegate است با encapsulation: بیرون از کلاس فقط `+=`/`-=` (نه invoke، نه خواندن):

```csharp
public class Stock
{
    public event EventHandler<PriceChangedEventArgs>? PriceChanged;

    private decimal _price;
    public decimal Price
    {
        get => _price;
        set
        {
            if (_price == value) return;
            var old = _price;
            _price = value;
            PriceChanged?.Invoke(this, new PriceChangedEventArgs(/*…*/));   // null-safe invoke
        }
    }
}
```

الگوی استاندارد: `EventHandler<TArgs>`، event null-able، EventArgs با دادهٔ تغییر، invoke با `?.Invoke`. مشکل کلاسیک: handler که ثبت می‌کند و حذف نمی‌کند → memory leak (event source، مشترک را زنده نگه می‌دارد) — `IDisposable` subscription یا weak event.

## ۱۱.۳ Observer با IObserver/IObservable

BCL قرارداد استاندارد observer دارد (زیربنای Rx):

```csharp
IObservable<T>   // Subscribe(IObserver<T>) → IDisposable (unsubscribe)
IObserver<T>     // OnNext / OnError / OnCompleted
```

مثال سادهٔ TemperatureSensor در `Ch11Delegates.cs` — با extension که lambda را به observer تبدیل می‌کند، تجربهٔ نزدیک به Rx می‌سازیم: `sensor.Subscribe(t => …)` و `using` برای unsubscribe.

## ۱۱.۴ LINQ query syntax

همان فصل ۷، شکل دوم نوشتار:

```csharp
var report =
    from s in students
    where s.Grade >= 70
    orderby s.Grade descending
    group s.Name by s.City into g
    select $"{g.Key}: {string.Join("+", g)}";
```

کامپایلر **دقیقاً** به همان زنجیرهٔ متدی ترجمه می‌کند (`Where`، `OrderBy`، `GroupBy`…) — دو syntax، یک IL. query syntax فقط برای چند ساختیان مزیت خوانایی دارد: `join … on … equals`، `group … by … into` و `let`. انتخاب نهایی سلیقهٔ تیم است.

**مثال این فصل**: `Ch11Delegates.cs`

---

# فصل ۱۲ — اکوسیستم دات‌نت و الگوهای طراحی

## ۱۲.۱ dotnet CLI عمیق

```bash
dotnet new sln                                    # solution
dotnet new console/classlib/xunit -o src/App
dotnet sln add src/App/App.csproj
dotnet add src/App reference src/Lib/Lib.csproj   # project reference

dotnet build -c Release
dotnet test                                       # اجرای همهٔ تست‌ها

# استقرار:
dotnet publish -c Release -o publish
dotnet publish -c Release -p:PublishSingleFile=true          # single-file (bundle)
dotnet publish -c Release -p:SelfContained=true -r linux-x64  # همراه runtime — بدون نصب SDK روی هدف
dotnet publish -c Release -p:PublishAot=true                  # Native AOT
```

- **Single-file**: همه‌ assembly ها داخل یک executable بسته می‌شوند؛ runtime همچنان IL+JIT (framework-dependent یا self-contained).
- **Native AOT** (.NET 8): کامپایل مستقیم به machine code در build؛ startup فوق‌سریع و بدون JIT/IL، ولی reflection محدود، dynamic پشتیبانی ناقص، و همهٔ generic instantiation ها باید در compile-time شناخته شوند. برای tools و serverless عالی؛ برای برنامه‌های reflection-heavy (مثل همین پروژهٔ ۳ ما) مناسب نیست.
- ابزارهای جانبی: `dotnet format` (فرمت)، `dotnet workload`، `dotnet tool install -g …` (ابزار global مثل `dotnet-ef`).

## ۱۲.۲ تست — MSTest/xUnit مفهومی

دو فریم‌ورک تست غالب: xUnit (محبوب‌ترین در اکوسیستم مدرن) و MSTest (رسمی مایکروسافت). ساختار مفهومی مشترک:

```csharp
[Fact]                                  // یک تست (xUnit)
public void Withdraw_Insufficient_Throws()
{
    var acc = new Account(100);
    var ex = Assert.Throws<InsufficientFundsException>(() => acc.Withdraw(500));
    Assert.Equal(400, ex.Shortfall);
}

[Theory]                                // تست پارامتری
[InlineData(0)]
[InlineData(-1)]
public void Grade_Negative_IsInvalid(int score) { … }

[Theory]
[MemberData(nameof(ScoreCases))]        // دادهٔ پیچیده از متد/property
public void Grade_Mapping(int score, string expected) { … }
```

- xUnit: هر تست در instance جدید کلاس اجرا می‌شود (isolation by default)، `Assert.Throws<T>`، constructor = setup، `IDisposable` = teardown.
- MSTest: `[TestClass]`/`[TestMethod]`، `[TestInitialize]`/`[TestCleanup]`.
- **AAA**: Arrange-Act-Assert؛ اسم تست را «رفتار» بنامید نه «متد».
- در این بستهٔ آموزشی (به‌دلیل محدودیت بدون-NuGet) تست‌ها به شکل «self-test» ساده با assert دستی در خود برنامه‌ها آمده‌اند — در پروژهٔ واقعی xUnit نصب کنید (`dotnet new xunit`).
- **Source generators** (مفهومی): کامپوننت‌های کامپایلری که در build، کد تولید می‌کنند (بدون reflection در runtime) — زیربنای `System.Text.Json` source-generation، `RegexGenerator` و logging generator. برای API های performance-critical آیندهٔ دات‌نت همین است.

## ۱۲.۳ الگوهای طراحی پرکاربرد در C#

نکتهٔ فرهنگی: C# مدرن با record/delegate/LINQ خیلی از الگوهای GoF را «بی‌نیاز» می‌کند. چه‌بسا بهترین پیاده‌سازیِ یک الگو در C#، سه خط کد است نه کلاس‌کشی. مثال‌های اجرایی همه در `Ch12Patterns.cs`:

- **Builder**: ساخت گام‌به‌گام شیء پیچیده با fluent chain (`Where(...).OrderBy(...).Build()`). در C# مدرن object-initializer/init برای حالت ساده کافی است؛ Builder وقتی validation مرحله‌ای/ترتیب/مقادیر مشترک لازم است.
- **Factory Method / Static Factory**: جداکردن creation از consumption؛ `switch` expression نقش dispatcher عالی دارد. static factory (`Range.Create`)named constructor با validation می‌دهد.
- **Strategy**: الگوریتم قابل‌تعویض در runtime — از `IDiscountStrategy` تا یک `Func<T,T>`؛ interface برای استراتژی‌های stateful، delegate برای بی‌حالت.
- **Mediator**: هماهنگی اجزا از یک مرکز (کنترل برج/پروژهٔ ۳ ما: pipeline و router همین‌اند؛ MediatR در ASP.NET). اجزا فقط mediator را می‌شناسند → decoupling.

الگوهای دیگر که در پروژه‌های این بسته واقعاً می‌بینید: **Observer** (event ها، فصل ۱۱)، **Repository** (پروژهٔ ۱)، **Middleware/Pipeline** (پروژه‌های ۲ و ۳)، **Template Method** (ControllerBase فصل ۳ پروژه) و **DI** (پروژهٔ ۳).

## ۱۲.۴ C# در برابر Java/Go/Rust

| معیار | C# | Java | Go | Rust |
|---|---|---|---|---|
| runtime | CLR + JIT (AOT اختیاری) | JVM + JIT (AOT با GraalVM) | بدون runtime — native | بدون runtime — native |
| generic ها | reified — کد جدا هر instantiation | type erasure | بدون generic کامل → `any`/interface | monomorphization کامل |
| حافظه | GC generational، control دقیق (Span، pooling) | GC، tuning محدود | GC ساده و کم‌توقف | ownership/borrow — بدون GC |
| async | async/await (state machine) | virtual threads (21+) / CompletableFuture | goroutine + channel | async/await + Send/Sync |
| LINQ/functional | درون‌زبان، غنی | Stream API مشابه | ناقص (باید دستی) | iterator/adapter عالی |
| کارایی | نزدیک-native در server workloads | مشابه؛ startup کندتر | عالی، deployment ساده | عالی‌ترین + memory-safety compile-time |
| کجا بدرخشد | اپ‌های enterprise، وب (ASP.NET)، بازی (Unity)، دسکتاپ | enterprise عظیم، Android | سرویس‌های کوچک، CLI، DevOps | سیستم/امنیت/عملکرد حیاتی |

جملهٔ جمع‌بندی: C# بین «تولیدی‌بودنِ Java» و «کنترلِ Rust» ایستاده و پلتفرم/کتابخانه‌های بسیار کامل دارد — انتخاب کم‌ریسکِ تیم‌محور برای طیف وسیعی از workload ها.

---

## ادامهٔ مسیر

- **پروژهٔ ۱ — دفترچهٔ یادداشت CLI**: LINQ + System.Text.Json + async I/O + REPL — `02-projects/project1-basic-notesapp/`
- **پروژهٔ ۲ — SharpServe**: وب‌سرور از صفر با HttpListener — routing، template engine، middleware — `02-projects/project2-intermediate-sharpserve/`
- **پروژهٔ ۳ — MiniMVC**: فریم‌ورک MVC از صفر با reflection و DI — `02-projects/project3-advanced-minimvc/`

هر پروژه README فارسی مستقل با معماری، نحوهٔ build/run و تمرین دارد.
