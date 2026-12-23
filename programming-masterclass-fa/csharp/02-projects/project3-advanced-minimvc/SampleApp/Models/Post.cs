// SampleApp/Models/Post.cs — مدل با validation attributes + سرویس دیتابیسِ ثبت‌شده در DI

using MiniMvc.Framework;

namespace MiniMvc.SampleApp.Models;

/// <summary>پست بلاگ — validation با attribute ها (شبیه DataAnnotations).</summary>
public class Post
{
    public int Id { get; set; }

    [Required("عنوان الزامی است")]
    [MinLength(3, "عنوان حداقل ۳ کاراکتر")]
    [MaxLength(80, "عنوان حداکثر ۸۰ کاراکتر")]
    public string Title { get; set; } = "";

    [Required]
    [MaxLength(500)]
    public string Body { get; set; } = "";

    [Required("نویسنده الزامی است")]
    [MaxLength(40)]
    public string Author { get; set; } = "";

    [MaxLength(5, "حداکثر ۵ تگ")]
    public List<string> Tags { get; set; } = [];

    public DateTime PublishedAt { get; set; } = DateTime.Now;

    public string Excerpt => Body.Length <= 80 ? Body : Body[..79] + "…";
}

/// <summary>ورودی ساخت پست از API (JSON body) — با validate.</summary>
public class CreatePostRequest
{
    [Required]
    [MinLength(3)]
    [MaxLength(80)]
    public string Title { get; set; } = "";

    [Required]
    public string Body { get; set; } = "";

    [Required]
    public string Author { get; set; } = "";

    public List<string>? Tags { get; set; }
}

// ═══ سرویس دیتابیس — در DI به‌عنوان Singleton ثبت می‌شود (constructor injection) ═══

/// <summary>مخزن پست‌ها — singleton چون state درون‌حافظه‌ای دارد.</summary>
public class PostRepository(ILogger logger)
{
    // وابستگیِ تزریق‌شده در constructor — ILogger transient است؛ در singleton capture می‌شود
    private readonly ILogger _logger = logger;
    private readonly List<Post> _posts = [];
    private int _nextId = 1;

    public event Action<Post>? PostAdded;     // الگوی observer — event (فصل ۱۱)

    public IReadOnlyList<Post> All => _posts.OrderByDescending(p => p.PublishedAt).ToList();

    public Post? Find(int id) => _posts.FirstOrDefault(p => p.Id == id);

    public Post Add(string title, string body, string author, List<string>? tags)
    {
        var post = new Post
        {
            Id = _nextId++,
            Title = title,
            Body = body,
            Author = author,
            Tags = tags ?? [],
        };
        _posts.Add(post);
        _logger.Log($"PostRepository: پست «{title}» اضافه شد (#{post.Id})");
        PostAdded?.Invoke(post);       // اطلاع به مشترک‌ها
        return post;
    }

    public bool Remove(int id)
    {
        var removed = _posts.RemoveAll(p => p.Id == id);
        if (removed > 0) _logger.Log($"PostRepository: پست #{id} حذف شد");
        return removed > 0;
    }

    public void Seed()
    {
        Add("به MiniMVC خوش آمدید", "این برنامه روی یک فریم‌ورک MVC دست‌ساز اجرا می‌شود: attribute routing با reflection، model binding، validation، ViewEngine اختصاصی و DI container — همه در همین پروژه.", "تیم MiniMVC", ["intro", "mvc"]);
        Add("چطور کار می‌کند؟", "هر متد controller با [HttpGet(\"...\")] علامت خورده؛ فریم‌ورک با reflection همه را کشف می‌کند، مسیر را با regex تطبیق می‌دهد، پارامترها را bind می‌کند و نتیجه را رندر/serialize می‌کند.", "تیم MiniMVC", ["routing", "reflection"]);
        Add("async همه‌جا", "حلقهٔ سرور، خواندن body و اکشن‌ها همه async اند؛ CancellationToken هم تا پایین پاس داده می‌شود.", "تیم MiniMVC", ["async"]);
    }
}

/// <summary>سرویس لاگ ساده — در DI به‌عنوان transient.</summary>
public interface ILogger
{
    void Log(string message);
}

public class ConsoleLogger : ILogger
{
    public void Log(string message) => Console.WriteLine($"   [log] {message}");
}
