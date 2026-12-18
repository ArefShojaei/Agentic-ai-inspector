// درس ۱۳: generics و constraint ها
// generic = کدِ مستقل از نوع: یک‌بار می‌نویسی، با هر نوعی استفاده می‌کنی — پایه‌ی List<T> و Dictionary<K,V>.
// اجرا: dotnet run -- 13

namespace Examples;

// کلاس generic — یک «باکس» برای هر نوعی
public class Box<T>
{
    public T? Content { get; set; }
    public bool IsEmpty => Content is null;
    public override string ToString() => IsEmpty ? "(خالی)" : Content!.ToString()!;
}

// متد generic با constraint:
// where T : IComparable<T> → یعنی T باید قابل مقایسه باشد
public static class Algebra
{
    public static T Max<T>(T a, T b) where T : IComparable<T>
        => a.CompareTo(b) >= 0 ? a : b;

    // new() → T باید constructor بدون پارامتر داشته باشد
    public static T Create<T>() where T : new() => new T();

    // class → نوع مرجع؛ struct → نوع مقداری؛ notnull → نباید null بپذیرد
    public static int CountNonNull<T>(params T?[] items) where T : notnull
        => items.Count(i => i is not null);
}

// کالکشن generic سفارشی: پشته‌ی type-safe
public class SimpleStack<T>
{
    private readonly List<T> _items = new();
    public int Count => _items.Count;
    public void Push(T item) => _items.Add(item);
    public T Pop()
    {
        var last = _items[^1];
        _items.RemoveAt(_items.Count - 1);
        return last;
    }
}

public static class Lesson13
{
    // interface generic
    public interface IRepo<TEntity, in TKey>
    {
        TEntity? Find(TKey key);
        void Add(TKey key, TEntity entity);
    }

    class MemoryRepo<TEntity, TKey> : IRepo<TEntity, TKey> where TKey : notnull
    {
        private readonly Dictionary<TKey, TEntity> _map = new();
        public TEntity? Find(TKey key) => _map.GetValueOrDefault(key);
        public void Add(TKey key, TEntity e) => _map[key] = e;
    }


    record User(int Id, string Name);

    public static void Run()
    {
        var bi = new Box<int> { Content = 42 };
        var bs = new Box<string> { Content = "سلام" };
        var be = new Box<double>();
        Console.WriteLine($"{bi} / {bs} / خالی؟ {be.IsEmpty}");

        Console.WriteLine(Algebra.Max(3, 9));               // int
        Console.WriteLine(Algebra.Max("آب", "آتش"));         // string — چون IComparable است
        Console.WriteLine(Algebra.Create<DateTime>().Year); // new() constraint

        var stack = new SimpleStack<string>();
        stack.Push("الف"); stack.Push("ب");
        Console.WriteLine($"pop: {stack.Pop()} — مانده: {stack.Count}");

        //Repo generic با کلید int و موجودیت User
        IRepo<User, int> users = new MemoryRepo<User, int>();
        users.Add(1, new User(1, "علی"));
        Console.WriteLine($"پیدا شد: {users.Find(1)}");

        // نکته‌ی مهم: List<int> و List<string> دو «نوع متفاوت» در زمان اجرا هستند
        Console.WriteLine(typeof(List<int>).FullName == typeof(List<string>).FullName);  // false
    }
}
