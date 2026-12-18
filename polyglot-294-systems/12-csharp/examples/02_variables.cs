// درس ۲: متغیرها، انواع داده و var
// C# زبانی با «تایپ ایستا» است: نوع هر متغیر موقع کامپایل مشخص است.
// اجرا: dotnet run -- 2

namespace Examples;

public static class Lesson02
{
    public static void Run()
    {
        // اعلان صریح نوع
        string name = "علی";            // رشته
        int age = 25;                    // عدد صحیح ۳۲ بیتی
        long views = 9_000_000_000L;     // عدد صحیح ۶۴ بیتی — _ برای خوانایی
        double price = 19.99;            // اعشار شناور
        decimal balance = 1_500.75m;     // برای پول: decimal دقیق‌تر است
        bool isActive = true;            // بولین
        char grade = 'A';                // کاراکتر یگانه با کوتیشن تکی
        string? nickname = null;         // nullable — ممکن است null باشد (چون Nullable فعال است)

        // var: استنتاج نوع توسط کامپایلر (نوع هنوز ایستاست، فقط خودکار)
        var city = "تهران";              // کامپایلر می‌فهمد string است
        var count = 42;                  // int

        const double TaxRate = 0.09;     // const = ثابت زمان کامپایل

        Console.WriteLine($"نام: {name}, سن: {age}, شهر: {city}, شمارنده: {count}, مالیات: {TaxRate:P0}");
        Console.WriteLine($"بازدید: {views:N0}, موجودی: {balance:C2} به‌غیر از واحد");
        Console.WriteLine($"قیمت: {price}, فعال: {isActive}, نمره: {grade}");
        Console.WriteLine($"نام مستعار: {nickname ?? "(null)"}");   // ?? مقدار جایگزین null
        Console.WriteLine($"نوعِ city از دید کامپایلر: {city.GetType().Name}");  // String
        Console.WriteLine($"int محدوده: {int.MinValue} تا {int.MaxValue}");

        // checked: سرریز عددی به‌جای بی‌صفر بودن، خطا می‌دهد
        checked { int big = int.MaxValue - 1; Console.WriteLine($"نزدیک سقف int: {big}"); }
    }
}
