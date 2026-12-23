// Ch01Types.cs — فصل ۱: نقشهٔ اولیهٔ انواع؛ primitive در برابر reference
// هدف: قبل از فصل ۲ مفصل، تصویری کلی از stack value ها و heap reference ها بدهیم.

using System;

namespace Examples;

public static class Ch01Types
{
    public static void Run()
    {
        // ── Value types (روی stack یا inline داخل شیء) ──
        int age = 33;                   // System.Int32 — signed 32-bit integer
        double pi = 3.14159;            // System.Double — IEEE754 floating point
        bool isReady = true;            // System.Boolean
        char ch = 'س';                  // System.Char — UTF-16 code unit
        decimal money = 125_500.75m;    // System.Decimal — دقت بالا برای پول
        long big = 9_007_199_254_740_995L; // System.Int64 — digit separator «_»

        Console.WriteLine($"int      : {age}  (sizeof=4 bytes)");
        Console.WriteLine($"double   : {pi}");
        Console.WriteLine($"decimal  : {money}  → برای محاسبات مالی (base-10)");
        Console.WriteLine($"long     : {big:N0}  (sizeof=8 bytes)  isReady={isReady}");
        Console.WriteLine($"char     : {ch}  (U+{(int)ch:X4})");

        // ── Reference types (آدرسی روی stack، خودِ شیء روی heap) ──
        string name = "C#";              // رشته immutable — هر تغییر شیء جدید می‌سازد
        int[] arr = [1, 2, 3];           // collection expression (C# 12)
        object boxed = age;              // boxing: کپیِ مقدار داخل شیءِ heap

        Console.WriteLine($"\nstring   : {name}  — تابع GetHashCode هر بار ثابت است چون cache می‌شود");
        Console.WriteLine($"array    : [{string.Join(", ", arr)}]  — reference به heap");
        Console.WriteLine($"boxed int is object? {boxed is object} — value type داخل جعبه!");

        // unboxing با type check قبل از cast — امانت‌داری در runtime
        if (boxed is int unboxed)
            Console.WriteLine($"unboxed  : {unboxed} (الگوی safe cast با is-pattern)");

        // ══ استک در برابر هیپ — مثال رفتاری ══
        // Value type: کپی مستقل
        int a = 10;
        int b = a;
        b = 99;
        Console.WriteLine($"\nvalue copy: a={a}, b={b}  ← تغییر b روی a اثری ندارد");

        // Reference type: دو متغیر، یک شیء
        int[] x = [1, 2, 3];
        int[] y = x;
        y[0] = 99;
        Console.WriteLine($"reference: x[0]={x[0]}, y[0]={y[0]}  ← هر دو یک آرایهٔ heap را نشان می‌دهند");

        // null بودن رشته با «?» — پیش‌نماسی از فصل ۲ (Nullable Reference Types)
        string? maybe = Environment.GetEnvironmentVariable("HOME");
        Console.WriteLine($"\nHOME env: {maybe?.Length ?? -1} کاراکتر (null-conditional + null-coalescing)");
    }
}
