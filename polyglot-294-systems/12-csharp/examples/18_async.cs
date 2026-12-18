// درس ۱۸: async / await و Task — برنامه‌نویسی غیرهمگام
// Task = «وعده‌ی نتیجه در آینده»؛ async/await کد غیرهمگام را مثل کد همگام خوانا می‌کند.
// اجرا: dotnet run -- 18

namespace Examples;

public static class Lesson18
{
    // شبیه‌سازی کار I/O (شبکه/دیسک) بدون thread واقعی
    static async Task<string> FetchUserAsync(int id)
    {
        await Task.Delay(100);                       // await: اینجا رها می‌کنیم و thread آزاد می‌شود
        return $"کاربر {id}";
    }

    static async Task<int> FetchScoreAsync(int id)
    {
        await Task.Delay(150);
        return id * 10;
    }

    // خروجیِ مقداری: Task<TResult>
    static async Task<string> CombineAsync()
    {
        var user = await FetchUserAsync(7);
        var score = await FetchScoreAsync(7);         // پشت‌سرهم: 100+150 میلی‌ثانیه
        return $"{user} با امتیاز {score}";
    }

    public static async Task Run()
    {
        Console.WriteLine("شروع (روی thread اصلی)");

        // ۱) await ساده
        string result = await CombineAsync();
        Console.WriteLine($"نتیجه: {result}");

        // ۲) اجرای همگمان (parallel): هر دو Task را شروع کن، بعد همه راawait کن
        var t1 = FetchUserAsync(1);
        var t2 = FetchScoreAsync(1);
        await Task.WhenAll(t1, t2);                   // کل زمان ≈ 150ms نه 250ms
        Console.WriteLine($"WhenAll: {t1.Result} / {t2.Result}");

        // ۳) Task.WhenAny: اولین تک‌شده
        var fast = Task.Delay(30).ContinueWith(_ => "سریع");
        var slow = Task.Delay(200).ContinueWith(_ => "کند");
        var firstDone = await await Task.WhenAny(fast, slow);
        Console.WriteLine($"WhenAny: «{firstDone}» اول تمام شد");

        // ۴) خطا در async: با try/catch معمولی گرفته می‌شود
        try
        {
            await Task.Run(() => throw new HttpRequestException("اتصال قطع شد"));
        }
        catch (HttpRequestException ex)
        {
            Console.WriteLine($"خطای async گرفته شد: {ex.Message}");
        }

        // ۵) عدم استفاده از await: fire-and-forget (تا پایان برنامه صبر می‌کنیم)
        var bg = Task.Run(async () =>
        {
            await Task.Delay(50);
            Console.WriteLine("کار پس‌زمینه تمام شد");
        });
        await bg;   // در کد واقعی بدون await رها می‌شود؛ اینجا برای خروجی تمیز منتظر می‌مانیم

        Console.WriteLine("پایان درس ۱۸");
        await Task.CompletedTask;   // الگوی متداول برای «هیچ‌کاری نکردن» در متد async
    }
}
