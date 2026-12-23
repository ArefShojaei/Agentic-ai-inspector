// BlogApp/Models.cs — مدل‌های دموی بلاگ + validation دستی + seed

using System.Text.Json.Serialization;

namespace SharpServe.BlogApp;

/// <summary>پست بلاگ — record با JSON attributes.</summary>
public record Post
{
    [JsonPropertyName("id")] public int Id { get; init; }
    [JsonPropertyName("title")] public string Title { get; init; } = "";
    [JsonPropertyName("slug")] public string Slug { get; init; } = "";
    [JsonPropertyName("body")] public string Body { get; init; } = "";
    [JsonPropertyName("author")] public string Author { get; init; } = "";
    [JsonPropertyName("tags")] public List<string> Tags { get; init; } = [];
    [JsonPropertyName("publishedAt")] public DateTime PublishedAt { get; init; } = DateTime.Now;

    [JsonIgnore]
    public string Excerpt => Body.Length <= 90 ? Body : Body[..89] + "…";
}

/// <summary>مدل ورودیِ POST — قبل از ساخت Post اعتبارسنجی می‌شود.</summary>
public record CreatePostInput(string Title, string Body, string Author, List<string>? Tags);

/// <summary>
/// validation دستی (بدون DataAnnotation — آن را در پروژهٔ ۳ با attribute می‌بینید).
/// الگو: لیست خطاها برمی‌گردد، نه exception — فصل ۹ (خطای «منتظَر»).
/// </summary>
public static class Validator
{
    public static List<string> Validate(CreatePostInput input)
    {
        var errors = new List<string>();

        if (string.IsNullOrWhiteSpace(input.Title))
            errors.Add("title الزامی است");
        else if (input.Title.Length > 80)
            errors.Add("title حداکثر ۸۰ کاراکتر");

        if (string.IsNullOrWhiteSpace(input.Body))
            errors.Add("body الزامی است");

        if (string.IsNullOrWhiteSpace(input.Author))
            errors.Add("author الزامی است");
        else if (input.Author.Length > 40)
            errors.Add("author حداکثر ۴۰ کاراکتر");

        if (input.Tags is { Count: > 5 })
            errors.Add("حداکثر ۵ تگ مجاز است");

        return errors;
    }

    public static string Slugify(string title)
    {
        // فقط برای انگلیسی؛ فارسی را نرمال می‌گذارد و جدا می‌کند
        var slug = title.Trim().ToLowerInvariant().Replace(' ', '-');
        var clean = new string(slug.Where(char.IsLetterOrDigit).Select(c => char.IsLetterOrDigit(c) ? c : '-').ToArray());
        while (clean.Contains("--")) clean = clean.Replace("--", "-");
        return clean.Trim('-');
    }
}

/// <summary>«دیتابیس» درون‌حافظه‌ای با چند پست آماده.</summary>
public static class Db
{
    public static List<Post> Posts { get; } =
    [
        new() { Id = 1, Title = "C# 12 چه آورد؟", Slug = "csharp-12",
                Body = "primary constructor، collection expression و alias های هر-نوع مهم‌ترین ویژگی‌های C# 12 هستند. در این پست نگاهی کوتاه به هر یک می‌اندازیم و می‌بینیم چطور کد روزمره را ساده‌تر می‌کنند.",
                Author = "سارا", Tags = ["csharp", "net8"], PublishedAt = new(2024, 1, 15) },
        new() { Id = 2, Title = "async/await در عمق", Slug = "async-deep-dive",
                Body = "Task فقط یک قول است؛ await یک state machine می‌سازد و thread را آزاد می‌کند. در این مقاله SynchronizationContext و دام‌های رایج مثل deadlock و fire-and-forget را بررسی می‌کنیم.",
                Author = "امیر", Tags = ["async", "csharp"], PublishedAt = new(2024, 2, 2) },
        new() { Id = 3, Title = "GC generational چگونه کار می‌کند؟", Slug = "how-gc-works",
                Body = "فرضیهٔ ساده: اکثر اشیاء جوان می‌میرند. نسل ۰ ارزان است، نسل ۲ گران. LOH برای اشیاء بزرگ. در این پست با مثال‌های GetGCMemoryInfo عمیق می‌شویم.",
                Author = "نگار", Tags = ["memory", "gc"], PublishedAt = new(2024, 3, 10) },
    ];

    private static int _next = 4;

    public static Post Add(string title, string body, string author, List<string>? tags)
    {
        var post = new Post
        {
            Id = _next++,
            Title = title,
            Slug = Validator.Slugify(title),
            Body = body,
            Author = author,
            Tags = tags ?? [],
        };
        Posts.Insert(0, post);           // جدیدترین اول
        return post;
    }
}
