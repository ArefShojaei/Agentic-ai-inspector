// درس ۱۰: وراثت و virtual / override / abstract
// اجرا: dotnet run -- 10

namespace Examples;

// کلاس پایه
public class Animal
{
    public string Name { get; set; } = "";
    public Animal(string name) => Name = name;

    // virtual: قابل override شدن در فرزند
    public virtual string Speak() => $"{Name}: صدایی از خودم درمی‌آورم";

    // غیر virtual: فرزند نمی‌تواند رفتارش را عوض کند
    public string Describe() => $"حیوانی به نام {Name}";
}

public class Dog : Animal
{
    public Dog(string name) : base(name) { }   // base: فراخوانی constructor والد

    public override string Speak() => $"{Name}: هاپ هاپ!";

    public string Fetch() => $"{Name} توپ را آورد";   // متد مخصوص Dog
}

public class Cat : Animal
{
    public Cat(string name) : base(name) { }
    public override string Speak() => $"{Name}: میو";
}

// abstract class: نمی‌توان از آن نمونه ساخت؛ فقط پایه است
public abstract class Shape
{
    public abstract double Area();             // abstract: فرزند «اجباراً» پیاده می‌کند
    public override string ToString() => $"مساحت = {Area():F2}";
}

public class Circle : Shape
{
    public double R { get; set; }
    public Circle(double r) => R = r;
    public override double Area() => Math.PI * R * R;
}

public class Rect : Shape
{
    public double W { get; set; }
    public double H { get; set; }
    public Rect(double w, double h) { W = w; H = h; }
    public override double Area() => W * H;
}

// sealed: دیگر وراثت‌پذیر نیست
public sealed class Square : Rect
{
    public Square(double side) : base(side, side) { }
}

public static class Lesson10
{
    public static void Run()
    {
        // polymorphism: لیستی از نوع پایه، رفتارهای متفاوت
        List<Animal> zoo = new() { new Dog("رکس"), new Cat("پیشی"), new Animal("موجود ناشناخته") };
        foreach (var animal in zoo)
            Console.WriteLine($"[{animal.GetType().Name,-8}] {animal.Speak()}");
        Console.WriteLine(new Dog("رکس").Fetch());

        // abstract
        List<Shape> shapes = new() { new Circle(2), new Rect(3, 4), new Square(5) };
        foreach (var s in shapes) Console.WriteLine($"{s.GetType().Name,-8}: {s}");

        // بازگشت رفتاری: is + cast امن
        foreach (var s in shapes)
            if (s is Rect r)
                Console.WriteLine($"  {s.GetType().Name} مستطیل است: {r.W}×{r.H}");
    }
}
