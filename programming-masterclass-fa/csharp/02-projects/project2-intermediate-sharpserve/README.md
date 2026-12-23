# پروژهٔ ۲ — SharpServe: وب‌سرور دست‌ساز با HttpListener

<div dir="rtl">

وب‌سرور HTTP از صفر با **C# 12 / .NET 8** — بدون ASP.NET، بدون Kestrel، بدون هیچ پکیج NuGet خارجی. هدف: دیدنِ اینکه «زیرِ» فریم‌ورک‌های وب چه خبر است — accept loop، routing، template engine، middleware و graceful shutdown، همه با چشمِ خودتان.

حجم کد: حدود ۷۰۰ خط در ۸ فایل. برنامهٔ دمو: یک بلاگ (SharpBlog) با صفحات HTML و JSON API.

## معرفی

SharpServe یک وب‌سرورِ آموزشی اما واقعی است:

- **async request loop** روی `HttpListener` — هر request روی thread pool، بدون بلوکه‌شدن
- **router** با پشتیبانی از `method` + `pattern` + **route params** (`/posts/{slug}`)
- **static files** با MIME map دستی و محافظت از path traversal
- **template engine** ساده با سینتکس `{{ }}` (جای‌گذاری، `#if`، `#each`، خروجی خام `{{{ }}}`)
- **JSON API** با `System.Text.Json` + **validation دستی** (بدون DataAnnotations)
- **middleware pipeline** (logging، security headers، method guard، 404 handler)
- **graceful shutdown** با `CancellationToken` روی Ctrl+C/SIGTERM

## مفاهیم آموزشی مرتبط

| مفهوم | فایل | فصل آموزش |
|---|---|---|
| `HttpListener` + async loop | `Core/Server.cs` | فصل ۱۰ |
| `CancellationToken` و shutdown | `Program.cs` + `RunAsync` | فصل ۱۰ (مفصل) |
| Regex + route params | `Core/Router.cs` | — |
| String parsing + `StringBuilder` | `Core/TemplateEngine.cs` | فصل ۳ و ۴ |
| reflection روی anonymous objects | `Core/TemplateEngine.cs` | فصل ۱۲ |
| `Task.Run` و `WhenAny` | `Core/Server.cs` | فصل ۱۰ |
| `System.Text.Json` | `BlogApp/*` | — |
| validation بدون exception (خطای منتظَر) | `BlogApp/Models.cs` | فصل ۹ |
| Post/Redirect/Get | `BlogEndpoints.cs` | — |

## معماری

```
                    ┌─────────────────────────────────────────────┐
                    │              SharpServer.RunAsync            │
                    │   loop: await GetContextAsync()  ──► spawn   │
                    └────────────────────────┬────────────────────┘
                                             │ HandleSafeAsync (isolation خطا)
                                             ▼
        ┌──────── middleware pipeline (به ترتیب ثبت) ────────┐
        │  1. logging (method + path + زمان)                  │
        │  2. security headers                                │
        │  3. method guard (فقط /api/*، 405 برای PUT/DELETE)  │
        │  4. 404 handler (HTML برای صفحات، JSON برای API)    │
        └──────────────────────┬───────────────────────────────┘
                               │ next()
                               ▼
                    ┌──────────────────────┐
                    │ terminal handler      │
                    │  1. static file?      │ ──► MIME map + read async
                    │  2. router match?     │ ──► BlogEndpoints handlers
                    │  3. هیچ‌کدام؟          │ ──► HttpException(404)
                    └──────────────────────┘

  BlogEndpoints ─► TemplateEngine.Render ─► Layout + Page templates ─► HTML
                ─► Db (in-memory) + System.Text.Json ─► JSON
```

نکتهٔ معماری: middleware ها با closure از آخر به اول «بسته» می‌شوند (`BuildPipeline`) — همان الگویی که ASP.NET با `Use` دارد، با تفاوت که اینجا همه‌چیز ۳۰ خط است.

## پیش‌نیاز

- .NET SDK 8 (نصب در `../00-README.md`)
- `curl` برای تست (یا مرورگر)

## build و run (لینوکس)

```bash
cd 02-projects/project2-intermediate-sharpserve

dotnet build            # کامپایل
dotnet run              # اجرا → http://localhost:4080
# توقف: Ctrl+C (graceful shutdown)
```

خروجی راه‌اندازی:

```
🚀 SharpServe روی http://localhost:4080/ گوش می‌دهد — Ctrl+C برای توقف
→ GET /
← 200 (12 ms)
```

## curl مثال‌ها

