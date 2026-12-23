// Commands/Repl.cs — حلقهٔ تعاملی برنامه (REPL): خواندن دستور، اجرا، ذخیره

using NotesApp.Models;
using NotesApp.Services;

namespace NotesApp.Commands;

/// <summary>
/// Read-Eval-Print Loop — لایهٔ presentation. فقط I/O با کاربر؛ منطق در NoteStore.
/// الگوی command dispatcher با switch expression روی ورودی کاربر.
/// </summary>
public class Repl(NoteStore store)
{
    public async Task RunAsync()
    {
        await store.LoadAsync();
        Console.OutputEncoding = System.Text.Encoding.UTF8;

        PrintHelp(store);

        while (true)
        {
            Console.Write("\nnotes> ");
            var line = Console.ReadLine();
            if (line is null) break;                    // EOF (Ctrl+D)

            var parts = Split(line);
            if (parts.Length == 0) continue;

            // command dispatch — switch expression روی رشتهٔ دستور
            var keepRunning = parts[0].ToLowerInvariant() switch
            {
                "help" or "h" or "?"  => ShowHelp(),
                "list" or "ls"        => List(store, parts),
                "add"                 => await Add(store),
                "edit"                => await Edit(store),
                "pin"                 => await Pin(store),
                "del"                 => await Delete(store),
                "find"                => Find(store, parts),
                "tag"                 => Tag(store, parts),
                "stats"               => ShowStats(store),
                "exit" or "quit" or "q" => false,
                _                     => Unknown(parts[0]),
            };

            if (!keepRunning) break;
        }

        // خروج — ذخیرهٔ نهایی
        await store.SaveAsync();
        Console.WriteLine("💾 ذخیره شد. خداحافظ!");
    }

    // ── handlers (هرکدام bool برمی‌گردانند: ادامهٔ REPL؟) ──

    static bool ShowHelp() { PrintHelp(null!); return true; }

    static bool List(NoteStore store, string[] parts)
    {
        if (store.Notes.Count == 0)
        {
            Console.WriteLine("لیست خالی است — با «add» اولین یادداشت را بسازید.");
            return true;
        }

        // اگر آرگومان tag: داشت → فیلتر تگ؛ وگرنه همه (پین‌شده‌ها اول)
        IEnumerable<Note> notes = parts.Length > 1
            ? store.ByTag(parts[1])
            : store.Notes.OrderByDescending(n => n.Pinned).ThenByDescending(n => n.UpdatedAt);

        Console.WriteLine();
        foreach (var n in notes)
            Console.WriteLine("  " + n.Summary());
        return true;
    }

    static async Task<bool> Add(NoteStore store)
    {
        var (title, body, tags) = ReadNoteInput();
        if (title is null) return true;

        var note = store.Add(title, body, tags);
        await store.SaveAsync();                        // ذخیرهٔ فوری پس از هر تغییر
        Console.WriteLine($"✅ یادداشت #{note.Id} ساخته شد.");
        return true;
    }

    static async Task<bool> Edit(NoteStore store)
    {
        if (!TryReadId(store, out var id)) return true;

        var current = store.Find(id)!;
        Console.WriteLine($"عنوان فعلی: {current.Title}  (Enter = بدون تغییر)");
        Console.Write("عنوان جدید: ");
        var title = ReadNonEmpty(optional: true);
        Console.Write("متن جدید (Enter = بدون تغییر): ");
        var body = Console.ReadLine();

        var updated = store.Update(id, title, body);
        if (updated is not null)
        {
            await store.SaveAsync();
            Console.WriteLine($"✏️ یادداشت #{id} به‌روزرسانی شد.");
        }
        return true;
    }

    static async Task<bool> Pin(NoteStore store)
    {
        if (!TryReadId(store, out var id)) return true;

        var note = store.TogglePin(id);
        if (note is null)
        {
            Console.WriteLine("❌ پیدا نشد.");
            return true;
        }
        await store.SaveAsync();
        Console.WriteLine(note.Pinned ? $"📌 یادداشت #{id} پین شد." : $"📌 یادداشت #{id} از پین خارج شد.");
        return true;
    }

