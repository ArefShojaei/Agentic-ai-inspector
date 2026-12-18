// درس ۱۱: interface و polymorphism
// interface = «قرارداد»: کلاس می‌گوید چه متدهایی را ارائه می‌دهد؛ چند interface همزمان قابل پیاده است.
// اجرا: dotnet run -- 11

namespace Examples;

public interface IGreeter
{
    string Greet();                       // اعضای interface به‌طور پیش‌فرض abstract هستند

    // default implementation (C# 8+): پیاده‌سازی پیش‌فرض اختیاری
    string GreetLoud() => Greet().ToUpper();
}

public interface IWorker
{
    string Work();
}

// یک کلاس، دو قرارداد
public class Robot : IGreeter, IWorker
{
    public string Name { get; set; } = "";
    public string Greet() => $"سلام، من ربات {Name} هستم";
    public string Work() => $"{Name} در حال جوش‌کاری است";
}

// پیاده‌سازی صریح (وقتی دو interface عضو هم‌نام دارند)
public class PersianCat : IGreeter
{
    string IGreeter.Greet() => "میو (فقط از طریق IGreeter قابل فراخوانی)";
}

public static class Lesson11
{
    // متدی که فقط با «قرارداد» کار می‌کند — به نوع concreto وابسته نیست
    static void Welcome(IGreeter g) => Console.WriteLine("→ " + g.Greet());

    // generic با constraint (فصل ۱۴ کامل‌تر)
    static void RunAll<T>(IEnumerable<T> workers) where T : IWorker
    {
        foreach (var w in workers) Console.WriteLine("→ " + w.Work());
    }

    public static void Run()
    {
        var r2 = new Robot { Name = "R2-D2" };
        Welcome(r2);                                  // از طریق IGreeter
        Console.WriteLine("→ " + ((IGreeter)r2).GreetLoud());      // default impl فقط از طریق interface
        RunAll(new[] { new Robot { Name = "آتلاس" } });

        var cat = new PersianCat();
        // cat.Greet() ✗ — فقط از طریق interface:
        Console.WriteLine("→ " + ((IGreeter)cat).Greet());

        // polymorphism: هر شیء از طریق قراردادش مصرف می‌شود
        IGreeter[] greeters = { new Robot { Name = "آهن‌پاره" }, new PersianCat() };
        foreach (var g in greeters) Console.WriteLine("→ " + g.Greet());

        Console.WriteLine($"Robot خودش IGreeter است؟ {r2 is IGreeter}");
        Console.WriteLine($"IGreeter ربات است؟ {(greeters[0] as Robot)?.Name}");
    }
}
