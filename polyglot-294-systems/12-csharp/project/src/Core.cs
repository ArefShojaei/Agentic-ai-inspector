// ─────────────────────────────────────────────────────────────
// Mini.Core — Request#3, Response#4, Exception#15, Config#9/Env#10,
//             Container#7/DI#8, Routing#1, Middleware#5, Logger, Pagination#138
// namespace Mini.Core
// ─────────────────────────────────────────────────────────────
using System.Text;

namespace Mini.Core;

// ── Config#9 + Env#10 ──
public class Config
{
    public string AppEnv { get; init; } = "demo";
    public string AppName { get; init; } = "MiniFW-CSharp";
    public int RateLimit { get; init; } = 30;
    public int PageSize { get; init; } = 5;

    // بارگذاری .env ساده (KEY=VALUE در هر خط)
    public static Config LoadFromEnvFile(string path)
    {
        var map = new Dictionary<string, string>();
        if (File.Exists(path))
            foreach (var line in File.ReadAllLines(path))
            {
                var parts = line.Split('=', 2);
                if (parts.Length == 2) map[parts[0].Trim()] = parts[1].Trim();
            }
        return new Config
        {
            AppEnv = map.GetValueOrDefault("APP_ENV", "demo"),
            AppName = map.GetValueOrDefault("APP_NAME", "MiniFW-CSharp"),
        };
    }
}

// ── Request#3 ──
public sealed class Request
{
    public string Method { get; init; } = "GET";
    public string Path { get; init; } = "";
    public Dictionary<string, string> Body { get; init; } = new();
    public Dictionary<string, string> Headers { get; init; } = new();
    public string? Token { get; init; }
    public int UserId { get; internal set; }                 // توسط middleware پر می‌شود
    public string? RouteParam { get; internal set; }         // مثل {id} در مسیر
    public int ElapsedMs { get; internal set; }
}

// ── Response#4 ──
public sealed class Response
{
    public int Status { get; init; }
    public object? Body { get; init; }

    public static Response Json(int status, object body) => new() { Status = status, Body = body };
    public static Response Error(int status, string message) => new() { Status = status, Body = new { error = message } };

    public static string StatusText(int code) => code switch
    {
        200 => "OK", 201 => "Created", 401 => "Unauthorized", 403 => "Forbidden",
        404 => "Not Found", 422 => "Unprocessable", 429 => "Too Many Requests",
        >= 500 => "Server Error", _ => "Unknown",
    };
}

// ── Exception#15 ──
public class HttpException(int status, string message) : Exception(message)
{
    public int Status { get; } = status;
}

// ── Container#7 + DI#8 (شبیه IServiceProvider ساده) ──
public interface IContainer
{
    void Bind<TService>(Func<IContainer, object> factory);
    void Singleton<TService>(Func<IContainer, object> factory);
    T Get<T>();
}

public class Container : IContainer
{
    private readonly Dictionary<Type, Func<IContainer, object>> _factories = new();
    private readonly Dictionary<Type, object> _singletons = new();
    private readonly List<string> _boundNames = new();

    public void Bind<TService>(Func<IContainer, object> factory)
    {
        _factories[typeof(TService)] = c => factory(c);
        _boundNames.Add(typeof(TService).Name);
    }

    public void Singleton<TService>(Func<IContainer, object> factory)
    {
        _factories[typeof(TService)] = c =>
        {
            if (!_singletons.TryGetValue(typeof(TService), out var inst))
                _singletons[typeof(TService)] = inst = factory(c);
            return inst;
        };
        _boundNames.Add(typeof(TService).Name);
    }

    public T Get<T>()
    {
        if (_factories.TryGetValue(typeof(T), out var f)) return (T)f(this);
        throw new HttpException(500, $"binding برای {typeof(T).Name} ثبت نشده");
    }

    public IReadOnlyList<string> BoundServices => _boundNames;
}

// ── Routing#1: (method, path) → handler با پشتیبانی {id} ──
public class Router
{
    private readonly Dictionary<string, Func<Request, Response>> _routes = new(StringComparer.OrdinalIgnoreCase);
    private readonly Dictionary<string, string> _routeNames = new();

