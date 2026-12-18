// درس ۱۶: LINQ — Where / Select / OrderBy / Aggregate / GroupBy (درس مفصل)
// LINQ = زبان پرس‌وجوی داخلی C# روی هر IEnumerable<T> — مثل SQL اما type-safe.
// اجرا: dotnet run -- 16

namespace Examples;

public record Product(string Name, string Category, int Price, int Stock);

public static class Lesson16
{
    public static void Run()
    {
        var products = new List<Product>
        {
            new("لپ‌تاپ", "دیجیتال", 45_000_000, 4),
            new("گوشی", "دیجیتال", 28_000_000, 12),
            new("کتاب C#", "کتاب", 850_000, 30),
            new("دفتر", "لوازم‌التحریر", 120_000, 100),
            new("ماوس", "دیجیتال", 2_500_000, 0),
            new("کتاب LINQ", "کتاب", 950_000, 15),
        };

        // ۱) Where: فیلتر
        var cheap = products.Where(p => p.Price < 1_000_000).ToList();
        Console.WriteLine("ارزان‌تر از ۱M: " + string.Join(", ", cheap.Select(p => p.Name)));

        // ۲) Select: نگاشت/تبدیل
        var names = products.Select(p => p.Name.ToUpper());
        Console.WriteLine("نام‌ها: " + string.Join(" | ", names));

        // anonymous type + Select — شکل جدید شیء بدون تعریف کلاس
        var summary = products.Select(p => new { p.Name, Value = p.Price * p.Stock });
        Console.WriteLine("مقدار انبار:");
        foreach (var s in summary) Console.WriteLine($"  {s.Name}: {s.Value:N0}");

        // ۳) OrderBy / ThenByDescending
        var sorted = products.OrderBy(p => p.Category).ThenByDescending(p => p.Price);
        Console.WriteLine("مرتب: " + string.Join(", ", sorted.Select(p => p.Name)));

        // ۴) ترکیب زنجیره‌ای (fluent) — روح LINQ
        var result = products
            .Where(p => p.Stock > 0 && p.Category == "دیجیتال")
            .OrderByDescending(p => p.Price)
            .Select(p => p.Name);
        Console.WriteLine("دیجیتالِ موجود: " + string.Join("، ", result));

        // ۵) توابع aggregation
        Console.WriteLine($"تعداد: {products.Count()}");
        Console.WriteLine($"جمع قیمت: {products.Sum(p => p.Price):N0}");
        Console.WriteLine($"میانگین قیمت: {products.Average(p => p.Price):N0}");
        Console.WriteLine($"گران‌ترین: {products.Max(p => p.Price):N0}");
        Console.WriteLine($"ارزان‌ترین: {products.Min(p => p.Price):N0}");

        // Aggregate: کاهش/تجمیع سفارشی
        int totalStock = products.Aggregate(0, (acc, p) => acc + p.Stock);
        string csv = products.Take(3).Aggregate("", (acc, p) => acc == "" ? p.Name : acc + "," + p.Name);
        Console.WriteLine($"موجودی کل: {totalStock}، سه‌تای اول: {csv}");

        // ۶) GroupBy: گروه‌بندی مثل GROUP BY
        Console.WriteLine("گروه‌بندی بر اساس دسته:");
        foreach (var g in products.GroupBy(p => p.Category))
            Console.WriteLine($"  {g.Key}: {g.Count()} کالا، میانگین قیمت {g.Average(p => p.Price):N0}");

        // ۷) First / FirstOrDefault / Single / Any / All / Contains
        Console.WriteLine($"اولین کتاب: {products.First(p => p.Category == "کتاب").Name}");
        Console.WriteLine($"اولین موجودِ صفر یا هیچ: {products.FirstOrDefault(p => p.Stock == 0)?.Name}");
        Console.WriteLine($"«هیچ نفروش نیست»؟ {products.All(p => p.Stock >= 0)}");
        Console.WriteLine($"چیزی گران‌تر از ۴۰M هست؟ {products.Any(p => p.Price > 40_000_000)}");

        // ۸) ToDictionary / ToLookup / Take / Skip
        var byName = products.ToDictionary(p => p.Name, p => p.Price);
        Console.WriteLine($"قیمت «گوشی»: {byName["گوشی"]:N0}");
        Console.WriteLine("صفحه ۲ (Take+Skip): " + string.Join(", ",
            products.Skip(2).Take(2).Select(p => p.Name)));

        // ۹) Query syntax — سینتکس دوم LINQ (معادل fluent بالا)
        var q = from p in products
                where p.Stock > 0
                orderby p.Price descending
                select $"{p.Name} ({p.Price:N0})";
        Console.WriteLine("query syntax: " + string.Join("، ", q));
    }
}
