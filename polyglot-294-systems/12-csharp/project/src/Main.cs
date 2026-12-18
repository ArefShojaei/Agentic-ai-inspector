// ─────────────────────────────────────────────────────────────
// نقطه‌ی ورود minifw — بوت کانتینر، seed کاربران، و سناریوی کامل CMS
// خروجی همزمان در کنسول چاپ و در demo-output.txt ذخیره می‌شود.
// ─────────────────────────────────────────────────────────────
using System.Text;
using Mini.Auth;
using Mini.Cms;
using Mini.Core;
using Mini.Core.Controllers;

// ─── بوت Container#7 / DI#8 ───
var config = Config.LoadFromEnvFile(".env");
var container = new Container();
container.Singleton<Config>(_ => config);
container.Singleton<Logger>(_ => new Logger());
container.Singleton<ArticleRepository>(_ => new ArticleRepository());
container.Singleton<CommentRepository>(_ => new CommentRepository());
container.Singleton<EventBus>(_ => new EventBus());
container.Singleton<JobQueue>(_ => new JobQueue());
container.Singleton<AuthService>(_ => new AuthService(container));
container.Singleton<CmsService>(_ => new CmsService(
    container.Get<ArticleRepository>(), container.Get<CommentRepository>(),
    container.Get<JobQueue>(), container.Get<EventBus>()));

var app = new App(container).Bootstrap();
var auth = container.Get<AuthService>();
var cms = container.Get<CmsService>();
var articlesRepo = container.Get<ArticleRepository>();

// seed: کاربران اولیه (demo data)
auth.Register("مدیر سامانه", "admin@mini.dev", "admin1234", Role.Admin);
auth.Register("سارا نویسنده", "sara@mini.dev", "sara1234", Role.Editor);
auth.Register("رضا خواننده", "reza@mini.dev", "reza1234", Role.Reader);
auth.Register("مینا مهمان", "mina@mini.dev", "mina1234", Role.Reader);

// ─── ابزار چاپ ───
var sb = new StringBuilder();
void Print(string line = "") { Console.WriteLine(line); sb.AppendLine(line); }

Request Req(string method, string path, string? token = null, Dictionary<string, string>? body = null) =>
    new() { Method = method, Path = path, Token = token, Body = body ?? new() };

Response Send(Request req, string label)
{
    Print($"\n■■ {label}  ({req.Method} {req.Path})");
    var res = app.Handle(req);
    Print($"   → {res.Status} {Response.StatusText(res.Status)}");
    Print("   ← " + Serialize(res.Body));
    return res;
}

// استخراج یک فیلد از بدنه‌ی پاسخ (anonymous type)
string Field(object? body, string name)
    => body?.GetType().GetProperty(name)?.GetValue(body)?.ToString() ?? "";

// استخراج Id از پاسخ‌هایی که یا article دارند یا comment (هر دو فیلد Id)
int EntityId(object? body, string field = "article")
{
    var entity = body?.GetType().GetProperty(field)?.GetValue(body);
    return (int)(entity?.GetType().GetProperty("Id")?.GetValue(entity) ?? 0);
}

// سریال‌سازی خوانا برای خروجی دمو
string Serialize(object? obj, int depth = 0) => obj switch
{
    null => "null",
    string s => s,
    DateTime d => d.ToString("HH:mm:ss"),
    Enum e => e.ToString(),
    System.Collections.IDictionary d => "{ " + string.Join(", ",
        d.Keys.Cast<object>().Select(k => $"{k} = {Serialize(d[k], depth)}")) + " }",
    IEnumerable<object> seq when depth < 4 => "[\n" + string.Join(",\n",
        seq.Select(x => "     " + Serialize(x, depth + 1))) + "\n   ]",
    IEnumerable<object> seq => "[" + string.Join(", ", seq.Select(x => Serialize(x))) + "]",
    _ when obj.GetType().IsPrimitive => obj.ToString()!,
    _ => FormatObject(obj, depth),
};

string FormatObject(object obj, int depth)
{
    var props = obj.GetType().GetProperties();
    if (props.Length == 0) return obj.ToString()!;
    var fields = props.Select(p => $"{p.Name} = {Serialize(p.GetValue(obj), depth + 1)}");
    return "{ " + string.Join(", ", fields) + " }";
}

// ═══ سناریوی دمو ═══
Print("══════════════════════════════════════════════════");
Print($"  {config.AppName} — دموی کامل CMS (env: {config.AppEnv})");
Print("══════════════════════════════════════════════════");

// ۱) سلامت سامانه
Send(Req("GET", "/health"), "سلامت سامانه");

