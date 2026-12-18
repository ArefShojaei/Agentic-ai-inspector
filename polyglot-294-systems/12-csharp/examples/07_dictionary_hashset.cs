// درس ۷: Dictionary و HashSet
// اجرا: dotnet run -- 7

namespace Examples;

public static class Lesson07
{
    public static void Run()
    {
        // Dictionary<K,V> — نگاشت کلید→مقدار (مثل Map در JS یا dict در پایتون)
        var ages = new Dictionary<string, int>
        {
            ["علی"] = 25,
            ["سارا"] = 31,
        };
        ages["رضا"] = 19;                    // افزودن/به‌روزرسانی
        Console.WriteLine($"سن سارا: {ages["سارا"]}");

        // TryGetValue: الگوی امن برای خواندن (کلید نبود → خطا نمی‌دهد)
        if (ages.TryGetValue("مهدی", out int mahdiAge))
            Console.WriteLine($"مهدی: {mahdiAge}");
        else
            Console.WriteLine("مهدی در دیکشنری نیست");

        Console.WriteLine("همه‌ی جفت‌ها:");
        foreach (var kv in ages)
            Console.WriteLine($"  {kv.Key} → {kv.Value} (سن)");

        // ContainsKey / شمارش
        Console.WriteLine($"دارای کلید «علی»؟ {ages.ContainsKey("علی")}، تعداد: {ages.Count}");

        // پیمایش امن و تغییر: ToDictionary/ToList قبل از حذف
        foreach (var key in ages.Keys.Where(k => ages[k] < 20).ToList())
            ages.Remove(key);
        Console.WriteLine($"بعد از حذف زیر ۲۰ سال: {ages.Count} نفر");

        // HashSet — مجموعه‌ی یکتا، سریع برای «آیا هست؟»
        var tags = new HashSet<string> { "csharp", "dotnet" };
        Console.WriteLine($"افزودن «csharp» دوباره: {tags.Add("csharp")}");  // false — یکتاست
        Console.WriteLine($"افزودن «linq»: {tags.Add("linq")}");           // true
        Console.WriteLine($"tags: [{string.Join(", ", tags)}]");

        // عملیات مجموعه‌ای
        var other = new HashSet<string> { "dotnet", "web" };
        Console.WriteLine($"اشتراک: [{string.Join(", ", tags.Intersect(other))}]");
        Console.WriteLine($"اجتماع: [{string.Join(", ", tags.Union(other))}]");

        // SortedDictionary: کلیدها همیشه مرتب
        var sorted = new SortedDictionary<int, string> { [3] = "C", [1] = "A", [2] = "B" };
        Console.WriteLine($"مرتب: {string.Join(",", sorted.Values)}");
    }
}
