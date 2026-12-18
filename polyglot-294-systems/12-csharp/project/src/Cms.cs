// ─────────────────────────────────────────────────────────────
// Mini.Cms — Article#57, Comment#60, Like#61, Moderation#66, Slug#72,
//            Repository#128, SoftDelete#147, Event#11-13, Queue#169/Job#170, Retry#174
// namespace Mini.Cms
// ─────────────────────────────────────────────────────────────
namespace Mini.Cms;

using Mini.Core;

// ── موجودیت‌ها (record برای immutability + with-expression برای soft delete) ──
public record Article(
    int Id, int AuthorId, string Title, string Slug, string Body,
    string Status /* draft | published */, DateTime CreatedAt, bool Deleted = false)
{
    public Article SoftDelete() => this with { Deleted = true };
}

public record Comment(
    int Id, int ArticleId, int UserId, string Text,
    string Status /* pending | approved | rejected */, DateTime CreatedAt, bool Deleted = false)
{
    public Comment WithStatus(string s) => this with { Status = s };
    public Comment SoftDelete() => this with { Deleted = true };
}

public record Like(int ArticleId, int UserId, DateTime At);

// ── Slug#72: عنوان فارسی → slug امن برای URL ──
public static class Slug
{
    public static string Make(string title)
    {
        var kept = new string(title.Select(ch =>
            char.IsLetterOrDigit(ch) ? ch : '-').ToArray());
        while (kept.Contains("--")) kept = kept.Replace("--", "-");
        var result = kept.Trim('-').ToLower();
        return result.Length == 0 ? "untitled" : result;
    }
}

// ── Repository#128: انتزاع generic + SoftDelete#147 ──
public interface IRepository<T> where T : class
{
    T? Find(int id);
    List<T> All(Func<T, bool>? filter = null);      // SoftDelete خودش فیلتر می‌کند
    void Add(T entity);
    void Update(T entity);
    int Count(Func<T, bool>? filter = null);
}

public class ArticleRepository : IRepository<Article>
{
    private readonly Dictionary<int, Article> _store = new();
    public Article? Find(int id) => _store.GetValueOrDefault(id);
    public List<Article> All(Func<Article, bool>? filter = null)
        => _store.Values.Where(a => !a.Deleted).Where(filter ?? (_ => true))
                        .OrderByDescending(a => a.CreatedAt).ToList();
    public void Add(Article a) => _store[a.Id] = a;
    public void Update(Article a) => _store[a.Id] = a;
    public int Count(Func<Article, bool>? filter = null) => All(filter).Count;
    public int NextId() => _store.Keys.Count == 0 ? 1 : _store.Keys.Max() + 1;
    public void SoftDelete(int id) { if (_store.TryGetValue(id, out var a)) _store[id] = a.SoftDelete(); }
}

public class CommentRepository : IRepository<Comment>
{
    private readonly Dictionary<int, Comment> _store = new();
    public Comment? Find(int id) => _store.GetValueOrDefault(id);
    public List<Comment> All(Func<Comment, bool>? filter = null)
        => _store.Values.Where(c => !c.Deleted).Where(filter ?? (_ => true))
                        .OrderBy(c => c.Id).ToList();
    public void Add(Comment c) => _store[c.Id] = c;
    public void Update(Comment c) => _store[c.Id] = c;
    public int Count(Func<Comment, bool>? filter = null) => All(filter).Count;
    public int NextId() => _store.Keys.Count == 0 ? 1 : _store.Keys.Max() + 1;
    public void SoftDelete(int id) { if (_store.TryGetValue(id, out var c)) _store[id] = c.SoftDelete(); }
}

// ── Event Bus: Event#11 + Dispatcher#12 + Observer#13 ──
public class EventBus
{
    private readonly Dictionary<string, List<Action<object>>> _listeners = new();
    private readonly List<(string name, object payload)> _dispatched = new();

    public void On(string name, Action<object> handler)
    {
        if (!_listeners.TryGetValue(name, out var list)) _listeners[name] = list = new();
        list.Add(handler);
    }

    public void Emit(string name, object payload)
    {
        _dispatched.Add((name, payload));
        if (_listeners.TryGetValue(name, out var list))
            foreach (var h in list) h(payload);
    }

    public IReadOnlyList<(string name, object payload)> DispatchedLog => _dispatched;
}

// ── Queue#169 + Job#170 + Retry#174 ──
public class JobQueue
{
    public record Job(string Name, object Payload, int Attempts = 0);

    private readonly Queue<Job> _jobs = new();
    private readonly Random _rng = new(7);   // seed ثابت برای دموی تکرارپذیر
    private readonly List<string> _processed = new();

    public void Enqueue(string name, object payload) => _jobs.Enqueue(new Job(name, payload));

