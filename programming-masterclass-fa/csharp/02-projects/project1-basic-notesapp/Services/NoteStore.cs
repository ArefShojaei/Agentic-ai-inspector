// Services/NoteStore.cs — مغز برنامه: نگهداری یادداشت‌ها با LINQ + async JSON persistence

using System.Text.Json;
using System.Text.Json.Serialization;
using NotesApp.Models;

namespace NotesApp.Services;

/// <summary>
/// انبار یادداشت‌ها — همهٔ منطق دامنه (add/edit/pin/search/tag) اینجاست.
/// ذخیره‌سازی با System.Text.Json و async file I/O انجام می‌شود.
/// </summary>
public class NoteStore
{
    private static readonly JsonSerializerOptions JsonOpts = new()
    {
        WriteIndented = true,                                   // فایل خوانا برای انسان
        DefaultIgnoreCondition = JsonIgnoreCondition.WhenWritingDefault,
    };

    private readonly string _path;
    private readonly List<Note> _notes = [];
    private int _nextId = 1;

    public NoteStore(string path)
    {
        _path = path;
    }

    public IReadOnlyList<Note> Notes => _notes;

    // ── بارگذاری اولیه (async) ──
    public async Task LoadAsync()
    {
        if (!File.Exists(_path)) return;

        await using var stream = File.OpenRead(_path);          // async I/O — thread آزاد
        var loaded = await JsonSerializer.DeserializeAsync<List<Note>>(stream, JsonOpts);
        if (loaded is null) return;

        _notes.Clear();
        _notes.AddRange(loaded);
        _nextId = _notes.Count == 0 ? 1 : _notes.Max(n => n.Id) + 1;
    }

    // ── ذخیره (atomic-ish: write to temp then move) ──
    public async Task SaveAsync()
    {
        var tmp = _path + ".tmp";
        await using (var stream = File.Create(tmp))
        {
            await JsonSerializer.SerializeAsync(stream, _notes, JsonOpts);
        }
        File.Move(tmp, _path, overwrite: true);                  // atomic replace در لینوکس
    }

    // ── عملیات CRUD ──
    public Note Add(string title, string body, List<string>? tags = null)
    {
        var note = new Note
        {
            Id = _nextId++,
            Title = title,
            Body = body,
            Tags = tags ?? [],
            CreatedAt = DateTime.Now,
            UpdatedAt = DateTime.Now,
        };
        _notes.Add(note);
        return note;
    }

    /// <summary>ویرایش با with-expression (non-destructive copy) — کد مدرن record.</summary>
    public Note? Update(int id, string? title = null, string? body = null)
    {
        var note = Find(id);
        if (note is null) return null;

        var updated = note with
        {
            Title = title ?? note.Title,
            Body = body ?? note.Body,
            UpdatedAt = DateTime.Now,
        };
        var idx = _notes.FindIndex(n => n.Id == id);
        _notes[idx] = updated;
        return updated;
    }

    public Note? TogglePin(int id)
    {
        var note = Find(id);
        if (note is null) return null;

        var updated = note with { Pinned = !note.Pinned, UpdatedAt = DateTime.Now };
        var idx = _notes.FindIndex(n => n.Id == id);
        _notes[idx] = updated;
        return updated;
    }

    public bool Remove(int id)
    {
        var removed = _notes.RemoveAll(n => n.Id == id);
        return removed > 0;
    }

    public Note? Find(int id) => _notes.FirstOrDefault(n => n.Id == id);

    // ── جست‌وجو/گروه‌بندی با LINQ ──
    public List<Note> Search(string term)
    {
        // جست‌وجو در عنوان + متن + تگ‌ها؛ مرتب‌سازی: پین‌شده‌ها اول، بعد تاریخ
        return _notes
            .Where(n => n.Title.Contains(term, StringComparison.OrdinalIgnoreCase)
                     || n.Body.Contains(term, StringComparison.OrdinalIgnoreCase)
                     || n.Tags.Any(t => t.Contains(term, StringComparison.OrdinalIgnoreCase)))
            .OrderByDescending(n => n.Pinned)
            .ThenByDescending(n => n.UpdatedAt)
            .ToList();
    }

    public List<Note> ByTag(string tag)
    {
        return _notes
            .Where(n => n.Tags.Contains(tag, StringComparer.OrdinalIgnoreCase))
            .OrderByDescending(n => n.UpdatedAt)
            .ToList();
    }

    /// <summary>آمار سریع با LINQ aggregate — برای نمایش در REPL.</summary>
    public string Stats()
    {
        if (_notes.Count == 0) return "هیچ یادداشتی ندارید.";

        var pinned = _notes.Count(n => n.Pinned);
        var tags = _notes.SelectMany(n => n.Tags)
                         .Distinct(StringComparer.OrdinalIgnoreCase)
                         .Order()
                         .ToList();
        var oldest = _notes.Min(n => n.CreatedAt);

        return $"مجموع: {_notes.Count} یادداشت | پین‌شده: {pinned} | تگ‌ها: {(tags.Count == 0 ? "—" : string.Join(", ", tags))} | قدیمی‌ترین: {oldest:yyyy/MM/dd}";
    }
}
