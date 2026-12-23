// Ch10Traps.cs — فصل ۱۰: دام‌های async — deadlock، fire-and-forget، async void، ValueTask

using System;
using System.Threading;
using System.Threading.Tasks;

namespace Examples;

public static class Ch10Pitfalls
{
    public static async Task Run()
    {
        // ══ ۱) async void — «همیشه بد» (جز event handler های UI) ══
        // exception داخل async void به caller نمی‌رسد؛ process می‌ترکد (UnhandledException)
        // قاعده: async void فقط برای سازگاری با event های WinForms/WPF/WASM.
        Console.WriteLine("async void: exception آن قابل catch نیست → فقط در event handler");

        // ══ ۲) fire-and-forget — Task بدون await ══
        // Task زیرا رها می‌شود: exception بلعیده می‌شود، جریان نامرئی می‌شود.
        // اگر لازم است: var _ = FireAndForget() با logging در داخل، یا کامنت صریح.
        _ = LogLaterAsync();        // عمداً fire-and-forget — با try/catch داخل متد
        Console.WriteLine("fire-and-forget: لاگ در پس‌زمینه — ولی داخلش exception handle می‌شود");

        // ══ ۳) .Result / .Wait() — عامل اصلی deadlock در UI/legacy ASP.NET ══
        // در console و ASP.NET Core (بدون SynchronizationContext) معمولاً کار می‌کند
        // ولی thread را می‌بلعد و در context دار deadlock کامل می‌سازد:
        //
        //   var x = GetAsync().Result();   // ✗ خطر deadlock + هزینهٔ thread
        //   var x = await GetAsync();      // ✓ همیشه
        var ok = GetValueAsync().GetAwaiter().GetResult();   // فقط برای sync bridge — با آگاهی
        Console.WriteLine($"\nGetAwaiter().GetResult() در برنامهٔ بدون context: {ok} — ولی await بهتر است");

        // ══ ۴) شبیه‌سازی deadlock کلاسیک (توضیحی، اجرا نمی‌کنیم!) ══
        Console.WriteLine("""
        deadlock کلاسیک (در WinForms/ASP.NET قدیمی):
          Thread A: Result را صبر می‌کند (بلوکه)
          continuation روی SynchronizationContext (همان Thread A) زمان‌بندی می‌شود
          → A منتظر continuation، continuation منتظر A → بن‌بست
        راه‌حل: await تا انتها یا ConfigureAwait(false) در کتابخانه‌ها
        """);

        // ══ ۵) ValueTask — اجتناب از allocation برای مسیرهای همیاهنگ (sync path) ══
        // اگر متد اغلب بدون await کامل می‌شود، ValueTask<T> از ساخت Task جلوگیری می‌کند
        var cache = new AsyncCache();
        var hit = await cache.GetAsync("key");     // cache hit → بدون allocation
        var miss = await cache.GetAsync("other");  // miss → path async واقعی
        Console.WriteLine($"\nValueTask: hit={hit}, miss={miss}");
        Console.WriteLine("«ValueTask فقط یک بار قابل مصرف است؛ دوباره await نکنید»");

        // ══ ۶) جدول don't/do ══
        Console.WriteLine("""
        ┌────────────────────────────────┬────────────────────────────────────┐
        │ ✗ نکن                           │ ✓ بکن                              │
        ├────────────────────────────────┼────────────────────────────────────┤
        │ async void (جز event handler)  │ async Task / async Task<T>          │
        │ .Result / .Wait()              │ await                               │
        │ Task.Run در ASP.NET per-request│ true async I/O API                  │
        │ async بدون await (CS1998)      │ return Task یا حذف async            │
        │ Task.Delay(n).Wait() در loop    │ await Task.Delay(n, token)          │
        │ fire-and-forget بی‌ try/catch   │ IAsyncFireAndForget با لاگ خطا      │
        └────────────────────────────────┴────────────────────────────────────┘
        """);

        await Task.Delay(100);   // فرصت به fire-and-forget بالا برای تمام شدن
    }

    static async Task LogLaterAsync()
    {
        try
        {
            await Task.Delay(50);
            // (در کد واقعی: نوشتن در فایل/سرویس لاگ)
        }
        catch (Exception ex)
        {
            Console.Error.WriteLine($"fire-and-forget خطا: {ex.Message}");   // بلعیده نشود!
        }
    }

    static Task<int> GetValueAsync() => Task.FromResult(42);
}

// ══ ValueTask با cache ══
public class AsyncCache
{
    private readonly Dictionary<string, int> _map = new() { ["key"] = 99 };

    public ValueTask<int> GetAsync(string key)
    {
        if (_map.TryGetValue(key, out var value))
            return new ValueTask<int>(value);              // sync path — صفر allocation
        return new ValueTask<int>(LoadSlowAsync(key));     // async path
    }

    static async Task<int> LoadSlowAsync(string key)
    {
        await Task.Delay(20);
        return -1;
    }
}