    public void WorkAll(Action<string> log)
    {
        while (_jobs.Count > 0)
        {
            var job = _jobs.Dequeue();
            job = job with { Attempts = job.Attempts + 1 };
            // شبیه‌سازی خطای گذرا: هر جاب با ۳۰٪ شانس اول شکست می‌خورد → retry
            if (_rng.Next(100) < 30 && job.Attempts < 3)
            {
                log($"job «{job.Name}» شکست خورد (تلاش {job.Attempts}) → دوباره در صف (Retry#174)");
                _jobs.Enqueue(job with { Attempts = job.Attempts });
                continue;
            }
            log($"job «{job.Name}» اجرا شد (تلاش {job.Attempts}) ✓");
            _processed.Add(job.Name);
        }
    }

    public IReadOnlyList<string> Processed => _processed;
}

// ── سرویس CMS: Article/Comment/Like/Moderation ──
public class CmsService(ArticleRepository articles, CommentRepository comments, JobQueue jobs, EventBus events)
{
    private readonly List<Like> _likes = new();

    public Article CreateArticle(int authorId, string title, string body)
    {
        new Validator().Require("title", title).Min("title", title, 3)
                       .Require("body", body).Min("body", body, 10).ThrowIfInvalid();
        var article = new Article(articles.NextId(), authorId, title, Slug.Make(title), body, "draft", DateTime.UtcNow);
        articles.Add(article);
        events.Emit("article.created", article);
        jobs.Enqueue("notify-followers", $"article:{article.Id}");
        return article;
    }

    public Article Publish(int articleId)
    {
        var a = articles.Find(articleId) ?? throw new HttpException(404, "مقاله یافت نشد");
        a = a with { Status = "published" };
        articles.Update(a);
        events.Emit("article.published", a);
        return a;
    }

    public Article UpdateArticle(int articleId, string title, string body)
    {
        var a = articles.Find(articleId) ?? throw new HttpException(404, "مقاله یافت نشد");
        new Validator().Require("title", title).Min("title", title, 3).ThrowIfInvalid();
        a = a with { Title = title, Body = body, Slug = Slug.Make(title) };
        articles.Update(a);
        events.Emit("article.updated", a);
        return a;
    }

    public void DeleteArticle(int articleId)
    {
        if (articles.Find(articleId) is not { } a) throw new HttpException(404, "مقاله یافت نشد");
        articles.SoftDelete(articleId);          // SoftDelete#147
        events.Emit("article.deleted", a);
        jobs.Enqueue("purge-cache", $"article:{articleId}");
    }

    public Comment AddComment(int articleId, int userId, string text)
    {
        new Validator().Require("text", text).Min("text", text, 3).ThrowIfInvalid();
        if (articles.Find(articleId) is not { Status: "published" })
            throw new HttpException(422, "comment: فقط روی مقاله‌ی منتشرشده می‌توان دیدگاه نوشت");
        var comment = new Comment(comments.NextId(), articleId, userId, text, "pending", DateTime.UtcNow);
        comments.Add(comment);
        events.Emit("comment.created", comment);
        jobs.Enqueue("spam-check", $"comment:{comment.Id}");
        return comment;
    }

    // Moderation#66 — فقط admin (checked در controller با Permission)
    public Comment Moderate(int commentId, string decision)
    {
        var c = comments.Find(commentId) ?? throw new HttpException(404, "دیدگاه یافت نشد");
        var status = decision switch
        {
            "approve" => "approved",
            "reject" => "rejected",
            _ => throw new HttpException(422, "decision: باید approve یا reject باشد"),
        };
        c = c.WithStatus(status);
        comments.Update(c);
        events.Emit("comment.moderated", c);
        return c;
    }

    public bool ToggleLike(int articleId, int userId)
    {
        if (articles.Find(articleId) is null) throw new HttpException(404, "مقاله یافت نشد");
        var existing = _likes.FirstOrDefault(l => l.ArticleId == articleId && l.UserId == userId);
        if (existing != null) { _likes.Remove(existing); events.Emit("like.removed", existing); return false; }
        var like = new Like(articleId, userId, DateTime.UtcNow);
        _likes.Add(like);
        events.Emit("like.added", like);
        return true;
    }

    public int LikeCount(int articleId) => _likes.Count(l => l.ArticleId == articleId);

    // ── کوئری‌های LINQ برای داشبورد ──
    public object Dashboard()
    {
        var published = articles.All(a => a.Status == "published");
        var byAuthor = articles.All().GroupBy(a => a.AuthorId)
            .Select(g => new { AuthorId = g.Key, Articles = g.Count() })
            .OrderByDescending(x => x.Articles).ToList();
        return new
        {
            TotalArticles = articles.Count(),
            Published = published.Count,
            Drafts = articles.Count(a => a.Status == "draft"),
            TotalComments = comments.Count(),
            PendingComments = comments.Count(c => c.Status == "pending"),
            TotalLikes = _likes.Count,
            TopAuthors = byAuthor,
        };
    }
}