// ۲) ثبت‌نام و ورود
Send(Req("POST", "/register", body: new() { ["name"] = "کاربر جدید", ["email"] = "new@user.dev", ["password"] = "secret1234" }), "ثبت‌نام موفق");
Send(Req("POST", "/register", body: new() { ["name"] = "x", ["email"] = "bad-email", ["password"] = "12" }), "ثبت‌نام نامعتبر (422)");
var adminToken = Field(Send(Req("POST", "/login", body: new() { ["email"] = "admin@mini.dev", ["password"] = "admin1234" }), "ورود admin").Body, "token");
var editorToken = Field(Send(Req("POST", "/login", body: new() { ["email"] = "sara@mini.dev", ["password"] = "sara1234" }), "ورود editor").Body, "token");
var readerToken = Field(Send(Req("POST", "/login", body: new() { ["email"] = "reza@mini.dev", ["password"] = "reza1234" }), "ورود reader").Body, "token");
Send(Req("POST", "/login", body: new() { ["email"] = "admin@mini.dev", ["password"] = "wrong" }), "ورود با رمز غلط (401)");
Send(Req("GET", "/articles"), "بدون لاگین روی مسیر عمومی");

// ۳) مقاله‌ها: ساخت / انتشار / لیست
Send(Req("POST", "/articles"), "بدون token (401)");
var created1 = Send(Req("POST", "/articles", editorToken, new() { ["title"] = "آموزش C# از صفر", ["body"] = "در این مقاله مبانی C# را می‌آموزیم." }), "ساخت مقاله (editor)");
int article1 = EntityId(created1.Body);
Send(Req("POST", "/articles", editorToken, new() { ["title"] = "الگوهای طراحی در NET.", ["body"] = "متن مقاله‌ی دوم برای نمونه‌گیری." }), "ساخت مقاله‌ی دوم");
Send(Req("POST", "/articles", editorToken, new() { ["title"] = "ک", ["body"] = "ک" }), "عنوان/بدنه‌ی خیلی کوتاه (422)");

// انتشار از طریق admin (در دمو: publish با update مسیر — به‌روزرسانی وضعیت توسط editor)
Send(Req("GET", "/articles", body: new() { ["page"] = "1" }), "لیست مقاله‌های منتشرشده — هنوز خالی (draft)");

// ۴) ویرایش با Policy: نویسنده‌ی خودش
Send(Req("PUT", $"/articles/{article1}", editorToken, new() { ["title"] = "آموزش C# از صفر تا کدنویسی واقعی", ["body"] = "نسخه‌ی ویرایش‌شده‌ی مقاله با محتوای کامل‌تر." }), "ویرایش مقاله توسط نویسنده‌ی خودش");
Send(Req("PUT", $"/articles/{article1}", readerToken, new() { ["title"] = "دست ناخواسته", ["body"] = "تلاش برای ویرایش مقاله‌ی دیگری" }), "ویرایش توسط غیرنویسنده (403)");

// ۵) انتشار (admin dashboard از مسیر cms داخلی) + دیدگاه‌ها
cms.Publish(article1);   // انتشار مستقیم برای ادامه‌ی سناریو (معادل POST /articles/{id}/publish)
Print($"\n※ مقاله {article1} منتشر شد (publish داخلی)");
Send(Req("GET", "/articles", body: new() { ["page"] = "1" }), "لیست مقاله‌های منتشرشده");

var c1 = Send(Req("POST", $"/articles/{article1}/comments", readerToken, new() { ["text"] = "مقاله‌ی فوق‌العاده‌ای بود!" }), "ثبت دیدگاه");
var c2 = Send(Req("POST", $"/articles/{article1}/comments", readerToken, new() { ["text"] = "تبلیغ فروشگاه تقلبی ..." }), "دیدگاه مشکوک (spam)");
Send(Req("POST", $"/articles/{article1}/comments", readerToken, new() { ["text"] = "!!" }), "دیدگاه خیلی کوتاه (422)");

// ۶) moderate — فقط admin
Send(Req("PATCH", $"/comments/{EntityId(c1.Body, "comment")}/moderate", editorToken, new() { ["decision"] = "approve" }), "moderate توسط editor (403)");
Send(Req("PATCH", $"/comments/{EntityId(c1.Body, "comment")}/moderate", adminToken, new() { ["decision"] = "approve" }), "تأیید دیدگاه توسط admin");
Send(Req("PATCH", $"/comments/{EntityId(c2.Body, "comment")}/moderate", adminToken, new() { ["decision"] = "reject" }), "رد دیدگاه spam توسط admin");

