// Ch02Pattern.cs — فصل ۲: pattern matching و switch expression
// pattern matching یعنی «تست شکل داده + استخراج اجزا در یک عبارت» — قلب کدنویسی مدرن C#.

using System;

namespace Examples;

public static class Ch02Pattern
{
    // سلسله‌مراتب شکل‌های هندسی برای الگوهای type و property
    public abstract record Shape { }
    public sealed record Circle(double Radius) : Shape;
    public sealed record Rectangle(double Width, double Height) : Shape;
    public sealed record Square(double Side) : Shape;

    public static void Run()
    {
        // ══ ۱) switch expression (C# 8) — عبارت، نه statement ══
        Shape shape = new Circle(4.2);   // نوع استاتیک = پایه تا همهٔ pattern ها معنا داشته باشند
        var area = shape switch
        {
            Circle c        => Math.PI * c.Radius * c.Radius,   // type pattern + binding
            Square s        => s.Side * s.Side,
            Rectangle r     => r.Width * r.Height,
            null            => 0,                                // null pattern
            _               => throw new ArgumentOutOfRangeException(nameof(shape)),
        };
        Console.WriteLine($"مساحت {shape}: {area:F2}");

        // ══ ۲) relational pattern و «and/or» ══
        int[] scores = [95, 73, 42, 0, -5];
        foreach (var s in scores)
        {
            var grade = s switch
            {
                < 0             => "نامعتبر",
                >= 0 and < 50   => "مردود",       // الگوی ترکیبی and
                >= 50 and < 70  => "قابل قبول",
                >= 70 and < 90  => "خوب",
                >= 90           => "عالی",
            };
            Console.WriteLine($"  نمره {s,3} → {grade}");
        }

        // ══ ۳) property pattern — تست مقادیر پراپرتی‌ها ══
        var p = new { Name = "نازلی", Age = 17, City = "شیراز" };
        var category = p switch
        {
            { Age: < 18 }              => "نوجوان",
            { Age: >= 18, City: "تهران" } => "بزرگسال پایتخت‌نشین",
            { Age: >= 18 }             => "بزرگسال",
        };
        Console.WriteLine($"\n{p.Name}: {category}");

        // ══ ۴) positional pattern — براساس deconstruct ══
        // record ها به صورت خودکار Deconstruct دارند → می‌شود مثل تاپل تطبیق داد
        var point = new Rectangle(3, 5);
        var kind = point switch
        {
            Rectangle(0, 0)   => "نقطهٔ مبدأ",
            Rectangle(0, _)   => "روی محور Y",
            Rectangle(_, 0)   => "روی محور X",
            Rectangle(var w, var h) when w == h => "مربع",   // + شرط when
            Rectangle(var w, var h) => $"مستطیل {w}×{h}",
        };
        Console.WriteLine(kind);

        // ══ ۵) list pattern (C# 11) ══
        int[] nums = [1, 2, 3, 4, 5];
        var listInfo = nums switch
        {
            []                        => "خالی",
            [var single]              => $"تک‌عضوی: {single}",
            [var first, .., var last] => $"اول={first}، آخر={last}، طول={nums.Length}",  // slice pattern
            _                         => "?",
        };
        Console.WriteLine($"\nlist pattern: {listInfo}");

        // ══ ۶) is-pattern به عنوان statement ══
        object value = "hello";
        if (value is string { Length: > 3 } str)     // type + property + binding در is
            Console.WriteLine($"is-pattern: رشتهٔ بلند «{str}» با طول {str.Length}");
    }
}
