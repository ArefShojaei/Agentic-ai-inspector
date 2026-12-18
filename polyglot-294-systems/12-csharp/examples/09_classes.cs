// درس ۹: کلاس‌ها و Property ها (auto-property و init)
// اجرا: dotnet run -- 9

namespace Examples;

// کلاس = نوع مرجع (reference type)
public class Person
{
    // Property (توسط خود کلاس مقدار می‌گیرد) — public getter، private setter
    public string Name { get; private set; }

    // auto-property با مقدار اولیه
    public int Age { get; set; } = 0;

    // init-only property: فقط موقع ساخت شیء (در object initializer) مقدار می‌گیرد
    public string City { get; init; } = "نامشخص";

    // computed property (بدون فیلد پشتیبان)
    public bool IsAdult => Age >= 18;

    // static member — به کلاس تعلق دارد نه به شیء
    public static int Population { get; private set; }

    // constructor
    public Person(string name, int age)
    {
        Name = name;
        Age = age;
        Population++;
    }

    // readonly field: فقط در constructor یا اعلان مقدار می‌گیرد
    private readonly string _id = Guid.NewGuid().ToString("N")[..8];

    public void Introduce() => Console.WriteLine($"من {Name} هستم، {Age} ساله، از {City} (id={_id})");
}

// struct = نوع مقداری (value type) — روی stack؛ کپی می‌شود نه مرجع
public struct Point
{
    public int X { get; set; }
    public int Y { get; set; }
    public double Distance => Math.Sqrt(X * X + Y * Y);
}

public static class Lesson09
{
    public static void Run()
    {
        var p1 = new Person("علی", 25) { City = "تهران" };  // object initializer برای init
        var p2 = new Person("سارا", 17);
        p2.Age = 18;                    // set → OK
        // p2.City = "شیراز";          // ✗ خطای کامپایل: init فقط در ساخت اولیه

        p1.Introduce();
        p2.Introduce();
        Console.WriteLine($"علی بزرگسال؟ {p1.IsAdult}");
        Console.WriteLine($"تعداد کل: {Person.Population}");

        // struct: کپی مستقل
        var a = new Point { X = 3, Y = 4 };
        var b = a;
        b.X = 100;
        Console.WriteLine($"a.X={a.X} (دست‌نخورده), فاصله a: {a.Distance}");  // 5

        // equality: struct مقدار را مقایسه می‌کند (برخلاف کلاس که مرجع را)
        Console.WriteLine($"کپی‌ها از نظر مقدار برابرند؟ {a.Equals(b)} → true");
    }
}
