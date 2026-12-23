// Ch03Yield.cs — فصل ۳: yield return — تولید تنبل (lazy) دنباله‌ها بدون ساخت لیست

using System;
using System.Collections.Generic;
using System.Linq;

namespace Examples;

public static class Ch03Yield
{
    public static void Run()
    {
        // ══ ۱) iterator method با yield return ══
        // هیچ‌چیز تا زمان foreach ساخته نمی‌شود؛ اعداد یکی‌یکی (on-demand) تولید می‌شوند.
        Console.WriteLine("Fibonacci تنبل:");
        foreach (var f in Fibonacci(10))
            Console.Write($"{f} ");
        Console.WriteLine();

        // ══ ۲) خروج زودهنگام با yield break ══
        Console.WriteLine("\nاعداد تا اولین عدد بزرگ‌تر از ۱۰۰ (yield break):");
        foreach (var n in UpTo(1000))
        {
            Console.Write($"{n} ");
            if (n > 100) break;    // consumer میدهد؛ state machine فقط تا همین‌جا اجرا شد
        }
        Console.WriteLine();

        // ══ ۳) دنبالهٔ بی‌نهایت — فقط با محدود کردن consumer معنا دارد ══
        Console.WriteLine("\n۱۵ عدد اولِ مضرب‌های ۳ از دنبالهٔ بی‌نهایت:");
        var first15 = MultiplesOf(3).Take(15).ToArray();   // Take باعث توقف زودهنگام می‌شود
        Console.WriteLine(string.Join(", ", first15));

        // ══ ۴) عمق عملکردی: LINQ خودش بر yield بنا شده ══
        // Where هیچ لیست نمی‌سازد؛ یک «زنجیرهٔ» iterator ها می‌سازد.
        var bigEvens = Enumerable.Range(1, 1_000_000)
                                 .Where(n => n % 2 == 0)
                                 .Take(5)
                                 .ToArray();
        Console.WriteLine($"\nWhere+Take: فقط ۵ مورد از میان یک میلیون مقدار ارزیابی شد → {string.Join(", ", bigEvens)}");

        // ══ ۵) multiple yield sections در یک iterator ══
        Console.WriteLine("\nترکیب دو دنباله با yield:");
        foreach (var s in Interleave([1, 2, 3], ["a", "b", "c"]))
            Console.Write($"{s} ");
        Console.WriteLine();

        Console.WriteLine("\n«yield return یعنی: state machine تولید کن، نه لیست» — فصل ۷ LINQ را ببینید");
    }

    // state machine: کامپایلر کلاسی با MoveNext/Current تولید می‌کند
    static IEnumerable<int> Fibonacci(int count)
    {
        int a = 0, b = 1;
        for (int i = 0; i < count; i++)
        {
            yield return a;
            (a, b) = (b, a + b);    // tuple swap
        }
    }

    static IEnumerable<int> UpTo(int limit)
    {
        for (int i = 1; ; i += i)         // بی‌نهایت می‌رود...
        {
            if (i > limit) yield break;   // ...مگر اینکه تولیدکننده توقف کند
            yield return i;
        }
    }

    static IEnumerable<int> MultiplesOf(int k)
    {
        for (int i = k; ; i += k)
            yield return i;               // دنبالهٔ بی‌نهایت — بی‌هزینه تا زمانی که Take نشود
    }

    static IEnumerable<object> Interleave<T1, T2>(IEnumerable<T1> xs, IEnumerable<T2> ys)
        where T1 : notnull where T2 : notnull   // notnull → CS8603 برطرف می‌شود
    {
        using var ex = xs.GetEnumerator();
        using var ey = ys.GetEnumerator();
        while (ex.MoveNext() && ey.MoveNext())
        {
            yield return ex.Current;
            yield return ey.Current;
        }
    }
}
