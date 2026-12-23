# پروژهٔ ۳ — MiniMVC: فریم‌ورک MVC از صفر (شبیه mini-ASP.NET)

<div dir="rtl">

فریم‌ورک **Model-View-Controller** دست‌ساز با **C# 12 / .NET 8** — بدون ASP.NET، بدون Kestrel و بدون هیچ پکیج NuGet. هدف این پروژه «فریم‌ورک‌سازی» است: وقتی از پشتِ ASP.NET Core نگاه کنید، همه‌چیز — routing با reflection، model binding، validation، view engine و DI — اصولِ قابل‌فهمی دارد که اینجا خودمان می‌سازیم.

حجم کد: بیش از ۹۰۰ خط فریم‌ورک + یک اپلیکیشن بلاگ کامل روی آن.

## معرفی — چه چیزی می‌سازیم؟

فریم‌ورک `MiniMvc` این اجزا را دارد:

| جزء | فایل | معادل در ASP.NET Core |
|---|---|---|
| **Routing با attribute** | `Framework/RouteMapper.cs` | `[HttpGet("...")]` + endpoint routing |
| **ControllerBase** | `Framework/ControllerBase.cs` | `Microsoft.AspNetCore.Mvc.ControllerBase` |
| **Model binding** | `Framework/ModelBinding.cs` | query/route/body → پارامترهای اکشن |
| **Validation** | `Framework/Attributes.cs` + `Validator` | DataAnnotations |
| **ViewEngine** | `Framework/ViewEngine.cs` | Razor (نسخهٔ بسیار کوچک) |
| **DI container** | `Framework/DependencyInjection.cs` | `IServiceCollection`/`ServiceProvider` |
| **Middleware pipeline** | `Framework/MiniMvcServer.cs` | `app.Use(...)` |
| **میزبان HTTP** | `Framework/MiniMvcServer.cs` | Kestrel (اینجا HttpListener) |

و یک **sample blog app** (`SampleApp/`) با دو controller، پنج view و CRUD کاملِ JSON API که همهٔ قابلیت‌ها را نشان می‌دهد.

## معماری — دیاگرام جریان request

```
 HTTP request (curl/browser)
        │
        ▼
┌──────────────────────────────────────────────────────────┐
│ MiniMvcApp.RunAsync — حلقهٔ async روی HttpListener        │
│  await GetContextAsync()  →  Task.Run(HandleAsync)        │
└───────────────────────────┬──────────────────────────────┘
                            ▼
              ┌─────────────────────────┐
              │ middleware pipeline      │
              │  1. logging (method+ms) │
              │  2. security headers    │
              │  3. JSON content-type   │  ← برای POST/PUT در /api/* (415)
              │     guard               │
              └───────────┬─────────────┘
                          ▼ next()
              ┌─────────────────────────────────────┐
              │ RouteMapper.DispatchAsync            │
              │  for each (method, pattern):        │
              │    regex match روی path؟            │
              │    → route values → HttpRequest     │
              │    → controller = DI.Resolve(type)  │
              │    → args = ModelBinder(action)     │
              │    │         │                      │
              │    │ route   │ body JSON            │
              │    │ query   │  → deserialize       │
              │    │         │  → Validator (attrs) │
              │    ▼         ▼                      │
              │  action.Invoke(controller, args)    │
              └───────────┬─────────────────────────┘
                          ▼ نتیجه
        ┌────────────────────────────┐
        │ Task<HttpResponse> …        │
        │  ├── View() → ViewEngine    │
        │  │     parse Razor-lite     │
        │  │     layout + RenderBody  │
        │  ├── Json()/Ok() → STJ      │
        │  ├── NotFound()/400/204…    │
        │  └── Redirect()             │
        └───────────┬────────────────┘
                    ▼
        HttpResponse.FlushAsync(raw) → client
```

### ViewEngine — Razor-lite چگونه کار می‌کند؟

قالب‌ها در `SampleApp/Views/**/*.view`:

```
@layout Shared/Layout
@model MiniMvc.SampleApp.Models.Post

<h2>@Model.Title</h2>
@foreach (var tag in post.Tags) { <span class="tag">@tag</span> }
```

مراحل:
1. **Parse**: متن با scan خطی به قطعات text / expression (`@Model.X`) / code block (`@{ RenderBody(); }`) / loop (`@foreach`) شکسته می‌شود.
2. **Evaluate**: expression با reflection روی مدل و متغیرهای محلیِ حلقه ارزیابی و HTML-escape می‌شود.
3. **Layout**: اول view رندر می‌شود؛ بعد `@layout` پیدا و نتیجه در `RenderBody()` داخل layout قرار می‌گیرد — همان الگوی Razor.

> نکتهٔ آموزشی: Razor واقعی در build-time قالب را به کلاس C# کامپایل می‌کند؛ اینجا برای شفافیت، اجرا «تفسیری» است.

## پیش‌نیاز

- .NET SDK 8 (راهنمای نصب در `../../00-README.md`)
- `curl` برای تست

## build و اجرا (لینوکس)

```bash
cd 02-projects/project3-advanced-minimvc

dotnet build     # کامپایل + کپی view ها به خروجی
dotnet run       # اجرا → http://localhost:5080
# توقف: Ctrl+C
```

خروجی راه‌اندازی (کشف مسیرها با reflection):

```
کشف مسیرها:
  [route] GET    /                        → HomeController.Index()
  [route] GET    /posts                   → PostsController.List()
  [route] GET    /posts/{id:int}          → PostsController.Details()
  [route] POST   /api/posts               → PostsController.ApiCreate()
  [route] DELETE /api/posts/{id:int}      → PostsController.ApiDelete()
  ...
🚀 MiniMVC روی http://localhost:5080/ — Ctrl+C برای توقف
```

