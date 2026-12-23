// Ch07Linq.cs — فصل ۷: LINQ — عملگرها، deferred execution و دام enumeration

using System;
using System.Collections.Generic;
using System.Linq;

namespace Examples;

public static class Ch07Linq
{
    private record Student(string Name, int Grade, string City, List<int> Scores);

    private static readonly List<Student> Students =
    [
        new("سارا",  90, "تهران", [95, 88, 92]),
        new("امیر",  72, "شیراز", [70, 75, 68]),
        new("نگار",  85, "تهران", [90, 80, 85]),
        new("رضا",   58, "تبریز", [60, 55, 59]),
        new("مینا",  95, "شیراز", [98, 93, 97]),
    ];

    public static void Run()
    {
        // ══ ۱) Where + Select — زنجیرهٔ پایه ══
        var top = Students.Where(s => s.Grade >= 85)
                          .Select(s => new { s.Name, s.Grade })
                          .ToList();                 // ToList → اجرای فوری (immediate)
        Console.WriteLine("برترها: " + string.Join(", ", top.Select(t => $"{t.Name}({t.Grade})")));

        // ══ ۲) Aggregate — کاهش دنباله به یک مقدار ══
        var avg = Students.Average(s => s.Grade);
        var totalScores = Students.SelectMany(s => s.Scores).Sum();   // SelectMany = flatten
        var bestName = Students.Aggregate((a, b) => a.Grade > b.Grade ? a : b).Name;
        Console.WriteLine($"\nمیانگین: {avg:F1} | مجموع همهٔ نمرات: {totalScores} | بهترین: {bestName}");

        // ══ ۳) GroupBy — دسته‌بندی ══
        Console.WriteLine("\nگروه‌بندی بر اساس شهر:");
        foreach (var g in Students.GroupBy(s => s.City))
            Console.WriteLine($"  {g.Key,-7}: {string.Join(", ", g.Select(s => s.Name))} | میانگین {g.Average(s => s.Grade):F1}");

        // ══ ۴) Join — اتصال دو دنباله ══
        var cityInfo = new[]
        {
            new { City = "تهران", Pop = 9.0 },
            new { City = "شیراز", Pop = 1.9 },
        };
        var joined = Students.Join(cityInfo,
            s => s.City,                    // outer key selector
            c => c.City,                    // inner key selector
            (s, c) => $"{s.Name} ← {c.City} ({c.Pop}M)");
        Console.WriteLine("\nJoin: " + string.Join(" | ", joined));

        // GroupJoin هم داریم — مانند LEFT JOIN با گروه‌بندی نتیجه
        var byCity = cityInfo.GroupJoin(Students, c => c.City, s => s.City, (c, ss) => new { c.City, Count = ss.Count() });
        Console.WriteLine("GroupJoin: " + string.Join(", ", byCity.Select(b => $"{b.City}={b.Count}")));

        // ══ ۵) OrderBy/ThenBy، Take/Skip، First/SingleOrDefault ══
        var rank = Students.OrderByDescending(s => s.Grade)
                           .ThenBy(s => s.Name)
                           .Take(3)
                           .Select(s => s.Name)
                           .ToArray();
        Console.WriteLine($"\nرتبه‌بندی ۳ نفر اول: {string.Join(" > ", rank)}");

        var shiraz = Students.SingleOrDefault(s => s.Name == "مینا");
        Console.WriteLine($"SingleOrDefault «مینا»: {shiraz?.Name ?? "—"} (اگر صفر یا یک مورد نباشد exception)");


        // ══ ۶) deferred execution — قلب LINQ ══
        int counter = 0;
        IEnumerable<Student> query = Students
            .Where(s => { counter++; return s.Grade > 80; })   // عبارت با شنیدنِ شمارنده
            .Select(s => s);

        Console.WriteLine("\nبعد از ساخت query (بدون اجرا): counter = " + counter);   // 0!

        _ = query.Count();      // اولین اجرا
        _ = query.Max(s => s.Grade);   // دومین اجرا — دوباره اجرا می‌شود!
        Console.WriteLine($"بعد از دو بار مصرف: counter = {counter}");   // 2×len → دام multiple enumeration

        // ══ ۷) دام multiple enumeration و راه‌حل ══
        var materialized = query.ToList();   // یک بار اجرا و cache
        counter = 0;
        _ = materialized.Count();
        _ = materialized.Max(s => s.Grade);
        Console.WriteLine($"با ToList: counter = {counter}  ← منبع فقط یک بار پیموده شد");

        // ══ ۸) immediate vs deferred — کدام عملگرها فوری‌اند؟ ══
        Console.WriteLine("""

        deferred (تا مصرف اجرا نمی‌شوند): Where, Select, Skip, Take, OrderBy, GroupBy, ...
        immediate (همان لحظه اجرا):      ToList, ToArray, ToDictionary, Count, First, Any, Sum, Max, ...

        قانون طلایی: اگر قرار است query را چند بار بخوانید → اول ToList/ToArray کنید
        """);
    }
}
