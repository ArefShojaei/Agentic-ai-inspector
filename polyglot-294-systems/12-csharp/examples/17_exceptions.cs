// درس ۱۷: exception ها — try / catch / finally / throw و exception سفارشی
// اجرا: dotnet run -- 17

namespace Examples;

// exception سفارشی: از Exception ارث می‌بریم
public class ValidationException : Exception
{
    public string Field { get; }
    public ValidationException(string field, string message)
        : base(message) => Field = field;
}

public static class Lesson17
{
    static int Divide(int a, int b)
    {
        if (b == 0)
            throw new DivideByZeroException("مخرج صفر شد!");   // پرتاب دستی
        return a / b;
    }

    static void Register(string email, int age)
    {
        var errors = new List<string>();
        if (!email.Contains('@')) errors.Add("ایمیل نامعتبر");
        if (age < 18) errors.Add("سن باید ≥ ۱۸ باشد");
        if (errors.Count > 0)
            throw new ValidationException("register", string.Join("; ", errors));
        Console.WriteLine($"ثبت‌نام OK برای {email}");
    }

    public static void Run()
    {
        // ── try/catch پایه ──
        try
        {
            Console.WriteLine($"10/2 = {Divide(10, 2)}");
            Console.WriteLine($"10/0 = {Divide(10, 0)}");       // اینجا خطا می‌دهد
            Console.WriteLine("این خط اجرا نمی‌شود");
        }
        catch (DivideByZeroException ex)                        // فقط نوع خطای مشخص
        {
            Console.WriteLine($"گرفته شد: {ex.Message}");
        }
        finally
        {
            Console.WriteLine("finally: همیشه اجرا می‌شود (مثل بستن فایل)");
        }

        // ── چند catch به‌ترتیب از خاص به عام ──
        try
        {
            Register("bad-email", 15);
        }
        catch (ValidationException vex)
        {
            Console.WriteLine($"خطای اعتبارسنجی [فیلد {vex.Field}]: {vex.Message}");
        }
        catch (Exception ex)   // خطای عمومی همیشه باید آخر باشد
        {
            Console.WriteLine($"خطای دیگر: {ex.Message}");
        }

        // ── exception filter (when) ──
        try
        {
            int[] arr = { 1, 2, 3 };
            Console.WriteLine(arr[10]);
        }
        catch (IndexOutOfRangeException ex) when (ex.Message.Length > 0)
        {
            Console.WriteLine("ایندکس خارج از محدوده (فیلتر when فعال شد)");
        }

        // ── پاک‌سازی با using: IDisposable خودکار Dispose می‌شود ──
        using var ms = new MemoryStream();
        ms.WriteByte(42);
        Console.WriteLine($"بایت نوشته‌شده در استریم: {ms.Length}");

        // ── re-throw برای حفظ stack trace ──
        try
        {
            try { throw new InvalidOperationException("خطای داخلی"); }
            catch (Exception) { throw; }                        // re-throw بدون از دست دادن stack
        }
        catch (Exception ex)
        {
            Console.WriteLine($"بیرونی گرفت: {ex.Message} (نوع: {ex.GetType().Name})");
        }

        // جریان کد بعد از catch به‌طور عادی ادامه می‌یابد
        Console.WriteLine("پایان درس ۱۷ — برنامه زنده است ✓");
    }
}
