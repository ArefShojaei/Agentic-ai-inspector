// Ch03Methods.cs — فصل ۳: متدها — overload، optional args، expression-bodied، local functions

using System;
using System.Collections.Generic;

namespace Examples;

public static class Ch03Methods
{
    public static void Run()
    {
        // ══ ۱) Method overloading — چند امضا، یک مفهوم ══
        Console.WriteLine(Add(2, 3));            // (int, int)
        Console.WriteLine(Add(2.5, 3.75));       // (double, double)
        Console.WriteLine(Add(2, 3, 4));         // (int, int, int)
        // نکته: overload resolution در «compile-time» انجام می‌شود (static dispatch)

        // ══ ۲) optional parameters و named arguments ══
        Greet("سارا");                            // صدا زدن با پیش‌فرض‌ها
        Greet("امیر", formal: true);              // named argument
        Greet("نگار", prefix: "مهندس ");

        // ══ ۳) params — تعداد متغیر آرگومان ══
        Console.WriteLine($"Sum(params) = {Sum(1, 2, 3, 4, 5)}");
        int[] batch = [10, 20];
        Console.WriteLine($"Sum(array)  = {Sum(batch)}");   // آرایه هم می‌پذیرد

        // ══ ۴) expression-bodied members ══
        var calc = new Calculator(5);
        Console.WriteLine($"Square (property, expr-bodied) = {calc.Square}");
        Console.WriteLine($"Cube   (method, expr-bodied)   = {calc.Cube()}");

        // ══ ۵) local function — متد داخل متد، با دسترسی به متغیرهای محلی ══
        // مزیت بر lambda: بدون allocation دلیگیت می‌سازد و می‌تواند iterator/async باشد
        var numbers = new[] { 1, 2, 3, 4, 5, 6 };
        Console.WriteLine($"\nفقط زوج‌ها: {string.Join(", ", Evens())}");
        Console.WriteLine("local function «evens» را اینجا تعریف کردیم (پایین Run را ببینید)");

        IEnumerable<int> Evens() => numbers.Where(n => n % 2 == 0);   // خودِ local function

        // ══ ۶) ref return و in parameter — کنترل کپی‌برداری ══
        int[] data = [10, 20, 30];
        ref int slot = ref FindSlot(data, 1);    // مرجع به خودِ خانهٔ آرایه
        slot = 99;                                // بدون کپی، آرایه را عوض کردیم!
        Console.WriteLine($"\nref return: data=[{string.Join(", ", data)}]");

        // ══ ۷) extension method — افزودن متد به نوع موجود بدون ارث‌بری ══
        Console.WriteLine($"5.IsEven() = {5.IsEven()}  (متد گسترش روی int)");

        // ══ ۸) static lambda — تضمین عدم capture و کمی سریع‌تر ══
        Func<int, int> next = static x => x + 1;   // static → اجازهی capture ندارد
        Console.WriteLine($"static lambda: next(41) = {next(41)}");
    }

    // ── overload ها ──
    static int Add(int a, int b) => a + b;
    static double Add(double a, double b) => a + b;
    static int Add(int a, int b, int c) => a + b + c;

    // ── optional + named ──
    static void Greet(string name, string prefix = "آقای/خانم ", bool formal = false)
    {
        Console.WriteLine(formal ? $"با احترام، {prefix}{name}" : $"سلام {name}!");
    }

    // ── params ──
    static int Sum(params int[] values)
    {
        int total = 0;
        foreach (var v in values) total += v;
        return total;
    }

    // ── ref return ──
    static ref int FindSlot(int[] arr, int index) => ref arr[index];
}

// ── expression-bodied class members ──
public class Calculator(int n)                       // primary constructor (C# 12)
{
    public int Square => n * n;                      // read-only property
    public int Cube() => n * n * n;
}

// ── extension method ──
public static class IntExtensions
{
    public static bool IsEven(this int value) => value % 2 == 0;
}
