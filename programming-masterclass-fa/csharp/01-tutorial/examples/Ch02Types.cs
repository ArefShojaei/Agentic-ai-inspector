// Ch02Types.cs — فصل ۲: انواع داده، record، nullable reference types (NRT)
// تمرکز: تفاوت class و record، معنای «?» روی reference type ها، و init-only properties.

using System;

namespace Examples;

public static class Ch02Types
{
    // ── record: نوع مرجعِ immutable-friendly با value semantics ──
    // کامپایلر خودش: Equals، GetHashCode، ==، !=، ToString، Copy-constructor و
    // متد with-clone را تولید می‌کند. ایده‌آل برای مدل‌های داده (DTO).
    public record Person(string Name, int Age, string? Email = null);

    // record struct: record با value semantics و allocation روی stack
    public readonly record struct Point(int X, int Y);

    // class معمولی: mutable، reference semantics
    public class BankAccount
    {
        public required string Owner { get; init; }   // required + init: باید هنگام ساخت مقدار بگیرد
        public decimal Balance { get; private set; }  // فقط از داخل کلاس قابل تغییر است
        public void Deposit(decimal amount) => Balance += amount;
    }

    public static void Run()
    {
        // ══ record ها: برابری بر اساس «مقدار» ══
        var p1 = new Person("سارا", 28);
        var p2 = new Person("سارا", 28);

        Console.WriteLine($"p1 == p2 : {p1 == p2}");            // True — چون record برابریِ مقدار دارد
        Console.WriteLine($"ReferenceEquals: {ReferenceEquals(p1, p2)}"); // False — دو شیء جدا روی heap

        // non-destructive mutation با «with» — کپی می‌سازد، اصل دست‌نخورده
        var older = p1 with { Age = 29 };
        Console.WriteLine($"p1.Age={p1.Age}, older.Age={older.Age}  ← with کپی non-destructive ساخت");

        // positional deconstruction: خروجی گرفتن فیلدها در یک خط
        var (name, age, _) = p1;
        Console.WriteLine($"deconstruct: {name}, {age} ساله");

        // ══ nullable reference types (NRT) ══
        // با <Nullable>enable</Nullable> در csproj، کامپایلر هشدار flow-analysis می‌دهد.
        Person? found = FindPerson("x");
        // اگر «?.» و «??» نگذاریم warning می‌گیریم: CS8602
        Console.WriteLine($"\nfound?.Name = {found?.Name ?? "موجود نیست"}");
        Console.WriteLine("؟ روی reference یعنی «ممکن است null باشد» — فقط annotation است، runtime را تغییر نمی‌دهد");

        // ══ struct های readonly و immutability ══
        var pt = new Point(3, 4);
        Console.WriteLine($"\nPoint: {pt}  — Equals با Point(3,4): {pt == new Point(3, 4)}");

        // ══ class با required/init ══
        var acc = new BankAccount { Owner = "مهدی" };  // بدون Owner → خطای کامپایل CS9035
        acc.Deposit(1_000m);
        Console.WriteLine($"\nحساب {acc.Owner}: {acc.Balance:N0} ریال");
        // acc.Owner = «دیگری»; ← خطای کامپایل: init-only فقط در object initializer

        // ══ var: type inference محلی (compile-time، داینامیک نیست!) ══
        var msg = "این یک string است";   // var → string، نه object و نه dynamic
        Console.WriteLine($"\nvar inferred type: {msg.GetType().Name}  — var فقط typing تایپی است");

        // tuple با نام‌گذاری — برای برگرداندن چند مقدار بدون ساخت کلاس
        (string Status, int Code) result = ("OK", 200);
        Console.WriteLine($"tuple: {result.Status} / {result.Code}");
    }

    // شبیه‌سازی یک lookup که ممکن است «نیافتن» را با null برگرداند
    private static Person? FindPerson(string key) => key == "x" ? null : null;
}
