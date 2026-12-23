// Program.cs — راه‌اندازی MiniMVC: DI ثبت سرویس‌ها، middleware ها، seed و run

using System.Reflection;
using MiniMvc.Framework;
using MiniMvc.SampleApp.Models;

const string Prefix = "http://localhost:5080/";

var app = new MiniMvcApp();

// ── ثبت سرویس‌ها در DI container ──
// ترتیب مهم نیست — گراف وابستگی‌ها با constructor injection حل می‌شود
app.Services.AddSingleton<PostRepository, PostRepository>();   // state درون‌حافظه‌ای
app.Services.AddTransient<ILogger, ConsoleLogger>();            // هر resolve → نمونهٔ جدید

// ── تنظیم: prefix + پوشهٔ view ها + assembly هایی که controller دارند ──
app.Configure(
    prefix: Prefix,
    viewsRoot: Path.Combine(AppContext.BaseDirectory, "SampleApp", "Views"),
    Assembly.GetExecutingAssembly());

// view ها را از source هم پیدا کن (حالت dev بدون copy)
// (FindView به مسیر خروجی نگاه می‌کند؛ در ادامه middleware ربطی ندارد)

// ── middleware ها (به ترتیب) ──

// ۱) logging
app.Use(async (ctx, next) =>
{
    var sw = System.Diagnostics.Stopwatch.StartNew();
    Console.WriteLine($"→ {ctx.Request.Method} {ctx.Request.Path}");
    await next();
    Console.WriteLine($"← {ctx.Response.StatusCode} ({sw.ElapsedMilliseconds} ms)");
});

// ۲) header های امنیتی
app.Use(async (ctx, next) =>
{
    ctx.Response.Headers["X-Frame-Options"] = "DENY";
    ctx.Response.Headers["X-Content-Type-Options"] = "nosniff";
    await next();
});

// ۳) بررسی ContentType برای POST/PUT های JSON (قبل از binder)
app.Use(async (ctx, next) =>
{
    if ((ctx.Request.Method is "POST" or "PUT") && ctx.Request.Path.StartsWith("/api/"))
    {
        var ct = ctx.Request.Raw.ContentType ?? "";
        if (!ct.Contains("json", StringComparison.OrdinalIgnoreCase))
        {
            // کوتاه‌کردن زنجیره — پاسخ مستقیم بدون رفتن به اکشن
            ctx.Response.CopyFrom(MiniMvc.Framework.HttpResponseMessage.Json(
                new { error = "unsupported_media_type", hint = "Content-Type: application/json بفرست" }, 415));
            return;
        }
    }
    await next();
});

// ── seed داده‌های دموی بلاگ (از DI بگیر — همان نمونه‌ای که controller ها می‌گیرند) ──
var repo = app.GetService<PostRepository>();
repo.Seed();

// event observer (فصل ۱۱): هر پست جدید در console هم اعلان می‌شود
repo.PostAdded += post => Console.WriteLine($"   [event] پست جدید: «{post.Title}»");

// ── اجرا تا Ctrl+C ──
var cts = new CancellationTokenSource();    // بدون using — در shutdown دوباره Cancel صدا می‌شود
Console.CancelKeyPress += (_, e) => { e.Cancel = true; cts.Cancel(); };

await app.RunAsync(cts.Token);
return 0;
