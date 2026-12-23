// Ch09Exceptions.cs — فصل ۹: exception ها — filter، custom، StackTrace، الگوی try-parse

using System;
using System.Diagnostics;

namespace Examples;

public static class Ch09Exceptions
{
    public static void Run()
    {
        // ══ ۱) try/catch/finally پایه ══
        try
        {
            int zero = 0;
            int boom = 10 / zero;                    // DivideByZeroException
        }
        catch (DivideByZeroException ex)             // فقط نوعِ دقیق
        {
            Console.WriteLine($"گرفته شد: {ex.GetType().Name} — {ex.Message}");
        }
        finally
        {
            Console.WriteLine("finally: همیشه اجرا می‌شود (پاک‌سازی/لاگ)");
        }

        // ══ ۲) exception filter با when — تصمیم بر اساس state ══
        try
        {
            Withdraw(amount: 5_000_000, balance: 1_000);
        }
        catch (InsufficientFundsException ex) when (ex.Shortfall > 1_000_000)
        {
            Console.WriteLine($"\nwhen-filter بزرگ: کمبود {ex.Shortfall:N0} ریال — هشدار ویژه");
        }
        catch (InsufficientFundsException ex)        // fallback بدون فیلتر
        {
            Console.WriteLine($"\nکمبود {ex.Shortfall:N0} ریال");
        }

        // ══ ۳) try-parse pattern — exception نریز، جواب برگردان ══
        // برای خطاهای «منتظَر» (ورودی کاربر) exception گران است؛ TryParse + bool
        string[] inputs = ["42", "abc", "", "  7 "];
        foreach (var input in inputs)
        {
            if (int.TryParse(input, out int number))
                Console.WriteLine($"  «{input}» → {number} ✓");
            else
                Console.WriteLine($"  «{input}» → معتبر نیست ✗");
        }

        // ══ ۴) custom exception استاندارد ══
        try
        {
            throw new InsufficientFundsException(requested: 900, available: 100);
        }
        catch (InsufficientFundsException ex)
        {
            Console.WriteLine($"\ncustom exception: {ex.Message}");
            Console.WriteLine($"  StackTrace: {(ex.StackTrace?.Split('\n')[0]) ?? "—"}");
        }

        // ══ ۵) exception dispatch و inner exception ══
        try
        {
            ProcessBatch();
        }
        catch (BatchException bex)
        {
            Console.WriteLine($"\nزنجیرهٔ خطا: {bex.Message}");
            Console.WriteLine($"  ← علت: {bex.InnerException?.Message}");
        }

        // ══ ۶) ExceptionDispatchInfo — پرتاب دوباره بدون از دست دادن StackTrace ══
        Exception? captured = null;
        try { throw new InvalidOperationException("خطای اصلی"); }
        catch (Exception ex) { captured = ex; }

        try
        {
            if (captured is not null)
                System.Runtime.ExceptionServices.ExceptionDispatchInfo.Capture(captured).Throw();
        }
        catch (Exception ex)
        {
            var frames = new StackTrace(ex, fNeedFileInfo: false).FrameCount;
            Console.WriteLine($"\nre-throw با EDI: StackTrace حفظ شد ({frames} فریم قابل مشاهده)");
        }

        // ══ ۷) exception در برابر Result<T> — مقایسهٔ کوتاه ══
        Console.WriteLine("""

        ── Exception در برابر Result ──
        Exception: برای شرایط «استثنایی/بخسیدنی»؛ flow از طریق throw؛ هزینهٔ unwind
        Result:    برای خطاهای «منتظر/عادی» (validation، business rule)؛ flow صریح
        توصیه: استثناها را exceptional نگه دارید؛ برای خطای موردِ انتظار از
        الگوی TryXXX یا Result استفاده کنید (شبیه Result در Rust/Go).
        """);
    }

    static void Withdraw(int amount, int balance)
    {
        if (amount > balance)
            throw new InsufficientFundsException(amount, balance);
    }

    static void ProcessBatch()
    {
        try
        {
            throw new FormatException("فایل config قالب نادرست دارد");
        }
        catch (FormatException inner)
        {
            throw new BatchException("پردازش دسته شکست خورد", inner);   // wrap کردن خطا
        }
    }
}

// ══ custom exception استاندارد (best practice) ══
[Serializable]
public class InsufficientFundsException : Exception
{
    public int Requested { get; }
    public int Available { get; }
    public long Shortfall => Requested - Available;

    public InsufficientFundsException(int requested, int available)
        : base($"موجودی کافی نیست: درخواست {requested:N0}، موجود {available:N0}")
        => (Requested, Available) = (requested, available);

    public InsufficientFundsException(string message, Exception inner) : base(message, inner) { }
}

public class BatchException : Exception
{
    public BatchException(string message, Exception inner) : base(message, inner) { }
}