```bash
# ── صفحات HTML ──
curl http://localhost:4080/                    # فهرست پست‌ها (template engine)
curl http://localhost:4080/about               # صفحهٔ درباره
curl http://localhost:4080/posts/async-deep-dive   # جزئیات پست با route param
curl http://localhost:4080/posts/new           # فرم HTML ساخت پست

# ── JSON API ──
curl http://localhost:4080/api/posts                       # همهٔ پست‌ها
curl "http://localhost:4080/api/posts?tag=gc"              # فیلتر تگ (query string)
curl http://localhost:4080/api/posts/2                     # یک پست با id

# ── ساخت پست (JSON body) ──
curl -X POST http://localhost:4080/api/posts \
     -H 'Content-Type: application/json' \
     -d '{"Title":"تست","Body":"متن","Author":"من","Tags":["test"]}'
# → 201 + آبجکت پست ساخته‌شده

# ── خطای validation (422) ──
curl -X POST http://localhost:4080/api/posts \
     -H 'Content-Type: application/json' \
     -d '{"Title":"","Body":"","Author":""}'
# → { "error": "validation", "details": ["title الزامی است", ...] }

# ── ارسال فرم HTML (form-urlencoded) ──
curl -X POST http://localhost:4080/posts \
     -d 'title=از فرم&body=سلام&author=کاربر&tags=demo'
# → 303 redirect به /

# ── خطاها ──
curl -i http://localhost:4080/api/posts/99     # 404 JSON
curl -i http://localhost:4080/no-such-page     # 404 HTML قشنگ
curl -i -X DELETE http://localhost:4080/api/posts/1   # 405 از method-guard middleware

# ── فایل استاتیک (از پوشهٔ wwwroot) ──
curl -i http://localhost:4080/site.css
```

## توضیح کد — نکات کلیدی

### ۱) حلقهٔ async درخواست

```csharp
while (!token.IsCancellationRequested)
{
    var ctxTask = _listener.GetContextAsync();
    var shutdown = Task.Delay(Timeout.Infinite, token);

    if (await Task.WhenAny(ctxTask, shutdown) != ctxTask)
        break;                                   // shutdown — دیگر accept نمی‌کنیم

    var ctx = await ctxTask;
    _ = Task.Run(() => HandleSafeAsync(ctx));    // هر request مستقل
}
```
هیچ thread بلوکه نمی‌شود؛ shutdown با `WhenAny` بدون تأخیر پاسخ می‌گیرد (فصل ۱۰ — ترکیب Task ها).

### ۲) route param با regex گروه‌بندی نام‌دار

```csharp
var pattern = Regex.Replace(template, @"\{(\w+)\}", m => $"(?<{m.Groups[1].Value}>[^/]+)");
```
`/posts/{slug}` → `^/posts/(?<slug>[^/]+)/?$` — گروه با نام، استخراج پارامتر یک‌خطی.

### ۳) template engine — سه‌گانهٔ substitution

- `{{title}}` → مقدار با **HTML escape** (ضد XSS)
- `{{{content}}}` → مقدار خام (HTML آماده — فقط برای محتوای قابل اعتماد/رندرشده)
- `{{#each posts}}…{{/each}}` → تکرار با `{{this}}` و `{{@index}}`؛ مدل با reflection خوانده می‌شود (anonymous object کافی است)

### ۴) pipeline با closure

```csharp
for (int i = _middlewares.Count - 1; i >= 0; i--)
{
    var mw = _middlewares[i];
    var next = terminal;
    terminal = ctx => mw(ctx, () => next(ctx));
}
```
از آخر به اول می‌پیچیم تا اولین middleware بیرونی‌ترین پوسته باشد — `next` همان ادامهٔ زنجیره است.

### ۵) graceful shutdown

`Console.CancelKeyPress` با `e.Cancel = true` (تا process نکشد) → `cts.Cancel()` → loop می‌شکند → `finally` → listener stop. در `finally` پاسخ‌های در جریان هم فرصت تمام‌شدن دارند.

## تمرین‌ها (۵+)

1. **پشتیبانی از PUT/DELETE**: متد‌ها را در Router اضافه کنید و endpoint ویرایش/حذف پست بنویسید (روش guard middleware عوض می‌شود).
2. **پارالل‌سازی read**: خواندن فایل استاتیک را با `File.ReadAllBytesAsync` داریم — یک cache درون‌حافظه (LRU) برای ۱۰ فایل پرتکرار بسازید.
3. **کوکی‌ها و session**: `Set-Cookie`/`Cookie` headers را در `RequestContext` اضافه کنید و شمارندهٔ بازدید هر پست را نگه دارید.
4. **بهبود template engine**: پشتیبانی `{{else}}` کنار `#if` و فیلتر ساده مثل `{{title | upper}}`.
5. **لاگ به فایل**: middleware اول به‌جای console هم‌زمان در `access.log` (async append) بنویسد — دقت کنید fire-and-forget نباشد یا exception ببلعد (فصل ۱۰!).
6. **تست E2E خودکار**: اسکریپت shell که curl های بالا را اجرا و status code ها را با `assert` مقایسه کند.
7. **keep-alive و performance**: با `UnsafeRelaxedJsonEscaping` چرا فارسی خوانا شد؟ با benchmark کوچک اثر آن را بسنجید.

</div>
