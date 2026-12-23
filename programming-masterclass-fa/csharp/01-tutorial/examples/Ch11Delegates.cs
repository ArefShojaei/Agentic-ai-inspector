// Ch11Delegates.cs — فصل ۱۱: delegate، Func/Action، event، observer و LINQ query syntax

using System;
using System.Collections.Generic;
using System.Linq;

namespace Examples;

public static class Ch11Delegates
{
    public static void Run()
    {
        // ══ ۱) delegate کلاسیک — نوع تابع با امضای مشخص ══
        Transformer square = Square;              // روش ۱: متد نام‌دار
        Transformer cube = static n => n * n * n; // روش ۲: lambda
        Console.WriteLine($"delegate: square(7)={square(7)}, cube(3)={cube(3)}");

        // ═ـ ۲) Func و Action — delegate های عمومی آماده ══
        Func<int, int, int> add = (a, b) => a + b;     // آخرین نوعِ generic = خروجی
        Action<string> print = Console.WriteLine;      // خروجی void
        Console.WriteLine($"Func: add(2,3)={add(2, 3)}");

        // ══ ۳) multicast — ترکیب چند متد با += ══
        Action pipeline = () => Console.WriteLine("  گام ۱");
        pipeline += () => Console.WriteLine("  گام ۲");
        pipeline += () => Console.WriteLine("  گام ۳");
        pipeline();        // به ترتیب اجرا می‌شوند
        // حذف هم با «pipeline -= گام۲;» ممکن است — delegate ها immutable اند و -= نسخهٔ جدید می‌سازد

        // ══ ۴) event — notification امن بین کلاس‌ها ══
        var stock = new Stock("SHRS", 100);
        stock.PriceChanged += (sender, e) =>
            Console.WriteLine($"  ⚡ {e.Symbol}: {e.OldPrice:N0} → {e.NewPrice:N0} ({e.DeltaPercent:+0.0;-0.0}%)");
        stock.Price = 120;
        stock.Price = 84;

        // ══ ۵) الگوی Observer — Rx-مانند اما دستی ══
        var sensor = new TemperatureSensor();
        using var sub1 = sensor.Subscribe(t => Console.WriteLine($"  🌡 نمایشگر-۱: {t:F1}°C"));
        sensor.Notify(21.5);
        sensor.Notify(23.9);

        Console.WriteLine("\n── LINQ query syntax (نزدیک به SQL) ──");
        var students = new[]
        {
            new { Name = "سارا", Grade = 92, City = "تهران" },
            new { Name = "امیر", Grade = 71, City = "شیراز" },
            new { Name = "مینا", Grade = 88, City = "تهران" },
            new { Name = "رضا", Grade = 59, City = "تبریز" },
        };

        // query syntax توسط کامپایلر به همان متدها (Where/OrderBy/...) ترجمه می‌شود
        var report =
            from s in students
            where s.Grade >= 70
            orderby s.Grade descending
            group s.Name by s.City into cityGroup
            select $"{cityGroup.Key}: {string.Join("+", cityGroup)}";

        foreach (var line in report)
            Console.WriteLine($"  {line}");

        Console.WriteLine("\n«query syntax و method syntax یکی‌اند — انتخاب سلیقه‌ای؛ join/group-join در query خواناتر است»");
    }

    static int Square(int n) => n * n;
}

public delegate int Transformer(int n);

// ══ event pattern استاندارد (EventHandler<T>) ══
public class PriceChangedEventArgs(string symbol, decimal oldPrice, decimal newPrice) : EventArgs
{
    public string Symbol { get; } = symbol;
    public decimal OldPrice { get; } = oldPrice;
    public decimal NewPrice { get; } = newPrice;
    public double DeltaPercent => (double)((NewPrice - OldPrice) / OldPrice * 100);
}

public class Stock(string symbol, decimal price)
{
    public event EventHandler<PriceChangedEventArgs>? PriceChanged;

    private decimal _price = price;

    public decimal Price
    {
        get => _price;
        set
        {
            if (_price == value) return;
            var old = _price;
            _price = value;
            PriceChanged?.Invoke(this, new PriceChangedEventArgs(symbol, old, value));   // null-safe
        }
    }
}

// ══ Observer با IObserver/IObservable (BCL) ══
public class TemperatureSensor : IObservable<double>
{
    private readonly List<IObserver<double>> _observers = [];

    public IDisposable Subscribe(IObserver<double> observer)
    {
        _observers.Add(observer);
        return new Unsubscriber(() => _observers.Remove(observer));
    }

    public void Notify(double t) => _observers.ForEach(o => o.OnNext(t));

    private sealed class Unsubscriber(Action unsubscribe) : IDisposable
    {
        public void Dispose() => unsubscribe();
    }
}

public static class ObservableExtensions
{
    // راحتی: lambda به IObserver تبدیل می‌کنیم (شبیه Rx.Subscribe)
    public static IDisposable Subscribe<T>(this IObservable<T> source, Action<T> onNext)
        => source.Subscribe(Observer.Create(onNext));
}

public static class Observer
{
    public static IObserver<T> Create<T>(Action<T> onNext) => new AnonymousObserver<T>(onNext);

    private sealed class AnonymousObserver<T>(Action<T> onNext) : IObserver<T>
    {
        public void OnCompleted() { }
        public void OnError(Exception error) { }
        public void OnNext(T value) => onNext(value);
    }
}
