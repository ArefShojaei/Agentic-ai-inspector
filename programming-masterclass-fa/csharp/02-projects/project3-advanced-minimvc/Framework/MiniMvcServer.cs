// Framework/MiniMvcServer.cs — میزبان فریم‌ورک: HttpListener + middleware pipeline + DI + routing

using System.Net;
using System.Reflection;

namespace MiniMvc.Framework;

/// <summary>دلیگیت middleware — شبیه ASP.NET: Use(ctx, next).</summary>
public delegate Task MiddlewareDelegate(MiniContext ctx, Func<Task> next);

/// <summary>کانتکست pipeline — درخواست/پاسخ فریم‌ورک + items.</summary>
public sealed class MiniContext
{
    public required HttpRequest Request { get; init; }
    public required HttpResponse Response { get; init; }
    public Dictionary<string, object> Items { get; } = [];
}

/// <summary>
/// خودِ فریم‌ورک — ترکیب همهٔ اجزا:
///   app.Services (DI) + app.Views (ViewEngine) + app.Use(...) + app.Run()
/// </summary>
public sealed class MiniMvcApp
{
    private readonly HttpListener _listener = new();
    private readonly List<MiddlewareDelegate> _middlewares = [];

    public ServiceCollection Services { get; } = new();      // ثبت سرویس‌ها قبل از Build
    public ViewEngine Views { get; private set; } = null!;
    public RouteMapper Routes { get; } = new();

    private ServiceProvider? _provider;

    /// <summary>راه‌اندازی: build DI + view engine + کشف route ها از assembly های داده‌شده.</summary>
    public void Configure(string prefix, string viewsRoot, params Assembly[] controllerAssemblies)
    {
        _listener.Prefixes.Add(prefix);
        Views = new ViewEngine(viewsRoot);

        Console.WriteLine("کشف مسیرها:");
        Routes.ScanControllers(controllerAssemblies);

        // ثبت خودکار controller ها به‌عنوان transient — همان کاری که
        // AddControllers() در ASP.NET Core انجام می‌دهد (وابستگی‌ها از constructor)
        foreach (var controllerType in Routes.ControllerTypes)
            Services.AddTransient(controllerType, controllerType);

        _provider = Services.BuildProvider();
    }

    public void Use(MiddlewareDelegate middleware) => _middlewares.Add(middleware);

    /// <summary>دسترسی به سرویس‌ها بعد از Configure (برای seed و…).</summary>
    public T GetService<T>()
    {
        if (_provider is null)
            throw new InvalidOperationException("اول Configure صدا بزنید.");
        return _provider.Resolve<T>();
    }

    /// <summary>حلقهٔ اصلی — مثل پروژهٔ ۲ اما dispatch به RouteMapper.</summary>
    public async Task RunAsync(CancellationToken token)
    {
        if (_provider is null) throw new InvalidOperationException("اول Configure صدا بزنید.");

        _listener.Start();
        Console.WriteLine($"🚀 MiniMVC روی {string.Join("", _listener.Prefixes)} — Ctrl+C برای توقف\n");

        try
        {
            while (!token.IsCancellationRequested)
            {
                var ctxTask = _listener.GetContextAsync();
                var shutdown = Task.Delay(Timeout.Infinite, token);
                if (await Task.WhenAny(ctxTask, shutdown) != ctxTask) break;

                var raw = await ctxTask;
                _ = Task.Run(() => HandleAsync(raw, token));
            }
        }
        finally
        {
            _listener.Stop();
            _listener.Close();
            _provider.Dispose();
            Console.WriteLine("\n🛑 MiniMVC متوقف شد.");
        }
    }

    private async Task HandleAsync(HttpListenerContext raw, CancellationToken token)
    {
        var request = new HttpRequest
        {
            Raw = raw.Request,
            Path = raw.Request.Url!.AbsolutePath,
            Method = raw.Request.HttpMethod,
            RouteValues = [],
            Query = ParseQuery(raw.Request.Url!.Query),
        };
        var response = new HttpResponse();
        var ctx = new MiniContext { Request = request, Response = response };

        try
        {
            var pipeline = BuildPipeline();
            await pipeline(ctx);
            await response.FlushAsync(raw.Response);
        }
        catch (ValidationException vex)
        {
            response.CopyFrom(HttpResponseMessage.Json(new { error = "validation", details = vex.Errors }, 400));
            await response.FlushAsync(raw.Response);
        }
        catch (FileNotFoundException fnf)
        {
            response.CopyFrom(HttpResponseMessage.Text(fnf.Message, 500));
            await response.FlushAsync(raw.Response);
        }
        catch (Exception ex)
        {
            Console.Error.WriteLine($"💥 {request.Method} {request.Path}: {ex.Message}");
            if (!response.Started)
            {
                response.CopyFrom(HttpResponseMessage.Json(new { error = "internal", message = ex.Message }, 500));
                await response.FlushAsync(raw.Response);
            }
        }
        finally
        {
            raw.Response.Close();
        }
    }

    private Func<MiniContext, Task> BuildPipeline()
    {
        // terminal: static files? (در این پروژه تمرکز روی MVC) → routing → 404
        Func<MiniContext, Task> terminal = async ctx =>
        {
            if (_provider is null) return;
            if (await Routes.DispatchAsync(ctx.Request, ctx.Response, _provider, Views, token: CancellationToken.None))
                return;

            ctx.Response.CopyFrom(HttpResponseMessage.Json(
                new { error = "not_found", path = ctx.Request.Path, method = ctx.Request.Method }, 404));
        };

        for (int i = _middlewares.Count - 1; i >= 0; i--)
        {
            var mw = _middlewares[i];
            var next = terminal;
            terminal = c => mw(c, () => next(c));
        }
        return terminal;
    }

    private static ILookup<string, string> ParseQuery(string q) =>
        q.TrimStart('?')
         .Split('&', StringSplitOptions.RemoveEmptyEntries)
         .Select(p => p.Split('=', 2))
         .ToLookup(kv => Uri.UnescapeDataString(kv[0]),
                   kv => kv.Length > 1 ? Uri.UnescapeDataString(kv[1]) : "",
                   StringComparer.OrdinalIgnoreCase);
}