    public void Map(string method, string path, Func<Request, Response> handler)
    {
        _routes[$"{method.ToUpper()} {path}"] = handler;
        _routeNames[$"{method.ToUpper()} {path}"] = path;
    }

    public (Func<Request, Response> Handler, Request Request)? Match(Request req)
    {
        var exactKey = $"{req.Method.ToUpper()} {req.Path}";
        // ۱) مسیر دقیق
        if (_routes.TryGetValue(exactKey, out var h))
            return (h, req);

        // ۲) مسیر پارامتری: یک {id} در انتهای مسیر مثل /articles/{id}
        foreach (var key in _routes.Keys)
        {
            int space = key.IndexOf(' ');
            string m = key[..space];
            string p = key[(space + 1)..];
            if (m != req.Method.ToUpper() || !p.Contains('{')) continue;
            int open = p.IndexOf('{'), close = p.IndexOf('}');
            string prefix = p[..open];
            string suffix = p[(close + 1)..];
            if (req.Path.StartsWith(prefix) && req.Path.EndsWith(suffix) &&
                req.Path.Length > prefix.Length + suffix.Length)
            {
                var param = req.Path[prefix.Length..(req.Path.Length - suffix.Length)];
                req.RouteParam = param;
                return (_routes[key], req);
            }
        }
        return null;
    }

    public IReadOnlyDictionary<string, string> Routes => _routeNames;
}

// ── Middleware#5: pipeline به سبک Onion ──
public sealed class Pipeline
{
    private readonly List<Func<Request, Func<Response>, Response>> _middlewares = new();
    private Func<Request, Response> _terminal = _ => Response.Error(404, "هیچ terminal ثبت نشده");

    public Pipeline Use(Func<Request, Func<Response>, Response> mw) { _middlewares.Add(mw); return this; }

    public Pipeline Run(Func<Request, Response> terminal) { _terminal = terminal; return this; }

    public Response Handle(Request req)
    {
        Func<Response> next = () => _terminal(req);
        for (int i = _middlewares.Count - 1; i >= 0; i--)
        {
            var mw = _middlewares[i];
            var captured = next;
            next = () => mw(req, captured);
        }
        return next();
    }
}

// ── Logger (audit base) ──
public class Logger
{
    private readonly List<string> _lines = new();
    public void Info(string msg) { var l = $"[info] {msg}"; _lines.Add(l); Console.WriteLine("  " + l); }
    public void Warn(string msg) { var l = $"[warn] {msg}"; _lines.Add(l); Console.WriteLine("  " + l); }
    public IReadOnlyList<string> Lines => _lines;
}

// ── RateLimiter#39: پنجره‌ی ثانیه‌ای ساده ──
public class RateLimiter(int maxPerSecond)
{
    private readonly Dictionary<string, List<long>> _hits = new();

    public bool Allow(string key)
    {
        long now = DateTimeOffset.UtcNow.ToUnixTimeMilliseconds();
        if (!_hits.TryGetValue(key, out var list)) _hits[key] = list = new();
        list.RemoveAll(t => now - t > 1000);
        if (list.Count >= maxPerSecond) return false;
        list.Add(now);
        return true;
    }
}

// ── Pagination#138 ──
public record Page<T>(List<T> Items, int PageNumber, int PageSize, int Total)
{
    public int TotalPages => (int)Math.Ceiling(Total / (double)PageSize);
}

// ── Validator#134 ──
public class Validator
{
    private readonly List<(string field, string error)> _errors = new();

    public Validator Require(string field, string? value)
    {
        if (string.IsNullOrWhiteSpace(value)) _errors.Add((field, "الزامی است"));
        return this;
    }

    public Validator Min(string field, string? value, int min)
    {
        if (value != null && value.Length < min) _errors.Add((field, $"حداقل {min} کاراکتر"));
        return this;
    }

    public Validator Email(string field, string? value)
    {
        if (value != null && (!value.Contains('@') || value.Length < 5))
            _errors.Add((field, "قالب ایمیل نامعتبر است"));
        return this;
    }

    public void ThrowIfInvalid()
    {
        if (_errors.Count > 0)
            throw new HttpException(422, string.Join("; ", _errors.Select(e => $"{e.field}: {e.error}")));
    }
}
