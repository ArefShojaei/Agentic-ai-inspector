// درس ۱۴: delegate و event — دقیقاً الگوی Observer فایل زمینه
// delegate = «اشاره‌گر به متد» با type-safety؛ event = delegate محدودشده که فقط صاحبش می‌تواند آن را raise کند.
// اجرا: dotnet run -- 14

namespace Examples;

// اعلان نوع delegate (امضای متدهای قابل انتساب)
public delegate int MathOp(int a, int b);
public delegate void Notify(string message);

// یک کلاس «ناشر» (publisher) — مثل EventEmitter در JS
public class VideoEncoder
{
    // event: مشترک‌ها (subscribers) می‌توانند فقط += و -= کنند؛
    // فراخوانی (raise) فقط داخل خود این کلاس مجاز است.
    public event Notify? OnEncoded;

    // EventHandler<T> قالب استاندارد .NET برای event
    public event EventHandler<VideoEncodedEventArgs>? Progress;

    public void Encode(string title)
    {
        Console.WriteLine($"encoder: در حال انکود «{title}» ...");
        Thread.Sleep(50);                                  // شبیه‌سازی کار
        OnEncoded?.Invoke($"انکود «{title}» تمام شد");     // raise (اگر مشتری باشد)
        Progress?.Invoke(this, new VideoEncodedEventArgs(title, 100));
    }
}

public class VideoEncodedEventArgs(string title, int percent) : EventArgs
{
    public string Title { get; } = title;
    public int Percent { get; } = percent;
}

public static class Lesson14
{
    static int Add(int a, int b) => a + b;
    static int Mul(int a, int b) => a * b;

    public static void Run()
    {
        // delegate ساده: متد را مثل مقدار پاس بده
        MathOp op = Add;
        Console.WriteLine($"op(3,4) = {op(3, 4)}");
        op = Mul;
        Console.WriteLine($"op(3,4) = {op(3, 4)}");

        // multicast: زنجیره‌ای از متدها — همه به‌ترتیب اجرا می‌شوند
        Notify chain = m => Console.WriteLine($"  [لاگر] {m}");
        chain += m => Console.WriteLine($"  [ایمیل] ارسال: {m}");
        chain("سیگنال تست");
        Console.WriteLine($"تعداد مشترک‌های chain: {chain.GetInvocationList().Length}");
        // خروجیِ آخرین متدِ زنجیره برگردانده می‌شود؛ بقیه فقط اجرا می‌شوند.

        // ── الگوی Observer با event ──
        var encoder = new VideoEncoder();

        // مشترک ۱: سرویس پیامک
        encoder.OnEncoded += msg => Console.WriteLine($"  [پیامک] {msg}");

        // مشترک ۲: سرویس گزارش
        encoder.OnEncoded += msg => Console.WriteLine($"  [گزارش] ثبت رویداد: {msg}");
        encoder.Progress += (_, e) => Console.WriteLine($"  [پیشرفت] {e.Title}: {e.Percent}%");

        encoder.Encode("درس C#");

        // لغو اشتراک
        encoder.Encode("ویدیوی دوم بدون بعضی مشترک‌ها"); // مشترک‌ها هنوز وصل‌اند
    }
}