    static async Task<bool> Delete(NoteStore store)
    {
        if (!TryReadId(store, out var id)) return true;

        if (store.Remove(id))
        {
            await store.SaveAsync();
            Console.WriteLine($"🗑 یادداشت #{id} حذف شد.");
        }
        else
        {
            Console.WriteLine("❌ پیدا نشد.");
        }
        return true;
    }

    static bool Find(NoteStore store, string[] parts)
    {
        if (parts.Length < 2)
        {
            Console.WriteLine("استفاده: find <عبارت>");
            return true;
        }
        var term = string.Join(' ', parts[1..]);
        var results = store.Search(term);
        Console.WriteLine(results.Count == 0
            ? "چیزی پیدا نشد."
            : $"{results.Count} نتیجه:");
        foreach (var n in results)
            Console.WriteLine("  " + n.Summary());
        return true;
    }

    static bool Tag(NoteStore store, string[] parts)
    {
        if (parts.Length < 2)
        {
            Console.WriteLine("استفاده: tag <نام-تگ>   (فهرست یادداشت‌های آن تگ)");
            return true;
        }
        var notes = store.ByTag(parts[1]);
        Console.WriteLine(notes.Count == 0 ? "این تگ جایی استفاده نشده." : $"{notes.Count} یادداشت:");
        foreach (var n in notes)
            Console.WriteLine("  " + n.Summary());
        return true;
    }

    static bool ShowStats(NoteStore store)
    {
        Console.WriteLine("📊 " + store.Stats());
        return true;
    }

    static bool Unknown(string cmd)
    {
        Console.WriteLine($"دستور ناشناخته: «{cmd}» — برای راهنما help بزنید.");
        return true;
    }

    // ── ابزارهای ورودی ──

    static (string? Title, string Body, List<string> Tags) ReadNoteInput()
    {
        Console.Write("عنوان: ");
        var title = ReadNonEmpty();
        if (title is null)
        {
            Console.WriteLine("❌ عنوان خالی — لغو شد.");
            return (null, "", []);
        }

        Console.Write("متن: ");
        var body = Console.ReadLine() ?? "";

        Console.Write("تگ‌ها (با کاما، خالی مجاز): ");
        var tags = (Console.ReadLine() ?? "")
            .Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries)
            .Distinct(StringComparer.OrdinalIgnoreCase)
            .ToList();

        return (title, body, tags);
    }

    static bool TryReadId(NoteStore store, out int id)
    {
        id = 0;
        Console.Write("شناسه (#id): ");
        var s = Console.ReadLine();
        // الگوی try-parse — خطای ورودی، استثنا نیست
        if (!int.TryParse(s, out id))
        {
            Console.WriteLine("❌ شناسه عددی نیست.");
            return false;
        }
        return true;
    }

    static string? ReadNonEmpty(bool optional = false)
    {
        var s = Console.ReadLine();
        if (string.IsNullOrWhiteSpace(s)) return optional ? null : null;
        return s.Trim();
    }

    static string[] Split(string line) =>
        line.Split(' ', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries);

    static void PrintHelp(NoteStore _)
    {
        Console.WriteLine("""
        🗒 دفترچهٔ یادداشت C# — دستور‌ها:
          list [تگ]    فهرست یادداشت‌ها (با فیلتر تگ اختیاری)
          add          یادداشت جدید
          edit         ویرایش یادداشت با id
          pin          پین/آزادسازی یادداشت
          del          حذف یادداشت
          find <عبارت>  جست‌وجو در عنوان/متن/تگ
          tag <نام>     یادداشت‌های یک تگ
          stats        آمار کلی
          help         همین راهنما
          exit         خروج و ذخیره
        """);
    }
}
