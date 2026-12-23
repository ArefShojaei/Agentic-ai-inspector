// Core/Server.cs — قلب SharpServe: حلقهٔ async درخواست، middleware pipeline و graceful shutdown

using System.Net;

namespace SharpServe.Core;

/// <summary>
/// وب‌سرور از صفر روی HttpListener — بدون ASP.NET/Kestrel.
/// معماری: loopِ async → pipelineِ middleware → router → handler.
/// </summary>
public sealed class SharpServer
{
    private readonly HttpListener _listener = new();
    private readonly Router _router = new();
    private readonly List<Middleware> _middlewares = [];

    public string Root { get; }

    public SharpServer(string prefix, string webRoot)
    {
        _listener.Prefixes.Add(prefix);
        Root = webRoot;
    }

    // ── API سبک شبیه ASP.NET: MapGet / Use ──
    public void MapGet(string template, Func<RequestContext, Task> handler) => _router.Get(template, handler);
    public void MapPost(string template, Func<RequestContext, Task> handler) => _router.Post(template, handler);

    public void Use(Middleware middleware) => _middlewares.Add(middleware);

    /// <summary>اجرای سرور تا زمان cancel (Ctrl+C) — الگوی graceful shutdown.</summary>
    public async Task RunAsync(CancellationToken token)
    {
        _listener.Start();
        Console.WriteLine($"🚀 SharpServe روی {string.Join("", _listener.Prefixes)} گوش می‌دهد — Ctrl+C برای توقف");

        try
        {
            // حلقهٔ اصلی: هم‌زمان منتظر request جدید یا cancel بمان
            while (!token.IsCancellationRequested)
            {
                var ctxTask = _listener.GetContextAsync();
                var shutdown = Task.Delay(Timeout.Infinite, token);

                if (await Task.WhenAny(ctxTask, shutdown) != ctxTask)
                    break;                                  // shutdown — دیگر accept نمی‌کنیم

                var ctx = await ctxTask;
                _ = Task.Run(() => HandleSafeAsync(ctx));   // هر request مستقل — thread pool
            }
        }
        catch (OperationCanceledException) { /* shutdown عادی */ }
        finally
        {
            _listener.Stop();
            _listener.Close();
            Console.WriteLine("🛑 سرور متوقف شد.");
        }
    }

    // ── مدیریت هر request با isolation خطا ──
    private async Task HandleSafeAsync(HttpListenerContext ctx)
    {
        var rc = new RequestContext
        {
            Request = ctx.Request,
            Response = ctx.Response,
            Query = ParseQuery(ctx.Request.Url!.Query),
        };

        try
        {
            // pipeline: middleware ها به ترتیب ثبت، بعد router به‌عنوان آخرین حلقه
            var pipeline = BuildPipeline();
            await pipeline(rc);
        }
        catch (HttpException ex)
        {
            await TryWrite(rc, ex.Status, ex.Message);
        }
        catch (Exception ex)
        {
            Console.Error.WriteLine($"💥 unhandled: {ctx.Request.HttpMethod} {ctx.Request.Url} → {ex.Message}");
            await TryWrite(rc, 500, "خطای داخلی سرور");
        }
        finally
        {
            ctx.Response.Close();     // مهم: بدون این، connection leak
        }
    }

    private Func<RequestContext, Task> BuildPipeline()
    {
        // terminal handler: اول static files، بعد router، بعد 404
        Func<RequestContext, Task> terminal = async ctx =>
        {
            var statics = new StaticFileMiddleware(Root);
            if (await statics.TryServeAsync(ctx)) return;

            if (await _router.HandleAsync(ctx)) return;

            throw new HttpException(404, $"مسیر یافت نشد: {ctx.Path}");
        };

        // middleware ها را از آخر به اول می‌بندیم: هرکدام next را صدا می‌زند
        for (int i = _middlewares.Count - 1; i >= 0; i--)
        {
            var mw = _middlewares[i];
            var next = terminal;
            terminal = ctx => mw(ctx, () => next(ctx));
        }
        return terminal;
    }

    private static async Task TryWrite(RequestContext rc, int status, string message)
    {
        try
        {
            if (!rc.ResponseStarted)
                await rc.WriteTextAsync(message, "text/plain; charset=utf-8", status);
        }
        catch { /* response بسته شده — ناچار خاموش */ }
    }

    private static ILookup<string, string> ParseQuery(string queryString)
    {
        var pairs = queryString.TrimStart('?')
            .Split('&', StringSplitOptions.RemoveEmptyEntries)
            .Select(p => p.Split('=', 2))
            .Select(kv => (Uri.UnescapeDataString(kv[0]), kv.Length > 1 ? Uri.UnescapeDataString(kv[1]) : ""));
        return pairs.ToLookup(p => p.Item1, p => p.Item2, StringComparer.OrdinalIgnoreCase);
    }
}
