// درس ۲۰: Container / DI با Dictionary<Type, Func<object>>
// اجرا: dotnet run -- 20

namespace Examples;

public interface IEmail { void Send(string to, string body); }
public class ConsoleEmail : IEmail
{
    public void Send(string to, string body) => Console.WriteLine($"  [ایمیل] به {to}: {body}");
}

public interface ILogger { void Log(string msg); }
public class FileLogger(ILogSink sink) : ILogger
{
    public void Log(string msg) => sink.Write($"[file] {msg}");
}
public interface ILogSink { void Write(string line); }
public class ConsoleSink : ILogSink
{
    public void Write(string line) => Console.WriteLine($"  {line}");
}

// ServiceContainer = همان الگوی Service Provider (Container#7 و DI#8)
public class ServiceContainer
{
    // هر binding: نوع قرارداد → کارخانه‌ای که نمونه می‌سازد
    private readonly Dictionary<Type, Func<object>> _factories = new();
    private readonly Dictionary<Type, object> _singletons = new();

    public void Bind<TService>(Func<ServiceContainer, object> factory)      // transient: هر بار نمونه‌ی تازه
        => _factories[typeof(TService)] = () => factory(this);

    public void Singleton<TService>(Func<ServiceContainer, object> factory) // singleton: فقط یکی
        => _factories[typeof(TService)] = () =>
        {
            if (!_singletons.TryGetValue(typeof(TService), out var instance))
            {
                instance = factory(this);
                _singletons[typeof(TService)] = instance;
            }
            return instance;
        };

    public T Get<T>() => (T)Resolve(typeof(T));

    public object Resolve(Type type)
    {
        if (_factories.TryGetValue(type, out var factory))
            return factory();
        throw new InvalidOperationException($"binding برای {type.Name} ثبت نشده");
    }
}

// یک سرویس «کاربر» که به IEmail و ILogger وابسته است (DI از طریق constructor)
public class UserService(IEmail email, ILogger logger)
{
    public void Register(string name)
    {
        logger.Log($"ثبت‌نام {name}");
        email.Send($"{name}@example.com", "خوش آمدی!");
    }
}

public static class Lesson20
{
    public static void Run()
    {
        var c = new ServiceContainer();

        // ثبت binding ها
        c.Bind<IEmail>(_ => new ConsoleEmail());            // transient
        c.Singleton<ILogSink>(_ => new ConsoleSink());      // singleton (sink مشترک)
        c.Bind<ILogger>(ctx => new FileLogger(ctx.Get<ILogSink>()));  // وابستگیِ تو در تو
        c.Bind<UserService>(ctx => new UserService(ctx.Get<IEmail>(), ctx.Get<ILogger>()));

        // ساخت سرویس: container خودش وابستگی‌ها را تأمین می‌کند
        var users = c.Get<UserService>();
        users.Register("علی");
        users.Register("سارا");

        // singleton بودن sink: هر دو logger به یک نمونه اشاره می‌کنند
        var s1 = c.Get<ILogSink>();
        Console.WriteLine($"  singleton یکسان است؟ {ReferenceEquals(s1, c.Get<ILogSink>())}");

        // سرویس ثبت‌نشده → خطای واضح
        try { c.Get<System.Net.Http.HttpClient>(); }
        catch (InvalidOperationException ex) { Console.WriteLine($"  خطا: {ex.Message}"); }
    }
}
