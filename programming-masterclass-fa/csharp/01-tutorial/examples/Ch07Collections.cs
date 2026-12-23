// Ch07Collections.cs — فصل ۷: کالکشن‌های BCL با پیچیدگی عملیات

using System;
using System.Collections.Generic;
using System.Linq;

namespace Examples;

public static class Ch07Collections
{
    public static void Run()
    {
        // ══ ۱) List<T> — آرایهٔ دینامیک ══
        var list = new List<int> { 10, 20, 30 };
        list.Add(40);                       // amortized O(1)
        list.Insert(0, 5);                  // O(n) — شیفت همه
        bool has = list.Contains(30);       // O(n) — جست‌وجوی خطی
        list[2] = 99;                       // O(1) — دسترسی تصادفی

        Console.WriteLine($"List: [{string.Join(", ", list)}]  Count={list.Count}, Capacity={list.Capacity}");
        Console.WriteLine("«Capacity دوبرابر می‌شود: 4→8→16... — از List(int capacity) با سایز مشخص شروع کنید»");

        // ══ ۲) Dictionary<K,V> — hash table ══
        var dict = new Dictionary<string, int>(StringComparer.OrdinalIgnoreCase)
        {
            ["apple"] = 1, ["Apple"] = 5,   // comparer.OrdinalIgnoreCase → دومی اولی را override می‌کند
        };
        dict["banana"] = 2;                 // O(1) میانگین
        if (dict.TryGetValue("APPLE", out int v))   // الگوی TryGetValue — بدون exception
            Console.WriteLine($"\nDictionary: APPLE → {v}  (بدون حساسیت به حروف بزرگ/کوچک)");

        // عوض کردن مقدار با index initializer یکسان
        var counts = new Dictionary<char, int>();
        foreach (var c in "hello world")
            counts[c] = counts.GetValueOrDefault(c) + 1;      // الگوی شمارش idiomatic
        Console.WriteLine($"شمارش حروف: {string.Join(",", counts.Select(kv => $"{kv.Key}={kv.Value}"))}");

        // ══ ۳) HashSet<T> — مجموعه یکتا ══
        var tags = new HashSet<string> { "csharp", "dotnet" };
        tags.Add("csharp");                 // dedup — O(1) میانگین
        Console.WriteLine($"\nHashSet: [{string.Join(", ", tags)}]  — Add تکراری بی‌اثر");

        // ══ ۴) Queue<T> و Stack<T> ══
        var queue = new Queue<string>();     // FIFO — enqueue O(1)
        queue.Enqueue("job1"); queue.Enqueue("job2");
        Console.WriteLine($"\nQueue Dequeue: {queue.Dequeue()}  (FIFO — برای صف پیام/کار)");

        var stack = new Stack<string>();     // LIFO — push O(1)
        stack.Push("scope-A"); stack.Push("scope-B");
        Console.WriteLine($"Stack  Pop    : {stack.Pop()}  (LIFO — برای undo/parser)");

        // ══ ۵) SortedList vs Dictionary — trade-off ══
        var sorted = new SortedList<int, string> { [3] = "c", [1] = "a", [2] = "b" };
        Console.WriteLine($"\nSortedList (کلید مرتب): {string.Join(",", sorted.Values)}  — insert O(n)، lookup O(log n)");

        // ══ ۶) کالکشن‌های immutable ══
        var imm = new[] { 1, 2, 3 }.ToImmutableListShim();
        Console.WriteLine($"\nimmutable: هر «تغییر» نسخهٔ جدید می‌سازد → thread-safe sharing بدون lock");

        // ══ ۷) جدول پیچیدگی خلاصه ══
        Console.WriteLine("""

        ┌──────────────┬────────┬────────┬──────────┬────────┐
        │ کالکشن        │ Add    │ Lookup │ Remove   │ یاددشت │
        ├──────────────┼────────┼────────┼──────────┼────────┤
        │ List<T>      │ O(1)*  │ O(n)   │ O(n)     │ index O(1)
        │ Dictionary   │ O(1)†  │ O(1)†  │ O(1)†    │ hash
        │ HashSet      │ O(1)†  │ O(1)†  │ O(1)†    │ یکتا
        │ Queue/Stack  │ O(1)   │  —     │ O(1)     │ سرِ صف/پشته
        │ SortedList   │ O(n)   │ O(log n) │ O(n)   │ مرتب
        └──────────────┴────────┴────────┴──────────┴────────┘
        * amortized    † میانگین؛ بدترین حالت O(n) در برخورد hash
        """);
    }
}

public static class ImmutableListShim
{
    //System.Collections.Immutable در BCL است؛ اینجا فقط مفهوم را نشان می‌دهیم
    public static System.Collections.Immutable.ImmutableList<T> ToImmutableListShim<T>(this IEnumerable<T> source)
        => System.Collections.Immutable.ImmutableList.CreateRange(source);
}
