// Ch03Flow.cs — فصل ۳: کنترل جریان — if/loops/goto-killer ها و range/index

using System;
using System.Collections.Generic;

namespace Examples;

public static class Ch03Flow
{
    public static void Run()
    {
        var nums = new List<int> { 3, 8, 15, 22, 7, 41, 9 };

        // ── if / else با pattern matching ترکیبی ──
        foreach (var n in nums)
        {
            string verdict = (n % 2, n > 10) switch
            {
                (0, true)  => "زوج و بزرگ",
                (0, false) => "زوج و کوچک",
                (_, true)  => "فرد و بزرگ",
                _          => "فرد و کوچک",
            };
            Console.WriteLine($"  {n,2} → {verdict}");
        }

        // ── for کلاسیک با Index/Range (C# 8) ──
        var arr = nums.ToArray();
        Console.WriteLine($"\narr[..3]  = [{string.Join(", ", arr[..3])}]");   // از ابتدا تا index 3
        Console.WriteLine($"arr[^3..] = [{string.Join(", ", arr[^3..])}]");   // سه‌تای آخر (^ = از انتها)
        Console.WriteLine($"arr[1..^1] = [{string.Join(", ", arr[1..^1])}]"); // بدون اولی و آخری

        // ── while / do-while ──
        int countdown = 3;
        Console.Write("\ncountdown: ");
        while (countdown-- > 0) Console.Write($"{countdown} ");
        Console.WriteLine("شلیک! (هرچند صفر شلیک نشد چون post-decrement)");

        // ── break / continue / goto در switch ──
        Console.WriteLine("\nجست‌وجوی اول عدد بزرگ‌تر از ۲۰ با break:");
        foreach (var n in nums)
        {
            if (n <= 20) continue;   // از بقیهٔ بدنه رد شو
            Console.WriteLine($"  پیدا شد: {n}");
            break;                   // حلقه را تمام کن
        }

        // ── foreach روی tuple ها و Dictionary ──
        var capitals = new Dictionary<string, string>
        {
            ["ایران"] = "تهران",
            ["فرانسه"] = "پاریس",
            ["ژاپن"] = "توکیو",
        };
        Console.WriteLine("\nپایتخت‌ها (foreach روی KeyValuePair):");
        foreach (var (country, capital) in capitals)   // deconstruct
            Console.WriteLine($"  {country} ← {capital}");

        // ── goto-case: تنها کاربرد مشروع goto در C# مدرن ──
        static string Classify(int score) => score switch
        {
            >= 90 => "A",
            >= 80 => "B",
            >= 70 => "C",
            _ => "F",
        };
        Console.WriteLine($"\nClassify(85) = {Classify(85)}");

        // ── ternary و null-coalescing assignment (C# 8) ──
        int? maybe = null;
        maybe ??= 42;                 // اگر null بود مقدار بده
        Console.WriteLine($"??= : {maybe}");
        Console.WriteLine($"ternary: {(maybe > 40 ? "بزرگ" : "کوچک")}");
    }
}
