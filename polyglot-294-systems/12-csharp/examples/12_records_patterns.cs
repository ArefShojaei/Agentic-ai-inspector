// درس ۱۲: record و pattern matching (C# مدرن)
// record = نوع مرجع «تغییرناپذیر» با equality بر اساس مقدار — عالی برای مدل‌های داده.
// اجرا: dotnet run -- 12

namespace Examples;

// record positional: constructor + properties + equality + ToString همه خودکار
public record Book(string Title, string Author, int Pages);

// record با بدنه‌ی اضافه
public record Money(decimal Amount, string Currency)
{
    public override string ToString() => $"{Amount:0.##} {Currency}";
}

// record struct: نوع مقداری
public readonly record struct Size(int Width, int Height);

public static class Lesson12
{
    // خروجی مادر
    public record Article(int Id, string Title, string Status);

    public static void Run()
    {
        var b1 = new Book("کلیدر", "محمود دولت‌آبادی", 1200);
        var b2 = new Book("کلیدر", "محمود دولت‌آبادی", 1200);
        Console.WriteLine(b1);                        // ToString خودکار و خوانا
        Console.WriteLine($"b1 == b2 → {b1 == b2}");  // true: equality بر اساس «مقدار»

        // with-expression: کپی تغییر یافته (record تغییرناپذیر است)
        var b3 = b1 with { Pages = 900 };
        Console.WriteLine($"کپی با تغییر: {b3}");
        Console.WriteLine($"original دست‌نخورده: {b1.Pages} صفحه");

        // deconstruction
        var (title, author, _) = b1;
        Console.WriteLine($"deconstruct: {title} اثر {author}");

        Console.WriteLine(new Money(1500.5m, "تومان"));
        Console.WriteLine(new Size(800, 600));

        // ── pattern matching ──
        object?[] things = { 42, "hello", b1, new Article(1, "معرفی C#", "published"), null };

        foreach (var t in things)
        {
            // switch expression با الگوهای نوع، مقدار و property
            string desc = t switch
            {
                null => "null بود",
                int i when i > 100 => $"عدد بزرگ: {i}",
                int i => $"عدد: {i}",
                string s => $"رشته ({s.Length} حرف): {s}",
                Book { Pages: > 1000 } big => $"کتاب قطور: {big.Title}",
                Book book => $"کتاب: {book.Title}",
                Article { Status: "published" } a => $"مقاله‌ی منتشرشده: «{a.Title}»",
                _ => $"نوع ناشناخته: {t.GetType().Name}",
            };
            Console.WriteLine(desc);
        }

        // relational/and/or/not الگوها
        int temp = 27;
        string weather = temp switch
        {
            < 0 => "یخبندان",
            >= 0 and < 20 => "خنک",
            >= 20 and < 30 => "معتدل",
            not (>= 30 and <= 45) => "خیلی گرم",
            _ => "گرم",
        };
        Console.WriteLine($"هوا {temp}° → {weather}");
    }
}
