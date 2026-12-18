# 🟦 آموزش کامل C# — از صفر تا معماری سیستم‌ها

> این بسته، زبان C# را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در هر فصل، الگوهای فایل زمینه (Router، Middleware، Container، Event و...) را با مثال واقعی پیاده می‌کند و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Database-like, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید.**

C# زبانی **استاتیک‌تایپ، شیءگرا و چند‌الگویی** از خانواده .NET است که برای ساخت بک‌اند، دسکتاپ، بازی (Unity) و سرویس‌های ابری استفاده می‌شود. مثال‌های این بسته با **.NET 9 SDK** اجرا می‌شوند.

**روش اجرای مثال‌ها** — پوشه‌ی `examples/` یک پروژه‌ی console واحد است؛ هر درس یک کلاس جدا دارد و با شماره‌ی درس اجرا می‌شود:

```bash
cd examples
dotnet run -- 1          # فقط درس ۱
dotnet run -- 3          # فقط درس ۳
dotnet run -- all        # همه‌ی ۲۲ درس پشت‌سرهم
dotnet run               # فهرست درس‌ها
```

**پروژه پایانی:** `project/README.md` را بخوانید و داخل پوشه‌ی `project/` با `dotnet run` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: dotnet و اولین برنامه | `01` |
| ۲ | متغیرها، انواع داده و `var` | `02` |
| ۳ | رشته‌ها و string interpolation | `03` |
| ۴ | عملگرها | `04` |
| ۵ | شرط، حلقه و switch expression | `05` |
| ۶ | آرایه‌ها و `List<T>` | `06` |
| ۷ | `Dictionary` و `HashSet` | `07` |
| ۸ | متدها: overloading، `params`، `ref/out` | `08` |
| ۹ | کلاس‌ها و Property ها | `09` |
| ۱۰ | وراثت و `virtual` / `override` / `abstract` | `10` |
| ۱۱ | interface و polymorphism | `11` |
| ۱۲ | `record` و pattern matching (C# مدرن) | `12` |
| ۱۳ | generics و constraint ها | `13` |
| ۱۴ | delegate و `event` — الگوی Observer | `14` |
| ۱۵ | lambda و `Func` / `Action` | `15` |
| ۱۶ | LINQ — کوئری‌گیری روی هر کالکشن (درس مفصل) | `16` |
| ۱۷ | خطاها: `try/catch/finally` و exception سفارشی | `17` |
| ۱۸ | `async/await` و `Task` | `18` |
| ۱۹ | الگوهای زمینه ۱: Router و Middleware | `19` |
| ۲۰ | الگوهای زمینه ۲: Container و DI | `20` |
| ۲۱ | الگوهای زمینه ۳: Validation و Auth/Role/Policy | `21` |
| ۲۲ | الگوهای زمینه ۴: Repository و Event Bus + Queue | `22` |
| ۲۳ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

برای اجرای C# باید **.NET SDK** نصب باشد (`dotnet --version`). هر برنامه‌ی C# از یک نقطه‌ی ورود (`Main`) شروع می‌شود و کد در فایل‌های `.cs` قرار می‌گیرد.

```csharp
Console.WriteLine("سلام دنیا!");                     // چاپ یک رشته
Console.WriteLine($"نسخه runtime: {Environment.Version}");  // interpolation
Console.Error.WriteLine("پیام خطا به stderr");       // خروجی خطا
```

- در این بسته، همه‌ی درس‌ها داخل یک پروژه‌ی console جمع شده‌اند: `dotnet run -- <شماره درس>`.
- `Console.WriteLine` پرکاربردترین دستور چاپ است؛ `Write` بدون خط جدید چاپ می‌کند.
- `//` کامنت تک‌خطی و `/* ... */` کامنت چندخطی است.

📁 مثال: `examples/01_hello.cs`

## فصل ۲ — متغیرها، انواع داده و var

C# زبانی با **تایپ ایستا** است: نوع هر متغیر موقع کامپایل مشخص و بررسی می‌شود.

```csharp
string name = "علی";          // رشته
int age = 25;                 // عدد صحیح ۳۲بیتی
long views = 9_000_000_000L;  // ۶۴بیتی — _ فقط خوانایی می‌آورد
double price = 19.99;         // اعشار شناور
decimal balance = 1500.75m;   // برای پول — دقیق است
bool isActive = true;
string? nickname = null;      // nullable (پروژه با <Nullable>enable</Nullable> ساخته شده)
var city = "تهران";           // var: کامپایلر نوع را استنتاج می‌کند (هنوز ایستاست!)
const double TaxRate = 0.09;  // ثابت زمان کامپایل
```

نکته‌های مهم:
- `int` و `long` و `double` و `decimal` هرکدام دامنه‌ی عددی متفاوتی دارند؛ برای پول همیشه `decimal`.
- `var` فقط «استنتاج نوع» است، نه تایپ پویا؛ بعد از اعلان، نوع دیگر عوض نمی‌شود.
- با فعال‌بودن nullable، `string?` یعنی «ممکن است null باشد» و کامپایلر شما را مجبور به چک کردن می‌کند.
- `checked` سرریز عددی را به خطا تبدیل می‌کند.

📁 `examples/02_variables.cs`

## فصل ۳ — رشته‌ها

رشته در C# **تغییرناپذیر** است؛ هر متد (`Replace` و...) رشته‌ی جدید می‌سازد.

```csharp
string full = $"نام: {name} — سن: {age}";     // interpolation با $
Console.WriteLine($"{pi:F2}");                // فرمت: 3.14
string json = """ { "a": 1 } """;             // raw string literal
Console.WriteLine(full[..5]);                 // ایندکس/رِینج — ۵ کاراکتر اول
var sb = new StringBuilder();                  // برای الحاق زیاد (کارآمدتر)
```

- `{expression:format}` فرمت‌دهی داخل interpolation: `F2` اعشار، `N0` جداکننده‌ی هزارگان، `D5` صفرگذاری.
- `full[^6..]` یعنی «از ۶ کاراکتر آخر تا انتها».
- برای ساخت رشته در حلقه، از `StringBuilder` استفاده کنید نه `+`.

📁 `examples/03_strings.cs`

## فصل ۴ — عملگرها

```csharp
17 / 5   // = 3 (تقسیم صحیح!)      (double)17 / 5 → 3.4
17 % 5   // = 2 (باقیمانده)
c += 5; c++; c *= 2;               // ترکیبی
a && b   // و (short-circuit)     a || b  // یا     !a  // نقیض
x & y | z ^ w                      // بیتی
score >= 50 ? "قبول" : "مردود"      // ternary
title ?? "بدون عنوان";  title ??= "پیش‌فرض";   // null-coalescing
if (o is string s && s.Length > 3) { }         // pattern: چک نوع + استخراج
```

⚠️ تله‌ی معروف: تقسیم دو `int` در C# خارج‌قسمت صحیح می‌دهد؛ یکی را cast کنید.

📁 `examples/04_operators.cs`

## فصل ۵ — شرط، حلقه و switch expression

```csharp
for (int i = 1; i <= 3; i++) { }
while (n > 0) { n--; }
do { } while (m < 1);
foreach (var d in days) { }
if (hour < 12) { } else if (hour < 18) { } else { }

// switch expression (C# 8+) — مدرن:
string label = code switch
{
    200 => "موفق",
    301 or 302 => "ریدایرکت",
    >= 500 => "خطای سرور",
    _ => "نامشخص",
};
```

- `break` خروج از حلقه و `continue` پرش به تکرار بعدی.
- در switch expression می‌توان `when`، بازه‌ی `>=`، `or/and/not` و حتی الگوی نوع را ترکیب کرد.

📁 `examples/05_conditionals.cs`

## فصل ۶ — آرایه‌ها و List

```csharp
int[] numbers = { 10, 20, 30 };        // آرایه: طول ثابت
Array.Sort(numbers);                    // مرتب‌سازی درجا
var list = new List<string> { "سیب" };  // لیست پویا
list.Add("موز"); list.AddRange(...);  list.Remove("سیب");
list.Insert(0, "لیمو");                var slice = list.GetRange(1, 2);
var stack = new Stack<string>();        // LIFO
var queue = new Queue<string>();        // FIFO
```

- آرایه برای داده‌ی ثابت، `List<T>` برای داده‌ی دینامیک.
- `Stack<T>` (آخرین-اول) و `Queue<T>` (نخست-اول) پایه‌ی الگوهای Queue و Job در پروژه‌ی پایانی‌اند.

📁 `examples/06_arrays_list.cs`

## فصل ۷ — Dictionary و HashSet

```csharp
var ages = new Dictionary<string, int> { ["علی"] = 25 };
ages.TryGetValue("مهدی", out int v);   // الگوی امن — کلید نبود خطا نمی‌دهد
var tags = new HashSet<string>();       // عضو یکتا — Add دوباره false می‌دهد
tags.Intersect(other); tags.Union(other);   // عملیات مجموعه‌ای
var sorted = new SortedDictionary<int, string>();   // کلید مرتب
```

`Dictionary<K,V>` مهم‌ترین ساختار فایل زمینه است: Router و Container و Event Bus همگی بر همین بنا شده‌اند.

📁 `examples/07_dictionary_hashset.cs`

## فصل ۸ — متدها

```csharp
static int Add(int a, int b) => a + b;          // expression-bodied
static int Sum(params int[] values) { ... }      // تعداد آرگومان دلخواه
static string Greet(string name, string hi = "سلام") => $"{hi}، {name}!";
Greet("علی", shout: true);                       // آرگومان نامی
static void Double(ref int x) => x *= 2;        // مرجع
bool ok = int.TryParse("123", out int r);       // out: خروجی چندگانه
static bool IsEven(int n) => n % 2 == 0;
```

- **Overloading**: چند متد هم‌نام با پارامترهای متفاوت.
- `params` آرگومان‌ها را به آرایه جمع می‌کند.
- `ref/out` برای تغییر متغیر فراخوان یا بازگرداندن چند مقدار.

📁 `examples/08_methods.cs`

## فصل ۹ — کلاس‌ها و Property ها

```csharp
public class Person
{
    public string Name { get; private set; }      // auto-property
    public int Age { get; set; } = 0;             // با مقدار اولیه
    public string City { get; init; } = "نامشخص";  // فقط موقع ساخت
    public bool IsAdult => Age >= 18;             // computed
    public static int Population { get; private set; }
    private readonly string _id = Guid.NewGuid().ToString()[..8];
    public Person(string name, int age) { Name = name; Age = age; Population++; }
}
var p = new Person("علی", 25) { City = "تهران" };  // object initializer
```

- کلاس = نوع مرجع؛ `struct` = نوع مقداری (کپی می‌شود).
- `init` (C# 9) property را «فقط در زمان ساخت» قابل مقداردهی می‌کند — immutability اِعمال‌شده توسط کامپایلر.
- `readonly` فیلد را بعد از constructor قفل می‌کند؛ `static` به کلاس تعلق دارد.

📁 `examples/09_classes.cs`

## فصل ۱۰ — وراثت و virtual/override/abstract

```csharp
public class Animal { public virtual string Speak() => "..."; }
public class Dog : Animal
{
    public Dog(string name) : base(name) { }
    public override string Speak() => "هاپ هاپ!";
}
public abstract class Shape { public abstract double Area(); }
public sealed class Square : Rect { ... }   // sealed: وراثت ممنوع

List<Animal> zoo = new() { new Dog("رکس"), new Cat("پیشی") };
foreach (var a in zoo) a.Speak();   // polymorphism: هرکدام صدای خودش
if (s is Rect r) { /* cast امن */ }
```

- `virtual` اجازه‌ی override می‌دهد؛ `abstract` آن را **اجباری** می‌کند.
- `base(...)` constructor والد را صدا می‌زند.
- `sealed` زنجیره‌ی وراثت را می‌بندد.

📁 `examples/10_inheritance.cs`

## فصل ۱۱ — interface و polymorphism

```csharp
public interface IGreeter
{
    string Greet();
    string GreetLoud() => Greet().ToUpper();   // default implementation (C# 8+)
}
public class Robot : IGreeter, IWorker { ... }   // چند قرارداد همزمان
static void Welcome(IGreeter g) => Console.WriteLine(g.Greet());  // فقط با قرارداد کار می‌کند
```

- interface قرارداد رفتار است؛ به‌جای وراثتِ «هست-یک»، «می‌تواند-کند» را مدل می‌کند.
- در پروژه‌ی پایانی، Repository و سرویس‌ها همه با interface تعریف می‌شوند تا پیاده‌سازی قابل تعویض باشد.

📁 `examples/11_interfaces.cs`

## فصل ۱۲ — record و pattern matching

```csharp
public record Book(string Title, string Author, int Pages);
var b1 = new Book("کلیدر", "دولت‌آبادی", 1200);
var b2 = b1 with { Pages = 900 };            // کپیِ تغییر‌یافته
var (title, author, _) = b1;                 // deconstruction
string desc = t switch
{
    null => "null",
    int i when i > 100 => "بزرگ",
    Book { Pages: > 1000 } big => $"قطور: {big.Title}",
    _ => "نامشخص",
};
```

- `record` خودش constructor و equality (بر اساس مقدار) و ToString و `with` را می‌سازد — بهترین ابزار برای DTO و مدل‌ها.
- الگوهای `when`، property pattern (`{ Pages: > 1000 }`)، `and/or/not` و بازه‌ها ترکیب‌پذیرند.

📁 `examples/12_records_patterns.cs`

## فصل ۱۳ — generics

```csharp
public class Box<T> { public T? Content { get; set; } }
public static T Max<T>(T a, T b) where T : IComparable<T> => ...;
public static T Create<T>() where T : new() => new T();
public class SimpleStack<T> { public void Push(T item) ... }
interface IRepo<TEntity, in TKey> { TEntity? Find(TKey key); }
```

- generic = کدِ مستقل از نوع؛ `List<T>` خودش یک کلاس generic است.
- constraint ها (`where`) مشخص می‌کنند `T` چه توانایی‌هایی دارد: قابل مقایسه، دارای constructor، مرجع/مقداری، غیرnull.
- در پروژه‌ی پایانی، `Repository<T>` با همین الگو ساخته می‌شود.

📁 `examples/13_generics.cs`

## فصل ۱۴ — delegate و event (الگوی Observer)

```csharp
public delegate void Notify(string message);
Notify chain = m => Console.WriteLine(m);   // lambda به delegate منتسب می‌شود
chain += m => Console.WriteLine($"[ایمیل] {m}");   // multicast
chain("تست");   // هر دو مشترک اجرا می‌شوند

public class VideoEncoder
{
    public event Notify? OnEncoded;                    // فقط += و -= از بیرون
    public void Encode(string t)
    {
        // ... کار ...
        OnEncoded?.Invoke($"«{t}» تمام شد");            // raise — فقط داخل کلاس
    }
}
```

- `delegate` نوعِ «امضای متد» است؛ متدها مثل مقدار پاس داده می‌شوند.
- `event` یک delegate محدود است: مشترک‌ها فقط می‌توانند subscribe/unsubscribe کنند و فراخوانی فقط از داخل خود کلاس مجاز است — همان الگوی Observer/EventEmitter فایل زمینه.
- `?.Invoke` یعنی «اگر هیچ مشترکی نبود، خطا نده».

📁 `examples/14_delegates_events.cs`

## فصل ۱۵ — lambda و Func/Action

```csharp
Func<int, int> square = x => x * x;          // خروجی‌دار (آخرین پارامتر = نوع خروجی)
Action<string> print = m => Console.WriteLine(m);   // بی‌خروجی
Predicate<int> isEven = n => n % 2 == 0;     // bool
Func<int, string> f = n => { if (n < 0) return "منفی"; return "مثبت"; };  // چندخطی
int factor = 3;
Func<int, int> times = x => x * factor;      // closure: متغیر بیرونی capture می‌شود
int Fib(int n) => n <= 1 ? n : Fib(n-1) + Fib(n-2);   // local function
public static bool IsLong(this string s) => s.Length > 10;   // extension method
```

- `Func`/`Action` delegate های آماده‌اند و تقریباً هیچ‌وقت لازم نیست delegate سفارشی اعلان کنید.
- extension method امکان «افزودن متد به نوع موجود» را می‌دهد — کل LINQ با همین سازوکار کار می‌کند.

📁 `examples/15_lambda_func.cs`

## فصل ۱۶ — LINQ (درس مفصل)

LINQ روی هر `IEnumerable<T>` کوئری اجرا می‌کند — type-safe و با تأخیر (lazy: اجرای واقعی موقع مصرف).

```csharp
var result = products
    .Where(p => p.Stock > 0 && p.Category == "دیجیتال")   // فیلتر
    .OrderByDescending(p => p.Price)                        // مرتب
    .Select(p => p.Name);                                   // نگاشت

products.Sum(p => p.Price);  products.Average(p => p.Price);   // aggregation
products.Aggregate(0, (acc, p) => acc + p.Stock);              // کاهش سفارشی
foreach (var g in products.GroupBy(p => p.Category))           // GROUP BY
    Console.WriteLine($"{g.Key}: {g.Count()}");
products.FirstOrDefault(p => p.Stock == 0);   // null اگر پیدا نشد
products.ToDictionary(p => p.Name, p => p.Price);
products.Skip(2).Take(2);                     // صفحه‌بندی! (Pagination در پروژه)
// سینتکس دوم (query syntax) — معادل fluent:
var q = from p in products where p.Stock > 0 orderby p.Price select p.Name;
```

- همه‌ی کوئری‌های پروژه‌ی پایانی (داشبورد، جست‌وجو، صفحه‌بندی) با همین چند متد ساخته می‌شوند.
- نکته: `First` روی لیستِ خالی خطا می‌دهد ولی `FirstOrDefault` null برمی‌گرداند.

📁 `examples/16_linq.cs`

## فصل ۱۷ — خطاها و Exception

```csharp
try { Divide(10, 0); }
catch (DivideByZeroException ex) { Console.WriteLine(ex.Message); }   // از خاص به عام
finally { /* همیشه */ }

public class ValidationException : Exception { ... }   // exception سفارشی
catch (Exception ex) when (ex.Message.Length > 0) { }   // فیلتر when
using var ms = new MemoryStream();                       // Dispose خودکار
catch (Exception) { throw; }                            // re-throw با حفظ stack trace
```

- در C# خطاها «exception» هستند: از throw تا اولین catch مناسب بالا می‌پرند.
- برای خطاهای دامنه‌ی خودتان، همیشه exception سفارشی بسازید (در پروژه: `HttpException` با کد وضعیت).

📁 `examples/17_exceptions.cs`

## فصل ۱۸ — async/await و Task

```csharp
static async Task<string> FetchUserAsync(int id)
{
    await Task.Delay(100);            // رها کردن thread بدون بلاک‌کردن
    return $"کاربر {id}";
}
string r = await CombineAsync();                       // پشت‌سرهم
await Task.WhenAll(t1, t2);                            // همگمان — کل زمان = کندترین
var first = await await Task.WhenAny(fast, slow);      // اولین تک‌شده
try { await Task.Run(() => throw new HttpRequestException(...)); }  // خطا مثل sync
```

- `Task` = وعده‌ی نتیجه؛ `Task<T>` نتیجه‌دار و `Task` بی‌نتیجه.
- موقع `await`، thread آزاد می‌شود؛ بنابراین async در سرور یعنی مقیاس‌پذیری.
- اشتباه رایج: فراموش‌کردن `await` (fire-and-forget) و گم‌شدن خطاها.

📁 `examples/18_async.cs`

## فصل ۱۹ — الگوهای زمینه ۱: Router و Middleware

پیاده‌سازی **Routing#1** با `Dictionary` (کلید مرکب `"METHOD /path"`) و مسیرهای پارامتری، و **Middleware#5** با ترکیب Func ها به سبک Onion:

```csharp
var router = new Router();
router.Map("GET", "/health", _ => new HttpResponse(200, "OK"));
router.MapParam("/users/", (req, id) => new HttpResponse(200, $"کاربر {id}"));

// middleware: (request, next) => response
Func<HttpRequest, HttpResponse> app = req => router.Dispatch(req).response;
app = Compose(Auth, app);   // auth داخل router را می‌پیچد
app = Compose(Log, app);    // log بیرونی‌ترین لایه
```

📁 `examples/19_router_middleware.cs`

## فصل ۲۰ — الگوهای زمینه ۲: Container و DI

**Container#7 + DI#8** با `Dictionary<Type, Func<object>>` — دقیقاً همان ایده‌ی `IServiceProvider`:

```csharp
var c = new ServiceContainer();
c.Bind<IEmail>(_ => new ConsoleEmail());                     // transient
c.Singleton<ILogSink>(_ => new ConsoleSink());               // singleton
c.Bind<ILogger>(ctx => new FileLogger(ctx.Get<ILogSink>())); // وابستگی تو در تو
var users = c.Get<UserService>();   // container خودش وابستگی‌ها را تزریق می‌کند
```

📁 `examples/20_container_di.cs`

## فصل ۲۱ — الگوهای زمینه ۳: Validation و Auth/Role/Policy

**Validation#134** با قواعد ترکیب‌پذیر، **Role#35** با enum، **Permission#36** با جدول «اکشن → حداقل نقش» و **Policy#37** با قواعد نویسنده‌محور:

```csharp
var (ok, errors) = Validator.Check(("email", email.Contains('@'), "ایمیل نامعتبر"), ...);
public enum Role { Guest = 0, Reader = 1, Editor = 2, Admin = 3 }
Permissions.Can(Role.Editor, "article.create");   // مقایسه‌ی سطحی enum
Policies.CanEdit(user, article)                   // admin یا نویسنده‌ی خودش
```

📁 `examples/21_validation_auth.cs`

## فصل ۲۲ — الگوهای زمینه ۴: Repository و Event Bus + Queue

**Repository#128** به‌صورت generic با soft-delete (#147)، **Event#11-13** با Dictionary از لیست مشترک‌ها، و **Queue#169/Job#170**:

```csharp
public interface IRepository<T, in TKey> where T : class { T? Find(TKey key); ... }
bus.On("post.created", p => jobs.Enqueue(("newsletter", p)));
bus.Emit("post.created", post);              // همه‌ی Observer ها اجرا می‌شوند
while (jobs.Count > 0) { var job = jobs.Dequeue(); /* worker */ }
```

📁 `examples/22_repository_eventbus.cs`

## فصل ۲۳ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

همه‌ی این درس‌ها کنار هم = یک CMS کوچک با روتهای واقعی:

```
POST /register · POST /login · GET/POST /articles · PUT/DELETE /articles/{id}
POST /articles/{id}/comments · PATCH /comments/{id}/moderate (فقط admin)
POST /articles/{id}/like · GET /admin/dashboard (فقط admin)
خطاها: 404 مسیر ناشناخته · 422 اعتبارسنجی · 401 بدون لاگین · 403 نقش ناکافی
```

با Container دستی، Middleware Pipeline، Event Bus، Queue/Job با Retry، RateLimiter و Logger/Audit. اجرا و معماری کامل: `project/README.md`.

---

## تمرین‌ها

1. **درس ۲**: یک `decimal` برای حقوق و یک `double` برای وزن بسازید؛ اختلاف دقت آن‌ها را در چاپ نشان دهید.
2. **درس ۷**: با `Dictionary<string, List<string>>` یک «ایندکس برچسب به مقاله» بسازید.
3. **درس ۹**: کلاس `BankAccount` بسازید که `Balance` را private نگه دارد و فقط با متدهای `Deposit/Withdraw` (با exception برای موجودی ناکافی) تغییر کند.
4. **درس ۱۲**: یک `record Order` بسازید و با pattern matching وضعیت آن را (`{ Status: Shipped, Total: > 1_000_000 }`) دسته‌بندی کنید.
5. **درس ۱۴**: به `VideoEncoder` یک event `OnProgress` با `EventHandler<T>` اضافه کنید و درصد پیشرفت شبیه‌سازی‌شده گزارش کنید.
6. **درس ۱۶**: با LINQ روی داده‌ی درس ۱۶: «هر دسته چه کالاهایی دارد و ارزش کل انبارش چقدر است؟» (GroupBy + Sum).
7. **درس ۱۷**: exception سفارشی `InsufficientFundsException` بسازید و در متد برداشت حسابِ تمرین ۳ پرتاب کنید.
8. **درس ۱۹**: به Router درس ۱۹ متد `DELETE` و یک middleware «RateLimiter» اضافه کنید که بعد از ۳ درخواستِ یک مسیر در یک ثانیه، 429 برگرداند.
9. **درس ۲۰**: به Container یک متد `GetRequiredService` اضافه کنید که اگر binding نبود exception واضح بدهد.
10. **پروژه**: مسیر `GET /articles?author=علی` با فیلتر نویسنده به minifw اضافه کنید (pagination هم رعایت شود).

---

> ⚠️ این بسته آموزشی است و مثال‌ها ساده‌سازی‌شده‌اند: Repository درون‌حافظه‌ای است (بدون دیتابیس واقعی)، توکن‌ها شبیه‌سازی‌شده‌اند و برای «تولید» باید از ASP.NET Core و EF Core استفاده کنید.
