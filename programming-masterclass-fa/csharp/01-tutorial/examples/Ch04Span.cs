// Ch04Span.cs — فصل ۴: Span<T> مفهومی — پنجرهٔ بدون-کپی روی حافظهٔ پیوسته

using System;
using System.Diagnostics;

namespace Examples;

public static class Ch04Span
{
    public static void Run()
    {
        // ══ مشکل: هر برش (Substring) یک رشتهٔ جدید می‌سازد ══
        string csv = "name,score,level,extra";
        var parts = csv.Split(',');     // ۴ رشتهٔ جدید + آرایه — چند allocation

        // ═ـ راه‌حل: Span<char> فقط «نمای» روی حافظهٔ موجود است ══
        // ref struct — فقط روی stack می‌تواند زندگی کند (نه فیلد کلاس، نه در async)
        ReadOnlySpan<char> whole = csv.AsSpan();
        var first = whole[..4];         // "name" — بدون هیچ کپی!
        Console.WriteLine($"first  = «{first.ToString()}»  (بدون allocation)");
        Console.WriteLine($"equals \"name\": {first.SequenceEqual("name".AsSpan())}");

        // Slice دستی با IndexOf — الگوی رایج پارس کردن
        ReadOnlySpan<char> line = "id=42;name=sara;level=9".AsSpan();
        while (line.Length > 0)
        {
            var semiIdx = line.IndexOf(';');
            var token = semiIdx < 0 ? line : line[..semiIdx];
            var eqIdx = token.IndexOf('=');
            var key = token[..eqIdx];
            var value = token[(eqIdx + 1)..];
            Console.WriteLine($"  {key} = {value.ToString()}");
            line = semiIdx < 0 ? [] : line[(semiIdx + 1)..];
        }

        // ══ سرعت: benchmark کوچک Substring در برابر Span ══
        string big = new string('x', 10_000_000) + "TARGET";
        var sw = Stopwatch.StartNew();
        // روش ۱: Substring — کپی ۷ کاراکتر + … صبر کنید، کل رشته قبل‌تر ساخته شده؛
        // فقط هزینهٔ برش را می‌سنجیم:
        string t1 = big.Substring(big.Length - 7);
        sw.Stop();
        var t1Ticks = sw.ElapsedTicks;

        sw.Restart();
        // روش ۲: Span — فقط اشاره‌گر و طول؛ کپی صفر
        ReadOnlySpan<char> t2 = big.AsSpan(big.Length - 7);
        sw.Stop();
        Console.WriteLine($"\nSubstring: {t1} در {t1Ticks} ticks (با allocation)");
        Console.WriteLine($"Span     : «{t2.ToString()}» در {sw.ElapsedTicks} ticks (بدون allocation)");

        // ══ Span روی آرایه و stackalloc ══
        int[] arr = [5, 10, 15, 20];
        Span<int> mid = arr.AsSpan(1, 2);    // پنجره روی خانه‌های ۱ و ۲
        mid[0] = 99;                          // مستقیم آرایه را تغییر می‌دهد
        Console.WriteLine($"\nSpan روی آرایه: [{string.Join(", ", arr)}]");

        Span<byte> stackBuffer = stackalloc byte[8];   // تخصیص روی stack — بدون دخالت GC
        for (int i = 0; i < stackBuffer.Length; i++) stackBuffer[i] = (byte)i;
        Console.WriteLine($"stackalloc: [{string.Join(' ', stackBuffer.ToArray())}]");

        // ══ قواعد ایمنی Span ══
        Console.WriteLine("""
        قواعد کلیدی Span<T>:
          1) ref struct است → در کلاس ذخیره نمی‌شود، در async method مستقیم نمی‌آید
          2) طول عمرش باید ≤ طول عمر بافری که نشان می‌دهد (memory safety توسط کامپایلر تضمین می‌شود)
          3) Memory<T> نسخهٔ heap-able آن است (برای async)
          4) ReadOnlySpan برای خواندنِ رشته‌ها — همیشه بدون کپی
        """);
    }
}
