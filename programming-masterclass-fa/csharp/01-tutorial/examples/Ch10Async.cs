// Ch10Async.cs — فصل ۱۰: async/await — Task، cancellation، Task.Run در برابر true async

using System;
using System.Diagnostics;
using System.Threading;
using System.Threading.Tasks;

namespace Examples;

public static class Ch10Async
{
    public static async Task Run()
    {
        // ══ ۱) async/await پایه ══
        // Task = «قولِ آیندهٔ یک نتیجه»؛ await = «ادامهٔ متد را به continuation تبدیل کن»
        Console.WriteLine($"[{Thread.CurrentThread.ManagedThreadId}] شروع — sync context نداریم (console app)");
        string page = await FetchAsync("api/posts", delayMs: 200);
        Console.WriteLine($"[{Thread.CurrentThread.ManagedThreadId}] نتیجه: {page}");

        // ══ ۲) اجرای موازی چند Task (ولی نه parallel threading — I/O concurrency) ══
        var sw = Stopwatch.StartNew();
        Task<string> t1 = FetchAsync("a", 100);
        Task<string> t2 = FetchAsync("b", 100);
        Task<string> t3 = FetchAsync("c", 100);
        string[] all = await Task.WhenAll(t1, t2, t3);        // مجموعاً ~۱۰۰ms نه ۳۰۰ms
        Console.WriteLine($"\nWhenAll: {all.Length} نتیجه در {sw.ElapsedMilliseconds} ms (همزمان)");

        // ══ ۳) Task.WhenAny — اولین کامل‌شده ══
        sw.Restart();
        var first = await Task.WhenAny(FetchAsync("x", 300), FetchAsync("y", 50));
        Console.WriteLine($"WhenAny: «{(first as Task<string>)?.Result}» در {sw.ElapsedMilliseconds} ms");

        // ══ ۴) Task.Run — offload به thread pool (CPU-bound) ══
        // ⚠ Task.Run برای CPU در سرورها مفید است؛ برای I/O همیشه native async API
        int primes = await Task.Run(() => CountPrimes(200_000));
        Console.WriteLine($"\nTask.Run (CPU-bound): تعداد اعداد اول < 200000 = {primes}");

        // ══ ۵) CancellationToken — سلب مسئولیت محترمانه ══
        using var cts = new CancellationTokenSource(TimeSpan.FromMilliseconds(80));
        try
        {
            await LongWorkAsync(cts.Token);
        }
        catch (OperationCanceledException oce)
        {
            Console.WriteLine($"\ncancel شد: {oce.Message} — token={oce.CancellationToken.IsCancellationRequested}");
        }

        // cancellation با همکاری: token را به هر لایه پاس بدهید
        using var cts2 = new CancellationTokenSource();
        cts2.CancelAfter(50);
        var loops = 0;
        try
        {
            while (true)
            {
                cts2.Token.ThrowIfCancellationRequested();   // چک‌پوینت همکاری
                loops++;
                await Task.Delay(10, cts2.Token);            // Delay خودش cancellation می‌پذیرد
            }
        }
        catch (OperationCanceledException)
        {
            Console.WriteLine($"حلقهٔ cancellable: {loops} دور قبل از لغو");
        }

        // ══ ۶) ConfigureAwait — در library code همیشه false ══
        // در app های GUI (WinForms/WPF) کدهای پس از await باید به UI thread برگردند؛
        // در console/server برنامه فرقی ندارد ولی library ننوشتنش آزاد thread را قفل می‌کند.
        await Task.Delay(1).ConfigureAwait(continueOnCapturedContext: false);
        Console.WriteLine("\nConfigureAwait(false) بعد از await — رفتن به thread pool بدون بازگشت به context");

        Console.WriteLine("""
        قاعده: در application code می‌توانی نگه داری؛ در «کتابخانه» همیشه ConfigureAwait(false).
        دات‌نت ۸: در ASP.NET Core کلاً SynchronizationContext وجود ندارد → خطر deadlock کمتر.
        """);
    }

    // شبیه‌سازی I/O async: thread را آزاد می‌کند (برخلاف Thread.Sleep)
    static async Task<string> FetchAsync(string url, int delayMs)
    {
        await Task.Delay(delayMs);               // I/O simulation — non-blocking
        return $"«{url}» اوکی";
    }

    static int CountPrimes(int max)
    {
        int count = 0;
        for (int n = 2; n < max; n++)
        {
            bool isPrime = true;
            for (int d = 2; d * d <= n; d++)
                if (n % d == 0) { isPrime = false; break; }
            if (isPrime) count++;
        }
        return count;
    }

    static async Task LongWorkAsync(CancellationToken token)
    {
        for (int i = 1; i <= 10; i++)
        {
            await Task.Delay(30, token);         // پاس دادن token به اعمال await
            Console.Write($"گام{i} ");
        }
    }
}