## curl مثال‌ها — sample app

```bash
# ── صفحات HTML (ViewEngine + layout) ──
curl http://localhost:5080/                    # صفحهٔ اصلی: @foreach روی پست‌ها
curl http://localhost:5080/posts               # فهرست + تگ‌ها (foreach تودرتو)
curl http://localhost:5080/posts/1             # جزئیات — route param با قید {id:int}
curl http://localhost:5080/posts/create        # فرم HTML
curl http://localhost:5080/about               # دربارهٔ فریم‌ورک

# ── model binding از query ──
curl "http://localhost:5080/hello?name=سارا&times=3"

# ── JSON API (model binding از body + validation) ──
curl http://localhost:5080/api/posts

curl -X POST http://localhost:5080/api/posts \
     -H 'Content-Type: application/json' \
     -d '{"Title":"پست جدید","Body":"متن","Author":"من","Tags":["x"]}'
# → 201 + آبجکت

# validation با attribute ها → 400 خودکار:
curl -X POST http://localhost:5080/api/posts \
     -H 'Content-Type: application/json' \
     -d '{"Title":"x","Body":"","Author":""}'
# → {"error":"validation","details":["فیلد Title حداقل 3 کاراکتر", ...]}

curl -X PUT http://localhost:5080/api/posts/1 \
     -H 'Content-Type: application/json' \
     -d '{"Title":"عنوان جدید"}'

curl -X DELETE http://localhost:5080/api/posts/1        # → 204

# ── رفتارهای فریم‌ورکی ──
curl -i http://localhost:5080/posts/abc          # 404 — {id:int} فقط رقم می‌پذیرد
curl -i -X POST http://localhost:5080/api/posts -d 'x'   # 415 — middleware content-type
curl -i http://localhost:5080/no-such             # 404 JSON از pipeline
```

## توضیح کد — قلب فریم‌ورک در ۵ قطعه

### ۱) کشف route ها با reflection

```csharp
foreach (var method in type.GetMethods(...))
{
    var attr = method.GetCustomAttributes<Attribute>()
                     .OfType<IHttpMethodAttribute>()
                     .FirstOrDefault();
    if (attr is null) continue;
    // template "/posts/{id:int}" → regex ^/posts/(?<id>\d+)/?$
}
```
قید `:int` فقط رقم می‌پذیرد؛ `{slug}` هر چیزی جز `/`. گروه نام‌دار regex همان route value است.

### ۲) Model binding سه‌منبعی

```csharp
public Task<HttpResponse> ApiCreate(CreatePostRequest request)  // از JSON body
public HttpResponse Details(int id)                             // از route value
public HttpResponse Hello(string name, int times = 1)           // از query string
```
`ModelBinder` برای هر پارامتر تصمیم می‌گیرد: `CancellationToken` مستقیم، complex type → body+validation، simple type → route/query با `TryParse` (بدون exception).

### ۳) Validation با attribute ها

```csharp
[Required] [MinLength(3)] [MaxLength(80)]
public string Title { get; set; }
```
`Validator.ValidateObject` همهٔ پراپرتی‌ها را با `GetCustomAttributes` چک می‌کند؛ خطاها به‌صورت `ValidationException` بالا می‌آیند و میزبان آن‌ها را به **400 JSON** تبدیل می‌کند — بدون اینکه اکشن حتی ببیند.

### ۴) DI با constructor injection

```csharp
app.Services.AddSingleton<PostRepository, PostRepository>();
app.Services.AddTransient<ILogger, ConsoleLogger>();

public class HomeController(PostRepository repo, ILogger logger) : ControllerBase { }
```
`Construct` در `ServiceProvider` constructor با بیشترین پارامترِ قابل‌resolve را انتخاب و وابستگی‌ها را بازگشتی می‌سازد. controller ها **خودکار** به‌عنوان transient ثبت می‌شوند (معادل `AddControllers()`).

### ۵) Middleware pipeline

```csharp
app.Use(async (ctx, next) => { Console.WriteLine($"→ {ctx.Request.Method} {ctx.Request.Path}");
                               await next();
                               Console.WriteLine($"← {ctx.Response.StatusCode}"); });
```
با closure از آخر به اول بسته می‌شود؛ middleware می‌تواند زنجیره را کوتاه کند (مثل guard که 415 می‌دهد و `next` را صدا نمی‌زند).

## تمرین‌ها (۵+)

1. **Route constraint جدید**: `{slug:alpha}` (فقط حروف) و `{id:range(1,100)}` را به `CompileTemplate` اضافه کنید.
2. **View partial**: `@await Html.PartialAsync("_Tags")` ساده — view داخل view با مدل مشترک.
3. **Session در DI**: `ISession` به‌صورت scoped (هر request یک نمونه) — باید `CreateScope` در `DispatchAsync` واقعی شود و `ServiceScope` نمونه‌های scoped را نگه دارد.
4. **ValidateAntiForgeryToken**: cookie + hidden field مثل ASP.NET — middleware تولید/چک.
5. **کش view**: خروجی رندرشدهٔ هر (view, model-type) را cache کنید؛ invalidate با event — کجا باید lock بگذارید؟
6. **Roslyn runtime compile**: با `Microsoft.CodeAnalysis.CSharp` (پکیج خارجی) قالب‌ها را به کلاس C# کامپایل کنید و سرعت را با نسخهٔ تفسیری مقایسه کنید.
7. **تست یکپارچه**: برنامهٔ تست که سرور را در process بالا می‌آورد (روی پورت تصادفی) و همهٔ curl های بالا را با HttpClient صدا می‌زند.

</div>
