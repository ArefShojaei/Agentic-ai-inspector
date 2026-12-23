// Framework/DependencyInjection.cs — DI container ساده: singleton/scoped/transient + constructor injection

using System.Reflection;

namespace MiniMvc.Framework;

/// <summary>عمر سرویس — Lifetime enum</summary>
public enum ServiceLifetime { Singleton, Scoped, Transient }

/// <summary>
/// کانتینر حداقلی اما واقعی:
///  - Register(type, impl, lifetime)
///  - Resolve(type) با constructor injectionِ بازگشتی (recursive)
///  - Scoped resolution برای هر request (در نسخهٔ واقعی)
/// الگوی ASP.NET Core: ServiceCollection → Provider.
/// </summary>
public sealed class ServiceCollection
{
    private sealed record Registration(Type ServiceType, Type ImplType, ServiceLifetime Lifetime, object? Instance);
    private readonly Dictionary<Type, Registration> _byType = [];

    public void AddSingleton<TService, TImpl>() where TService : class where TImpl : class, TService
        => Register(typeof(TService), typeof(TImpl), ServiceLifetime.Singleton);

    public void AddTransient<TService, TImpl>() where TService : class where TImpl : class, TService
        => Register(typeof(TService), typeof(TImpl), ServiceLifetime.Transient);

    /// <summary>ثبت غیر-ژنریک — برای ثبت خودکار controller ها با reflection.</summary>
    public void AddTransient(Type service, Type impl) => Register(service, impl, ServiceLifetime.Transient);

    public void AddSingleton<TService>(TService instance) where TService : class
    {
        _byType[typeof(TService)] = new Registration(typeof(TService), typeof(TService), ServiceLifetime.Singleton, instance);
    }

    private void Register(Type service, Type impl, ServiceLifetime lifetime)
    {
        // اگر پیاده‌سازی چند سرویس را هم‌زمان satisfies کند — اینجا ساده: یک به یک
        _byType[service] = new Registration(service, impl, lifetime, null);
    }

    /// <summary>ساخت provider — از این به بعد ثبت جدید معتبر نیست.</summary>
    public ServiceProvider BuildProvider() => new(
        _byType.ToDictionary(kv => kv.Key, kv => new ServiceRegistration(kv.Value.ImplType, kv.Value.Lifetime)));
}

/// <summary>ثبت یک سرویس در provider (immutable).</summary>
public sealed record ServiceRegistration(Type ImplType, ServiceLifetime Lifetime);

public sealed class ServiceProvider : IDisposable
{
    private readonly Dictionary<Type, ServiceRegistration> _map;
    private readonly Dictionary<Type, object> _singletons = [];
    private readonly object _lock = new();

    internal ServiceProvider(Dictionary<Type, ServiceRegistration> map) => _map = map;

    public object Resolve(Type serviceType)
    {
        if (!_map.TryGetValue(serviceType, out var reg))
            throw new InvalidOperationException($"سرویس ثبت‌نشده: {serviceType.Name}");

        if (reg.Lifetime == ServiceLifetime.Singleton)
        {
            // double-checked lock برای thread-safety singleton
            if (_singletons.TryGetValue(serviceType, out var cached)) return cached;
            lock (_lock)
            {
                if (_singletons.TryGetValue(serviceType, out cached)) return cached;
                var instance = Construct(reg.ImplType);
                _singletons[serviceType] = instance;
                return instance;
            }
        }

        // Scoped در این پیاده‌سازی مثل Transient رفتار می‌کند (هر resolve یک نمونه)
        return Construct(reg.ImplType);
    }

    public T Resolve<T>() => (T)Resolve(typeof(T));

    /// <summary>هر request یک scope مستقل — ساده: پدر + resolve از طریق پدر.</summary>
    public ServiceScope CreateScope() => new(this);

    // ── constructor injection با reflection ──
    private object Construct(Type impl)
    {
        // بهترین constructor: بیشترین پارامترِ قابل resolve ( greedy — شبیه ASP.NET)
        var ctors = impl.GetConstructors(BindingFlags.Public | BindingFlags.Instance)
                        .OrderByDescending(c => c.GetParameters().Length)
                        .ToArray();

        foreach (var ctor in ctors)
        {
            var parameters = ctor.GetParameters();
            if (parameters.Length == 0)
                return ctor.Invoke([]);

            // همهٔ پارامترها باید قابل resolve باشند
            if (parameters.All(p => _map.ContainsKey(p.ParameterType) || p.HasDefaultValue))
            {
                var args = parameters.Select(p =>
                    _map.ContainsKey(p.ParameterType) ? Resolve(p.ParameterType) : p.DefaultValue!).ToArray();
                return ctor.Invoke(args);
            }
        }

        throw new InvalidOperationException(
            $"برای {impl.Name} constructor مناسب با وابستگی‌های ثبت‌شده پیدا نشد (بیشترین پارامتر را با ثبت سرویس‌ها فعال کنید)");
    }

    public void Dispose()
    {
        foreach (var singleton in _singletons.Values.OfType<IDisposable>())
            singleton.Dispose();
        _singletons.Clear();
    }
}

/// <summary>scope یک request — IDisposable برای پایان عمر scoped ها (اینجا مفهومی).</summary>
public sealed class ServiceScope(ServiceProvider parent) : IDisposable
{
    public T Resolve<T>() => parent.Resolve<T>();
    public void Dispose() { /* در نسخهٔ کامل: disposeInstanceهای scoped */ }
}