// ۷) لایک
Send(Req("POST", $"/articles/{article1}/like", readerToken), "لایک مقاله");
Send(Req("POST", $"/articles/{article1}/like", readerToken), "لایک دوباره (toggle-off)");
Send(Req("POST", $"/articles/{article1}/like", readerToken), "لایک مجدد");
Send(Req("POST", "/articles/99/like", readerToken), "لایک مقاله‌ی ناموجود (404)");

// ۸) داشبورد — فقط admin
Send(Req("GET", "/admin/dashboard", readerToken), "داشبورد توسط reader (403)");
Send(Req("GET", "/admin/dashboard", adminToken), "داشبورد admin");

// ۹) حذف نرم + 404
var created3 = cms.CreateArticle(2, "مقاله‌ی آزمایشی برای حذف", "این مقاله برای نمایش soft-delete ساخته شد.");
int article3 = created3.Id;
Send(Req("DELETE", $"/articles/{article3}", editorToken), "حذف نرم مقاله توسط نویسنده");
Send(Req("DELETE", $"/articles/{article1}", readerToken), "حذف توسط غیرنویسنده (403)");
Send(Req("GET", "/unknown/path"), "مسیر ناشناخته (404)");

// ─── پردازش صف Jobها ───
Print("\n──────── پردازش صف Jobها (Queue#169 / Job#170 / Retry#174) ────────");
container.Get<JobQueue>().WorkAll(name => Print("  [worker] " + name));

// ─── گزارش پایانی ───
Print("\n──────── لاگ دسترسی به درخواست‌ها ────────");
Print($"{"METHOD",-7} {"PATH",-32} {"STATUS",7} {"MS",5}");
foreach (var (m, p, s, ms) in app.AccessLog)
    Print($"{m,-7} {p,-32} {s,7} {ms,5}");

Print("\n──────── رویدادهای audit (Event#11-13 + Logger) ────────");
foreach (var e in container.Get<EventBus>().DispatchedLog)
    Print($"  • {e.name}: {e.payload}");

Print("\n──────── سیستم‌های فعال minifw ────────");
var systems = new (string name, string desc)[]
{
    ("Routing#1",              "مسیریابی GET/POST/PUT/PATCH/DELETE + پارامتر مسیر"),
    ("Request#3 / Response#4", "مدل پیام HTTP با کد وضعیت و بدنه"),
    ("Middleware#5",           "پایپ‌لاین Onion: AccessLog → RateLimiter → Auth → Router"),
    ("Controller#6",          "هندلر هر مسیر به‌صورت متد جدا"),
    ("Container#7 / DI#8",     "کانتینتر دستی با Bind/Singleton و تزریق وابستگی"),
    ("Config#9 / Env#10",      "بارگذاری تنظیمات از .env"),
    ("Event#11-13",            "EventBus با Observer و لاگ dispatch"),
    ("Lifecycle#14",          "جریان درخواست: middleware → router → handler → response"),
    ("Exception#15",           "HttpException → 401/403/404/422 و هندلر مرکزی"),
    ("Auth#21-25 + Token#28",  "ثبت‌نام/ورود/توکن شبیه‌سازی‌شده"),
    ("Role#35 / Permission#36", "enum نقش + جدول اکشن→حداقل نقش"),
    ("Policy#37",              "قاعده‌ی نویسنده‌ی خودش برای update/delete"),
    ("RateLimiter#39",         "سقف درخواست در ثانیه (429)"),
    ("Article#57 / Slug#72",   "مقاله با draft/publish + ساخت slug"),
    ("Comment#60 / Like#61",   "دیدگاه و لایک toggle"),
    ("Moderation#66",          "بازبینی دیدگاه فقط توسط admin"),
    ("Repository#128",         "IRepository<T> درون‌حافظه‌ای"),
    ("Validation#134",         "Validator با پیام فارسی → 422"),
    ("Pagination#138",         "صفحه‌بندی GET /articles?page=N"),
    ("SoftDelete#147",         "حذف نرم با پرچم Deleted"),
    ("Queue#169 / Job#170",    "صف کار و worker"),
    ("Retry#174",              "تلاش مجدد job شکست‌خورده"),
    ("Logger/Audit",           "لاگ دسترسی + audit trail"),
};
foreach (var (n, d) in systems) Print($"  ✓ {n,-26} — {d}");

Print($"\nجمع‌بندی: {app.AccessLog.Count} درخواست، {container.Get<EventBus>().DispatchedLog.Count} رویداد، {systems.Length} سیستم فعال.");

// ذخیره‌ی خروجی در demo-output.txt
File.WriteAllText("demo-output.txt", sb.ToString());
Console.WriteLine("\n[خروجی در demo-output.txt ذخیره شد]");
