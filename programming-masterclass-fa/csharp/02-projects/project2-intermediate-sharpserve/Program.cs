// Program.cs — راه‌اندازی SharpServe + middleware pipeline + graceful shutdown

using SharpServe.Core;
using SharpServe.BlogApp;

const string Prefix = "http://localhost:4080/";
const string WebRoot = "wwwroot";          // فایل‌های استاتیک (اگر باشد)

var server = new SharpServer(Prefix, WebRoot);

// ── Middleware pipeline (به ترتیب ثبت اجرا می‌شوند) ──

// ۱) logging — هر درخواست: متد، مسیر، زمان
server.Use(async (ctx, next) =>
{
    var sw = System.Diagnostics.Stopwatch.StartNew();
    Console.WriteLine($"→ {ctx.Method} {ctx.Path}");
    await next();
    sw.Stop();
    ctx.Items["duration"] = sw.ElapsedMilliseconds;
    Console.WriteLine($"← {ctx.Response.StatusCode} ({sw.ElapsedMilliseconds} ms)");
});

// ۲) header های امنیتی ساده
server.Use(async (ctx, next) =>
{
    ctx.Response.AddHeader("X-SharpServe", "2.0");
    ctx.Response.AddHeader("X-Content-Type-Options", "nosniff");
    await next();
});

// ۳) فقط برای /api/* — یک JSON header اولیه و رد درخواست‌های غیرمجاز
server.Use(async (ctx, next) =>
{
    if (ctx.Path.StartsWith("/api/", StringComparison.OrdinalIgnoreCase) && ctx.Method is "PUT" or "DELETE")
    {
        await ctx.WriteJsonAsync(new { error = "متد پشتیبانی نمی‌شود (فقط GET/POST)" }, 405);
        return;                        // زنجیره را ادامه نده — middleware کوتاه می‌شود
    }
    await next();
});

// ── مسیرهای برنامه ──
BlogEndpoints.MapAll(server);

// ۴) 404 handler — اگر مسیر/فایلی نبود؛ HTML قشنگ برای صفحات، JSON برای API
server.Use(async (ctx, next) =>
{
    try
    {
        await next();
    }
    catch (HttpException ex) when (ex.Status == 404 && !ctx.ResponseStarted)
    {
        if (ctx.Path.StartsWith("/api/", StringComparison.OrdinalIgnoreCase))
        {
            await ctx.WriteJsonAsync(new { error = "not_found", path = ctx.Path, message = ex.Message }, 404);
            return;
        }
        var html = TemplateEngine.Render(Templates.Layout, new
        {
            title = "404",
            content = "<article><h2>۴۰۴ 😕</h2><p>چیزی که خواستید اینجا نیست. <a href=\"/\">به خانه برگردید</a>.</p></article>",
        });
        await ctx.WriteTextAsync(html, "text/html; charset=utf-8", 404);
    }
});

// ── graceful shutdown با Ctrl+C / SIGTERM ──
var cts = new CancellationTokenSource();   // بدون using: در ProcessExit دوباره Cancel صدا می‌شود
Console.CancelKeyPress += (_, e) =>
{
    e.Cancel = true;          // اجازه نده process فوراً بکشد — ما خودمان خالی می‌کنیم
    cts.Cancel();
};
AppDomain.CurrentDomain.ProcessExit += (_, _) => cts.Cancel();

await server.RunAsync(cts.Token);
return 0;
