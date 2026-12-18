// درس ۴: عملگرها
// اجرا: dotnet run -- 4

namespace Examples;

public static class Lesson04
{
    public static void Run()
    {
        // حسابی
        int a = 17, b = 5;
        Console.WriteLine($"{a} + {b} = {a + b}");
        Console.WriteLine($"{a} / {b} = {a / b}   ← تقسیم صحیح (خارج‌قسمت)");
        Console.WriteLine($"{a} % {b} = {a % b}   ← باقیمانده");
        Console.WriteLine($"(double){a} / {b} = {(double)a / b}   ← تقسیم اعشاری");

        // ترکیبی و افزایشی
        int c = 10;
        c += 5; c -= 3; c *= 2; c++; c--;
        Console.WriteLine($"c بعد از همه‌ی عملیات‌ها: {c}");

        // مقایسه‌ای
        Console.WriteLine($"10 == 10 → {10 == 10}, 3 != 4 → {3 != 4}, 2 < 1 → {2 < 1}");

        // منطقی: && (و) || (یا) ! (نقیض) — short-circuit
        int age = 20;
        bool canEnter = age >= 18 && age <= 65;
        bool isWeekend = true;
        bool offDay = isWeekend || age < 10;
        Console.WriteLine($"canEnter={canEnter}, offDay={offDay}");

        // بیتی
        int x = 0b1100, y = 0b1010;
        Console.WriteLine($"AND: {x & y} = 0b{Convert.ToString(x & y, 2)}");
        Console.WriteLine($"OR : {x | y} = 0b{Convert.ToString(x | y, 2)}");
        Console.WriteLine($"XOR: {x ^ y} = 0b{Convert.ToString(x ^ y, 2)}");
        Console.WriteLine($"شیفت چپ 1<<3 = {1 << 3}");

        // ternary و null-coalescing
        int score = 75;
        string result = score >= 50 ? "قبول" : "مردود";
        Console.WriteLine(result);
        string? title = null;
        Console.WriteLine($"عنوان: {title ?? "بدون عنوان"}");         // ?? جایگزین
        title ??= "پیش‌فرض";                                          // ??= انتساب در صورت null
        Console.WriteLine($"بعد از ??=: {title}");

        // is برای الگو: چک نوع + استخراج
        object o = "hello";
        if (o is string s && s.Length > 3)
            Console.WriteLine($"یک رشته‌ی {s.Length} حرفی بود: {s}");
    }
}
