// Program.cs — نقطهٔ ورود پروژهٔ مثال‌ها (dispatcher)
// ------------------------------------------------------------------
// نحوهٔ اجرا (لینوکس):
//   cd 01-tutorial/examples
//   dotnet run                  → فهرست همهٔ مثال‌ها
//   dotnet run -- Ch01          → اجرای مثال فصل ۱
//   dotnet run -- Ch07Linq      → اجرای مثال LINQ فصل ۷
//
// نکته: قابلیت file-based app ‏(dotnet run file.cs) از SDK نسخهٔ ۱۰ به بعد
// اضافه شده و در .NET 8 موجود نیست؛ به همین دلیل همهٔ مثال‌ها داخل یک پروژهٔ
// console با یک dispatcher ساده جمع شده‌اند تا build سریع و بدون وابستگی باشد.

using Examples;

var map = new (string Key, string Title, Func<Task> Run)[]
{
    ("Ch01",       "فصل ۱  — Hello World و top-level statements",      T(Ch01Hello.Run)),
    ("Ch01Types",  "فصل ۱  — معرفی سریع نوع‌ها و اصطلاحات",           T(Ch01Types.Run)),
    ("Ch02",       "فصل ۲  — انواع، record و nullable",               T(Ch02Types.Run)),
    ("Ch02Pattern","فصل ۲  — pattern matching و switch expression",   T(Ch02Pattern.Run)),
    ("Ch03Flow",   "فصل ۳  — کنترل جریان",                            T(Ch03Flow.Run)),
    ("Ch03Methods","فصل ۳  — متدها: overload، local function",        T(Ch03Methods.Run)),
    ("Ch03Yield",  "فصل ۳  — yield return و lazy enumeration",        T(Ch03Yield.Run)),
    ("Ch04",       "فصل ۴  — رشته‌ها: interpolation، StringBuilder",  T(Ch04Strings.Run)),
    ("Ch04Span",   "فصل ۴  — Span<T> مفهومی",                         T(Ch04Span.Run)),
    ("Ch05Oop",    "فصل ۵  — کلاس، property، وراثت",                  T(Ch05Oop.Run)),
    ("Ch05Adv",    "فصل ۵  — record/class/struct، operator overload", T(Ch05Advanced.Run)),
    ("Ch06Memory", "فصل ۶  — stack/heap و نسل‌های GC",                T(Ch06Memory.Run)),
    ("Ch06Dispose","فصل ۶  — Dispose، using و finalizer",             T(Ch06Dispose.Run)),
    ("Ch07Coll",   "فصل ۷  — کالکشن‌ها و پیچیدگی عملیات",            T(Ch07Collections.Run)),
    ("Ch07Linq",   "فصل ۷  — LINQ و اجرای deferred",                  T(Ch07Linq.Run)),
    ("Ch08",       "فصل ۸  — generics، constraints، in/out",          T(Ch08Generics.Run)),
    ("Ch09",       "فصل ۹  — exception ها و الگوی try-parse",         T(Ch09Exceptions.Run)),
    ("Ch10Async",  "فصل ۱۰ — async/await و cancellation",             Ch10Async.Run),   // خودش Task برمی‌گرداند
    ("Ch10Traps",  "فصل ۱۰ — دام‌های async و ValueTask",              Ch10Pitfalls.Run),
    ("Ch11",       "فصل ۱۱ — delegate، event و observer",             T(Ch11Delegates.Run)),
    ("Ch12",       "فصل ۱۲ — الگوهای طراحی Builder/Factory/Strategy",T(Ch12Patterns.Run)),
};

if (args.Length == 0)
{
    Console.WriteLine("مثال‌های آموزشی C# — یکی از کلیدهای زیر را انتخاب کنید:\n");
    foreach (var (key, title, _) in map)
        Console.WriteLine($"  dotnet run -- {key,-12} → {title}");
    Console.WriteLine("\nمثال: dotnet run -- Ch07Linq");
    return 0;
}

var selected = map.FirstOrDefault(m => m.Key.Equals(args[0], StringComparison.OrdinalIgnoreCase));
if (selected.Run is null)
{
    Console.WriteLine($"مثالی با کلید «{args[0]}» پیدا نشد. بدون آرگومان اجرا کنید تا فهرست ببینید.");
    return 1;
}

Console.WriteLine($"=== {selected.Title} ===\n");
await selected.Run();
Console.WriteLine("\n[پایان مثال]");
return 0;

// adapter: متدهای sync را به Func<Task> تبدیل می‌کند تا dispatcher یکدست باشد
static Func<Task> T(Action action) => () => { action(); return Task.CompletedTask; };
