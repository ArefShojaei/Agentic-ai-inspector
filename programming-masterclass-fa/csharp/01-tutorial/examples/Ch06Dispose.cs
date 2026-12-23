// Ch06Dispose.cs — فصل ۶: الگوی Dispose، using، finalizer و SafeHandle

using System;
using System.Runtime.InteropServices;

namespace Examples;

public static class Ch06Dispose
{
    public static void Run()
    {
        // ═ـ ۱) using statement کلاسیک — scope مشخص، Dispose تضمینی ══
        using (var res = new ManagedResource("فایل-۱"))
        {
            res.Work();
        }   // ← اینجا Dispose خودکار صدا زده می‌شود (حتی اگر exception پرتاب شود)

        // ═ـ ۲) using declaration (C# 8) — پایان scope متد یعنی Dispose ══
        using var res2 = new ManagedResource("فایل-۲");
        res2.Work();
        Console.WriteLine("«Dispose فایل-۲ در پایان Run خودکار اجرا می‌شود»");

        // ═ـ ۳) چند resource با یک using ══
        using var a = new ManagedResource("آ");
        using var b = new ManagedResource("ب");

        // ═ـ ۴) رفتار exception + dispose ══
        try
        {
            using var failing = new ManagedResource("بوم!");
            throw new InvalidOperationException("خطای داخل scope");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"گرفته شد: {ex.Message} — ولی Dispose «بوم!» قبلاً انجام شد");
        }

        // ═ـ ۵) await using برای IAsyncDisposable (فصل ۱۰ ارتباط دارد) ══
        // await using var asyncRes = new AsyncResource(...);

        Console.WriteLine($"\nفایل‌های بازِ باقی‌مانده: {ManagedResource.AliveCount}");
        Console.WriteLine("«منابع unmanaged: SafeHandle ها خودشان RAII دات‌نتی را فراهم می‌کنند»");
    }
}

// ══ پیاده‌سازی کامل الگوی IDisposable (classic pattern) ══
public sealed class ManagedResource : IDisposable
{
    private string _name;
    public static int AliveCount;

    public ManagedResource(string name)
    {
        _name = name;
        AliveCount++;
        Console.WriteLine($"  [open ] {_name}");
    }

    public void Work() => Console.WriteLine($"  [work ] {_name} در حال کار");

    // Dispose Pattern:
    //  - public sealed Dispose() (این کلاس sealed است؛ در کلاس باز، Dispose(bool) + finalizer)
    //  - idempotent: چند بار صدا زدن بی‌خطر است
    //  - Dispose خودش را از finalization queue خارج می‌کند
    public void Dispose()
    {
        if (_name is null) return;          // idempotency guard
        Console.WriteLine($"  [close] {_name}");
        _name = null!;
        AliveCount--;
        GC.SuppressFinalize(this);          // اگر finalizer بود، دیگر لازم نیست
    }
}

// ══ نسخهٔ کلاسِ باز با finalizer — الگوی کامل برای ارث‌بری ══
public class NativeBuffer : IDisposable
{
    private IntPtr _handle;                 // منبع unmanaged (مثلاً از native library)
    private bool _disposed;

    public NativeBuffer(int size)
    {
        _handle = Marshal.AllocHGlobal(size);   // حافظهٔ غیرمدیریت‌شده — GC از آن بی‌خبر است!
    }

    protected virtual void Dispose(bool disposing)
    {
        if (_disposed) return;
        if (disposing)
        {
            // آزادسازی منابع managed (که خودشان IDisposable اند) — فقط وقتی Dispose دستی صدا شده
        }
        // آزادسازی unmanaged — هم در Dispose دستی هم در finalizer
        if (_handle != IntPtr.Zero)
        {
            Marshal.FreeHGlobal(_handle);
            _handle = IntPtr.Zero;
        }
        _disposed = true;
    }

    // finalizer (destructor): فقط GC و فقط اگر Dispose صدا نشده باشد اجرا می‌شود
    // ⚠ هزینه دارد: شیء یک نسل اضافه زنده می‌ماند؛ SafeHandle تقریباً همیشه بهتر است
    ~NativeBuffer() => Dispose(disposing: false);

    public void Dispose()
    {
        Dispose(disposing: true);
        GC.SuppressFinalize(this);          // از صف finalization حذف → هزینهٔ GC کمتر
        GC.KeepAlive(this);
    }
}
