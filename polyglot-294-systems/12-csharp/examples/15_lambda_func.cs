// درس ۱۵: lambda و Func / Action
// اجرا: dotnet run -- 15

namespace Examples;

public static class Lesson15
{
    // متدهای extension — رایج‌ترین محل مصرف lambda
    public static bool IsLong(this string s) => s.Length > 10;

    public static void Run()
    {
        //Func<T, TResult>: delegate با نوع خروجی (آخرین پارامتر نوع خروجی است)
        Func<int, int> square = x => x * x;
        Func<int, int, int> add = (a, b) => a + b;
        Func<string> now = () => DateTime.Now.ToString("HH:mm:ss");
        Console.WriteLine($"square(5)={square(5)}, add(2,3)={add(2,3)}, الان: {now()}");

        // Action<T>: بدون خروجی (void)
        Action<string> print = msg => Console.WriteLine($"→ {msg}");
        print("hello از یک Action");

        // Predicate<T>: خروجی bool
        Predicate<int> isEven = n => n % 2 == 0;
        Console.WriteLine($"۴ زوج؟ {isEven(4)}");

        // lambda با بدنه‌ی چندخطی
        Func<int, string> classify = n =>
        {
            if (n < 0) return "منفی";
            return n == 0 ? "صفر" : "مثبت";
        };
        Console.WriteLine(classify(-5));

        // closure: lambda متغیر بیرونی را «می‌بندد» (capture)
        int factor = 3;
        Func<int, int> times = x => x * factor;
        factor = 10;                       // بعد از ساخت lambda هم دیده می‌شود
        Console.WriteLine($"closure: times(5) = {times(5)}");   // 50

        // متد محلی (local function) — جایگزین خواناتر lambda بازگشتی
        int Fib(int n) => n <= 1 ? n : Fib(n - 1) + Fib(n - 2);
        Console.WriteLine($"فیبوناچی(10) = {Fib(10)}");

        // متد extension (بالا اعلان شده)
        Console.WriteLine($"«سلام دنیای بزرگ».IsLong() → {"سلام دنیای بزرگ".IsLong()}");

        // discard در lambda
        Func<int, int, int> firstOnly = (a, _) => a;
        Console.WriteLine($"firstOnly(7, 99) = {firstOnly(7, 99)}");
    }
}
