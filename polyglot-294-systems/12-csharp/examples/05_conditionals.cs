// درس ۵: شرط‌ها، حلقه‌ها و switch expression
// اجرا: dotnet run -- 5

namespace Examples;

public static class Lesson05
{
    public static void Run()
    {
        // if / else if / else
        int hour = 14;
        if (hour < 12) Console.WriteLine("صبح بخیر");
        else if (hour < 18) Console.WriteLine("بعدازظهر بخیر");
        else Console.WriteLine("شب بخیر");

        // حلقه‌ی for کلاسیک
        for (int i = 1; i <= 3; i++)
            Console.WriteLine($"for: تکرار {i}");

        // while و do-while
        int n = 3;
        while (n > 0) { Console.WriteLine($"while: n={n}"); n--; }
        int m = 0;
        do { Console.WriteLine($"do-while: m={m}"); m++; } while (m < 1);

        // foreach روی آرایه
        foreach (var d in new[] { "شنبه", "یکشنبه", "دوشنبه" })
            Console.WriteLine($"foreach: {d}");

        // break و continue
        for (int i = 1; ; i++)
        {
            if (i % 2 == 0) continue;   // زوج‌ها را رد کن
            if (i > 7) break;           // از حلقه بیرون بیا
            Console.WriteLine($"فرد: {i}");
        }

        // switch statement کلاسیک
        int code = 404;
        switch (code)
        {
            case 200: Console.WriteLine("OK"); break;
            case 404: Console.WriteLine("یافت نشد"); break;
            default:  Console.WriteLine("کد دیگر"); break;
        }

        // switch expression (C# 8+) — مدرن و expression-محور
        string label = code switch
        {
            200 => "موفق",
            301 or 302 => "ریدایرکت",
            404 => "نبود",
            >= 500 => "خطای سرور",
            _ => "نامشخص",
        };
        Console.WriteLine($"switch expression: {label}");

        // when برای شرط اضافه
        int value = 15;
        string kind = value switch
        {
            var v when v < 10 => "کوچک",
            var v when v < 20 => "متوسط",
            _ => "بزرگ",
        };
        Console.WriteLine($"kind = {kind}");
    }
}
