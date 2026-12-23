// Ch05Oop.cs — فصل ۵: شیءگرایی — کلاس، property، وراثت، abstract/sealed

using System;

namespace Examples;

public static class Ch05Oop
{
    public static void Run()
    {
        // ══ ۱) کلاس پایه، property های مدرن ══
        var emp = new Employee("سارا احمدی", "Backend", 85_000m);
        Console.WriteLine(emp.Describe());           // override شده — polymorphism
        emp.Raise(10);
        Console.WriteLine($"بعد از ۱۰٪ ارتقا: {emp.Salary:N0}");

        // init-only property — فقط هنگام ساخت قابل مقداردهی
        var cfg = new ServerConfig { Host = "localhost", Port = 8080 };
        Console.WriteLine($"\nConfig: {cfg}");

        // ══ ۲) وراثت و polymorphism ══
        Person[] people = [new Person("پدر"), new Employee("فرزند", "Dev", 1m)];
        foreach (var p in people)
            Console.WriteLine($"  {p.Describe()}");   // هرکدام پیاده‌سازی خودش را اجرا می‌کند

        // ══ ۳) sealed — جلوگیری از ارث‌بری بیشتر ══
        Console.WriteLine($"\ntypeof(Manager).IsSealed = {typeof(Manager).IsSealed}");
        Console.WriteLine("«sealed به JIT اجازه می‌دهد devirtualization کند → بهینه‌سازی واقعی»");

        // ══ ۴) static polymorphism با generic (بدین‌گونه بدون override) ══
        Console.WriteLine($"\nstatic abstract: {MathUtil.Add(new Int32N(3), new Int32N(4)).Value}");
    }
}

// ── کلاس پایه ──
public class Person(string name)
{
    protected string Name { get; } = name;          // primary constructor + protected getter

    public virtual string Describe() => $"شخص: {Name}";
}

// ─ـ ارث‌بری ──
public class Employee(string name, string dept, decimal salary) : Person(name)
{
    public decimal Salary { get; private set; } = salary;

    public string Dept { get; init; } = dept;

    public void Raise(int percent) => Salary *= 1 + (decimal)percent / 100;

    public override string Describe() => $"کارمند: {Name} — {Dept} ({Salary:N0} ریال)";
}

// ── sealed: آخرین حلقهٔ زنجیرهٔ وراثت ──
public sealed class Manager(string name, decimal salary)
    : Employee(name, "Management", salary)
{
    public int Reports { get; init; }
    public override string Describe() => $"مدیر: {Name} — {Reports} نفر زیردست";
}

// ── init-only + default ──
public class ServerConfig
{
    public string Host { get; init; } = "127.0.0.1";
    public int Port { get; init; } = 5000;
    public override string ToString() => $"{Host}:{Port}";
}

// ── static abstract members در interface (C# 11) — برای generic math ──
public interface IAddable<TSelf> where TSelf : IAddable<TSelf>
{
    static abstract TSelf Add(TSelf a, TSelf b);
}

public struct Int32N : IAddable<Int32N>
{
    public int Value;
    public Int32N(int v) => Value = v;
    public static Int32N Add(Int32N a, Int32N b) => new(a.Value + b.Value);
}

public static class MathUtil
{
    public static T Add<T>(T a, T b) where T : IAddable<T> => T.Add(a, b);
}
