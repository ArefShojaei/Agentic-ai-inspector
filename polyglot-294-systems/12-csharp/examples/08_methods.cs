// درس ۸: متدها — overloading، params و آرگومان‌های اختیاری
// اجرا: dotnet run -- 8

namespace Examples;

public static class Lesson08
{
    // متد ساده با نوع خروجی
    static int Add(int a, int b) => a + b;

    // overloading — چند متد هم‌نام با امضاهای متفاوت
    static double Add(double a, double b) => a + b;
    static string Add(string a, string b) => a + b;

    // params: تعداد آرگومان دلخواه (به‌صورت آرایه می‌رسد)
    static int Sum(params int[] values)
    {
        int total = 0;
        foreach (var v in values) total += v;
        return total;
    }

    // آرگومان اختیاری (مقدار پیش‌فرض) + آرگومان نامی
    static string Greet(string name, string greeting = "سلام", bool shout = false)
    {
        string msg = $"{greeting}، {name}!";
        return shout ? msg.ToUpper() : msg;
    }

    // ref / out: پاس‌دادن با مرجع
    static void Double(ref int x) => x *= 2;
    static bool TryParseInt(string s, out int result)
    {
        return int.TryParse(s, out result);
    }

    // expression-bodied method — یک خطی
    static bool IsEven(int n) => n % 2 == 0;

    public static void Run()
    {
        Console.WriteLine(Add(2, 3));         // int
        Console.WriteLine(Add(2.5, 3.5));    // double
        Console.WriteLine(Add("تو", "نو"));   // string

        Console.WriteLine($"Sum(1..5) = {Sum(1, 2, 3, 4, 5)}");
        Console.WriteLine($"Sum() = {Sum()}");
        Console.WriteLine(Greet("علی"));
        Console.WriteLine(Greet("علی", greeting: "درود", shout: true));  // آرگومان نامی

        int num = 5;
        Double(ref num);
        Console.WriteLine($"بعد از ref: {num}");

        if (TryParseInt("123", out int parsed))
            Console.WriteLine($"parse موفق: {parsed}");

        Console.WriteLine($"۴۲ زوج است؟ {IsEven(42)}");
    }
}
