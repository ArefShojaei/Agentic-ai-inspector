// Models/Note.cs — مدل دادهٔ یادداشت: record + NRT + System.Text.Json attributes

using System.Text.Json.Serialization;

namespace NotesApp.Models;

/// <summary>
/// یادداشت — record چون «داده» است: برابریِ مقدار، with-expression و
/// immutability برای مدیریت امنِ مجموعه. Id توسط NoteStore تولید می‌شود.
/// </summary>
public record Note
{
    [JsonPropertyName("id")]
    public int Id { get; init; }

    [JsonPropertyName("title")]
    public string Title { get; init; } = string.Empty;

    [JsonPropertyName("body")]
    public string Body { get; init; } = string.Empty;

    [JsonPropertyName("tags")]
    public List<string> Tags { get; init; } = [];

    [JsonPropertyName("pinned")]
    public bool Pinned { get; init; }

    [JsonPropertyName("createdAt")]
    public DateTime CreatedAt { get; init; } = DateTime.Now;

    [JsonPropertyName("updatedAt")]
    public DateTime UpdatedAt { get; init; } = DateTime.Now;

    // خلاصهٔ یک‌خطی برای لیست‌ها (expression-bodied member)
    public string Summary() =>
        $"#{Id,-3} {(Pinned ? "📌" : "  ")} {Trim(Title),-24} [{string.Join(",", Tags)}] {UpdatedAt:yyyy/MM/dd HH:mm}";

    private static string Trim(string s) => s.Length <= 24 ? s : s[..23] + "…";
}
