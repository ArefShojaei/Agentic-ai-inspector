// درس ۳: رشته‌ها و string interpolation
// رشته در C# تغییرناپذیر (immutable) است؛ هر عملیات یک رشته‌ی جدید می‌سازد.
// اجرا: dotnet run -- 3

namespace Examples;

public static class Lesson03
{
    public static void Run()
    {
        string first = "Sara";
        string last = "Ahmadi";

        // الحاق کلاسیک
        string full = first + " " + last;

        // interpolation با $ — راه مدرن
        Console.WriteLine($"نام کامل: {full}");

        // فرمت‌دهی داخل interpolation: {expression:format}
        double pi = Math.PI;
        Console.WriteLine($"پی با دو رقم: {pi:F2}");           // 3.14
        Console.WriteLine($"پهنای ستونی: {full,20}|");        // چینش راست، ۲۰ کاراکتر
        int n = 42;
        Console.WriteLine($"د167؟ نه: {n} و {n,5} و {n:D5}");   // D5 → 00042

        // raw string literal با """ (سه کوتیشن) — نیازی به escape نیست
        string json = """
            { "name": "علی", "age": 25 }
            """;
        Console.WriteLine(json);

        // متدهای پرکاربرد رشته
        Console.WriteLine($"طول: {full.Length}, بزرگ: {full.ToUpper()}");
        Console.WriteLine($"شامل 'ah'؟ {full.ToLower().Contains("ah")}");
        Console.WriteLine($"تریم: {"  سلام  ".Trim()}|");
        Console.WriteLine($"جایگزینی: {"a-b-c".Replace('-', '_')}");
        Console.WriteLine($"برش: {full[..5]} ... {full[^6..]}");   // range/index
        Console.WriteLine($"تفکیک: {string.Join(" | ", "a,b,c".Split(','))}");

        // StringBuilder برای الحاق‌های زیاد (کارآمدتر از +)
        var sb = new System.Text.StringBuilder();
        for (int i = 1; i <= 5; i++) sb.Append($"ردیف {i}; ");
        Console.WriteLine(sb.ToString());
    }
}
