// Program.cs — نقطهٔ ورود: حالت عادی REPL یا حالت self-test

using NotesApp.Commands;
using NotesApp.Services;

// top-level statements — فقط یک فایل در هر پروژه
if (args.Length > 0 && args[0] == "test")
{
    // حالت تست: بدون تعامل با کاربر، صحت منطق NoteStore را می‌سنجد
    return SelfTest.RunAll() ? 0 : 1;
}

var path = args.Length > 0 && args[0] == "--file"
    ? args[1]
    : Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.UserProfile), ".notesapp.json");

var store = new NoteStore(path);
var repl = new Repl(store);
await repl.RunAsync();
return 0;

// ═══ Self-test — تست سادهٔ بدون فریم‌ورک (در پروژهٔ واقعی xUnit نصب کنید) ═══
// الگو: AAA (Arrange-Act-Assert) با فایل موقتی
static class SelfTest
{
    public static bool RunAll()
    {
        var tmp = Path.Combine(Path.GetTempPath(), $"notes-test-{Guid.NewGuid():N}.json");
        int passed = 0, failed = 0;

        void Check(string name, bool ok)
        {
            if (ok) { passed++; Console.WriteLine($"  ✓ {name}"); }
            else    { failed++; Console.WriteLine($"  ✗ {name}"); }
        }

        try
        {
            // Arrange
            var store = new NoteStore(tmp);

            // Act
            var n1 = store.Add("خرید", "شیر و نان", ["کارها", "خانه"]);
            var n2 = store.Add(" meeting", "sync با تیم", ["کار", "Work"]);   // Work برای تست case-insensitive
            store.Add("ایده", "web server ساده بنویس", ["پروژه"]);
            store.TogglePin(n1.Id);
            store.Update(n2.Id, title: "جلسه", body: "sync با تیم — هفتگی");

            store.SaveAsync().GetAwaiter().GetResult();

            // Assert — خواندن دوباره از دیسک (roundtrip)
            var fresh = new NoteStore(tmp);
            fresh.LoadAsync().GetAwaiter().GetResult();

            Check("roundtrip: ۳ یادداشت ذخیره/بارگذاری شد", fresh.Notes.Count == 3);
            Check("idهای پیوسته", fresh.Notes.Select(n => n.Id).SequenceEqual([1, 2, 3]));
            Check("پین ذخیره شد", fresh.Find(n1.Id)!.Pinned);
            Check("ویرایش با with ذخیره شد", fresh.Find(n2.Id)!.Title == "جلسه");
            Check("تگ‌ها roundtrip شدند", fresh.Find(n1.Id)!.Tags.Count == 2);

            // جست‌وجو
            var results = fresh.Search("جلسه");
            Check("search: عبارت فارسی پیدا شد", results.Count == 1 && results[0].Id == n2.Id);
            Check("search: پین‌شده اول می‌آید", fresh.Search("").First().Pinned);

            // تگ
            Check("tag filter: «کار» فقط یادداشت جلسه", fresh.ByTag("کار").Count == 1);
            Check("tag filter: case-insensitive (WORK)", fresh.ByTag("WORK").Count == 1);
            Check("tag filter: تگ ناموجود", fresh.ByTag("غیرموجود").Count == 0);

            // حذف
            Check("delete", fresh.Remove(n1.Id) && fresh.Notes.Count == 2);
            Check("delete دوباره → false", fresh.Remove(n1.Id) is false);

            // آمار
            Console.WriteLine("  " + fresh.Stats());
            Check("stats بعد از حذف ۲ یادداشت", fresh.Stats().Contains("2 یادداشت"));
        }
        finally
        {
            if (File.Exists(tmp)) File.Delete(tmp);    // cleanup
        }

        Console.WriteLine($"\nنتیجه: {passed} پاس / {failed} خطا");
        return failed == 0;
    }
}
