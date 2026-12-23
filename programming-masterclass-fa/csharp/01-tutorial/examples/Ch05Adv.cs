// Ch05Adv.cs — فصل ۵: interface default impl، operator overloading، record vs class vs struct

using System;

namespace Examples;

public static class Ch05Advanced
{
    public static void Run()
    {
        // ══ ۱) interface با default implementation (C# 8) ══
        // متد با بدنه در interface؛ کلاس فقط چیزهایی را override می‌کند که لازم دارد
        ILogger logger = new ConsoleLogger();
        logger.Log("پیام عادی");                 // پیاده‌سازی مستقیم
        logger.LogError("خطای بحرانی");          // default impl در interface
        logger.LogWarning("هشدار");              // override شده توسط کلاس

        // ═ـ ۲) operator overloading + عبارات checked ══
        var m1 = new Money(250_000m, "IRT");
        var m2 = new Money(120_000m, "IRT");
        Console.WriteLine($"\n operator +: {m1 + m2}");
        Console.WriteLine($" operator >: {m1 > m2}");
        Console.WriteLine($" implicit → decimal: {(decimal)m1:N0}");

        // ══ ۳) record vs class vs struct — مقایسهٔ رفتاری ══
        var rc1 = new RecPoint(1, 2);
        var rc2 = new RecPoint(1, 2);
        Console.WriteLine($"\nrecord  (reference): rc1 == rc2 → {rc1 == rc2}  (value equality)");

        var st1 = new StructPoint(1, 2);
        var st2 = new StructPoint(1, 2);
        Console.WriteLine($"struct  (value):     st1 == st2 → {st1 == st2}  (operator= تعریف کردیم)");

        var cl1 = new ClassPoint(1, 2);
        var cl2 = new ClassPoint(1, 2);
        Console.WriteLine($"class   (reference): cl1 == cl2 → {cl1 == cl2}  (reference equality!)");

        Console.WriteLine($"\nmutable struct trap: {ExplainStructTrap()}");
    }

    static string ExplainStructTrap()
    {
        // struct ها هنگام کپی، «کپی کامل» می‌شوند؛ فیلد mutable در struct → باگ
        return "struct ها را همیشه readonly نگه دارید؛ «readonly struct» اجازهٔ تغییر نمی‌دهد";
    }
}

// ── interface با پیاده‌سازی پیش‌فرض ──
public interface ILogger
{
    void Log(string message);                        // abstract — باید پیاده شود

    void LogError(string message)                    // default implementation
        => Log("[ERROR] " + message);

    void LogWarning(string message)                  // default implementation
        => Log("[WARN] " + message);
}

public class ConsoleLogger : ILogger
{
    public void Log(string message) => Console.WriteLine($"  {message}");
    public void LogWarning(string message) => Console.WriteLine($"  ⚠ {message}  (override)");
}

// ── operator overloading ──
public readonly struct Money(decimal amount, string currency) : IEquatable<Money>, IComparable<Money>
{
    public decimal Amount { get; } = amount;
    public string Currency { get; } = currency;

    public static Money operator +(Money a, Money b)
    {
        if (a.Currency != b.Currency)
            throw new InvalidOperationException("پول‌های با واحد متفاوت جمع نمی‌شوند");
        return new Money(a.Amount + b.Amount, a.Currency);
    }

    public static bool operator >(Money a, Money b) => a.Amount > b.Amount;
    public static bool operator <(Money a, Money b) => a.Amount < b.Amount;

    public static implicit operator decimal(Money m) => m.Amount;   // تبدیل بی‌صدا

    public bool Equals(Money other) => Amount == other.Amount && Currency == other.Currency;
    public int CompareTo(Money other) => Amount.CompareTo(other.Amount);   // struct — پارامتر nullable نیست
    public override string ToString() => $"{Amount:N0} {Currency}";
    public override bool Equals(object? obj) => obj is Money m && Equals(m);
    public override int GetHashCode() => HashCode.Combine(Amount, Currency);
}

// ── سه‌گانهٔ مقایسه ──
public record RecPoint(int X, int Y);
public readonly struct StructPoint(int X, int Y)
{
    public int X { get; } = X;
    public int Y { get; } = Y;
    public static bool operator ==(StructPoint a, StructPoint b) => a.X == b.X && a.Y == b.Y;
    public static bool operator !=(StructPoint a, StructPoint b) => !(a == b);
    public override bool Equals(object? obj) => obj is StructPoint p && this == p;
    public override int GetHashCode() => HashCode.Combine(X, Y);
}
public class ClassPoint(int X, int Y)
{
    public int X { get; } = X;
    public int Y { get; } = Y;
}
