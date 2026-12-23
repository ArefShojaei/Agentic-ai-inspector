// Ch04Strings.cs — فصل ۴: رشته‌ها — immutability، interpolation، StringBuilder، culture

using System;
using System.Globalization;
using System.Text;

namespace Examples;

public static class Ch04Strings
{
    public static void Run()
    {
        // ══ ۱) immutability: هر «تغییر» یعنی شیء جدید ══
        string s = "سلام";
        s += " دنیا";               // + دو رشته → رشتهٔ جدید روی heap؛ شیء قبلی سرِ راه GC
        Console.WriteLine(s);
        Console.WriteLine($"طول رشته: {s.Length} — Length تعداد char (UTF-16 code unit) است");

        // حلقهٔ خطرناک: هر + یک allocation — O(n²) برای n الحاق
        var watch = System.Diagnostics.Stopwatch.StartNew();
        string bad = "";
        for (int i = 0; i < 5_000; i++) bad += "x";
        watch.Stop();
        Console.WriteLine($"\nstring += ۵۰۰۰ بار: {bad.Length} کاراکتر در {watch.ElapsedTicks} ticks");

        // روش درست: StringBuilder با بافر داخلی (doubling strategy)
        watch.Restart();
        var sb = new StringBuilder();
        for (int i = 0; i < 5_000; i++) sb.Append('x');
        string good = sb.ToString();
        watch.Stop();
        Console.WriteLine($"StringBuilder ۵۰۰۰ بار: {good.Length} کاراکتر در {watch.ElapsedTicks} ticks");

        // ══ ۲) interpolation های پیشرفته ══
        var user = new { Name = "سارا", Score = 91.4567, Date = new DateTime(2024, 5, 17) };

        Console.WriteLine($"\nفرمت عدد: {user.Score:F1}");                       // alignment/format specifier
        Console.WriteLine($"فرمت پول: {12345678.9:C0}");                           // currency — culture-dependent!
        Console.WriteLine($"هم‌ترازی  : [{user.Name,10}] [{user.Score,-10:F1}]");  // ,10 راست‌چین ، -10 چپ‌چین

        // raw string literal (C# 11) — بدون escape برای JSON/HTML/مسیر ویندوز
        var json = """
            {
              "name": "سارا",
              "path": "C:\temp\new"
            }
            """;
        Console.WriteLine($"\nraw string:\n{json}");

        // interpolation داخل raw string با """...{expr}..."""
        var label = $$"""
            گزارش: {{user.Name}} — {{user.Score:F0}} امتیاز
            """;
        Console.WriteLine(label);

        // ══ ۳) عملیات پرکاربرد ══
        string text = "  C# Programming  ";
        Console.WriteLine($"\nTrim    : «{text.Trim()}»");
        Console.WriteLine($"Split   : «{text.Trim().Split(' ', 2)[1]}»");   // با count=2 حداکثر ۲ قطعه
        Console.WriteLine($"Contains: {text.Contains("C#", StringComparison.Ordinal)}");
        Console.WriteLine($"Ordinal مقایسه: {"FILE" == "file"} / {string.Equals("FILE", "file", StringComparison.OrdinalIgnoreCase)}");

        // ══ ۴) culture — ریشهٔ باگ‌های ظریف ══
        var fa = CultureInfo.GetCultureInfo("fa-IR");
        var invariant = CultureInfo.InvariantCulture;
        double d = 1234.56;
        Console.WriteLine($"\nfa-IR     : {d.ToString("N2", fa)}");     // جداکنندهٔ فارسی
        Console.WriteLine($"Invariant : {d.ToString("N2", invariant)}");

        // parse وابسته به culture — همیشه culture را صریح بدهید
        string persianNum = "1234/56"; // نکته: در fa culture جداکنندهٔ اعشار «/» است
        Console.WriteLine($"Parse با fa: {double.TryParse(persianNum, NumberStyles.Float, fa, out var parsed)} → {parsed}");

        // PersianCalendar — تاریخ شمسی بدون کتابخانهٔ خارجی
        var pc = new PersianCalendar();
        var now = DateTime.Now;
        Console.WriteLine($"\nتاریخ شمسی: {pc.GetYear(now)}/{pc.GetMonth(now):D2}/{pc.GetDayOfMonth(now):D2}");

        // ══ ۵) string.Create و string.Concat/Join ══
        Console.WriteLine($"\nstring.Join: {string.Join(" | ", 1, 2, 3)}");
        Console.WriteLine($"string.Create: {string.Create(5, 12345, static (span, val) => val.ToString().AsSpan().CopyTo(span))}");

        Console.WriteLine("\n«رشته‌ها immutable اند؛ برای تغییرهای زیاد همیشه StringBuilder»");
    }
}
