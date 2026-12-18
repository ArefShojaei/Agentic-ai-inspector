// درس ۲۲: Repository و Event Bus — Repository#128 و Event#11-13 + Job/Queue#169-170
// اجرا: dotnet run -- 22

namespace Examples;

// ── موجودیت‌ها ──
public record UserAccount(int Id, string Name);
public record Post(int Id, int AuthorId, string Title, bool Deleted = false)
{
    // SoftDelete#147: علامت‌گذاری به‌جای حذف فیزیکی
    public Post SoftDelete() => this with { Deleted = true };
}

// ── Repository#128: انتزاع دسترسی به داده ──
public interface IRepository<T, in TKey> where T : class
{
    T? Find(TKey key);
    List<T> All(Func<T, bool>? predicate = null);
    void Add(T entity);
    void Update(T entity);
    void SoftDelete(TKey key);
}

// پیاده‌سازی درون‌حافظه‌ای (در دنیای واقعی: دیتابیس)
public class MemoryPostRepository : IRepository<Post, int>
{
    private readonly Dictionary<int, Post> _store = new();
    private int _nextId = 1;

    public Post? Find(int key) => _store.GetValueOrDefault(key);
    public List<Post> All(Func<Post, bool>? predicate = null)
        => _store.Values.Where(p => !p.Deleted).Where(predicate ?? (_ => true)).ToList();
    public void Add(Post p) => _store[p.Id] = p;
    public void Update(Post p) => _store[p.Id] = p;
    public void SoftDelete(int key)
    {
        if (_store.TryGetValue(key, out var p)) _store[key] = p.SoftDelete();
    }

    public Post Create(int authorId, string title)
    {
        var post = new Post(_nextId++, authorId, title);
        _store[post.Id] = post;
        return post;
    }
}

// ── Event Bus: Event#11 + Dispatcher#12 + Observer#13 ──
public class EventBus
{
    private readonly Dictionary<string, List<Action<object>>> _listeners = new();
    public void On(string eventName, Action<object> handler)
    {
        if (!_listeners.TryGetValue(eventName, out var list))
            _listeners[eventName] = list = new();
        list.Add(handler);
    }
    public void Emit(string eventName, object payload)
    {
        Console.WriteLine($"  [bus] رویداد «{eventName}» با {payload} → dispatch");
        if (_listeners.TryGetValue(eventName, out var list))
            foreach (var h in list) h(payload);
    }
}

public static class Lesson22
{
    public static void Run()
    {
        var posts = new MemoryPostRepository();
        var bus = new EventBus();
        var jobs = new Queue<(string name, object payload)>();   // Queue#169 / Job#170

        // Observer ها: به رویدادها گوش می‌دهند
        bus.On("post.created", p => Console.WriteLine("  [نوتیف] مقاله‌ی جدید ساخته شد!"));
        bus.On("post.created", _ => jobs.Enqueue(("send-newsletter", "خبرنامه")));
        bus.On("post.deleted", _ => Console.WriteLine("  [audit] حذف نرم انجام و ثبت شد"));

        // جریان: create → event → job
        var post = posts.Create(1, "یادگیری Repository در C#");
        Console.WriteLine($"\nساخته شد: {post}");
        bus.Emit("post.created", post);

        posts.Create(1, "الگوی Event Bus");
        var visible = posts.All();
        Console.WriteLine($"\nموجودی فعال: {visible.Count} پست → {string.Join("، ", visible.Select(p => p.Title))}");

        // soft delete: داده «حذف‌شده» هنوز در store هست ولی All نمی‌دهدش
        posts.SoftDelete(2);
        bus.Emit("post.deleted", 2);
        Console.WriteLine($"بعد از soft-delete: All → {posts.All().Count} پست، ولی Find(2) → {posts.Find(2)!.Deleted}");

        // پردازش صف job ها
        Console.WriteLine($"\nپردازش {jobs.Count} job از صف:");
        while (jobs.Count > 0)
        {
            var job = jobs.Dequeue();
            Console.WriteLine($"  [worker] اجرای job «{job.name}» ... done");
        }
    }
}
