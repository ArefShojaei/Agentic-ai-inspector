// Ch08Generics.cs — فصل ۸: generics — constraints، variance (in/out)، generic math

using System;
using System.Collections.Generic;
using System.Linq;

namespace Examples;

public static class Ch08Generics
{
    public static void Run()
    {
        // ══ ۱) constraint ها (where T:) ══
        var repo = new Repository<Product>();
        repo.Add(new("laptop", 2_500));
        repo.Add(new("mouse", 35));
        var expensive = repo.Find(p => p.Price > 100);
        Console.WriteLine("گران‌تر از ۱۰۰: " + string.Join(", ", expensive.Select(p => p.Name)));

        // ══ ۲) covariance (out) — دنباله‌های فقط-خواندنی ══
        IEnumerable<Animal> animals = new List<Cat>();    // مجاز چون IEnumerable<out T>
        Console.WriteLine($"\ncovariance: List<Cat> → IEnumerable<Animal> ✓");

        // List<Cat> cats = new List<Animal>();           // ✗ خطای کامپایل: List invariant است
        Console.WriteLine("«List<T> invariant است — چون Add دارد و می‌شود نوشت»");

        // ══ ۳) contravariance (in) — مصرف‌کننده‌های فقط-نوشتنی ══
        Action<Animal> feedAnimal = a => Console.WriteLine($"  غذا به {a.GetType().Name} دادیم");
        Action<Cat> feedCat = feedAnimal;                 // Action<in T> — برعکس جهت وراثت
        feedCat(new Cat());

        // ══ ۴) default و default literal ══
        Console.WriteLine($"\ndefault(int)={default(int)}  default(string)={default(string) ?? "null"}");
        Console.WriteLine($"T?: {RepoDefault<int>()}, {RepoDefault<string>() ?? "null"}");

        // ══ ۵) generic math با static abstract (INumber واقعی در System) ══
        Console.WriteLine($"\ngeneric math — Sum روی int:    {Sum(1, 2, 3, 4)}");
        Console.WriteLine($"generic math — Sum روی double: {Sum(1.5, 2.5, 3.5)}");

        Console.WriteLine($"\n«کلاس‌های generic: هر instantiation یک کد native جدا (reified) — برخلاف Java erasure»");
    }

    static T? RepoDefault<T>() => default(T?);   // برای struct → Nullable<T>، برای reference → null

    // ── generic math واقعی با System.Numerics.INumber ──
    static T Sum<T>(params T[] values) where T : System.Numerics.INumber<T>
    {
        T total = T.Zero;                        // static abstract property
        foreach (var v in values) total += v;    // operator + تعریف‌شده در interface
        return total;
    }
}

// ══ کلاس generic با چند constraint ══
public class Repository<T> where T : class, INamed, new()   // class + interface + constructor
{
    private readonly List<T> _items = [];

    public void Add(T item) => _items.Add(item);

    public List<T> Find(Predicate<T> predicate) => _items.FindAll(predicate);

    public T MakeDefault() => new T();          // به لطف new() constraint
}

public interface INamed { string Name { get; } }

public class Product(string name, decimal price) : INamed
{
    public Product() : this("unnamed", 0) { }   // برای constraint ‏new() الزامی است

    public string Name { get; } = name;
    public decimal Price { get; } = price;
}

public class Animal { public string? Name; }
public class Cat : Animal { }
