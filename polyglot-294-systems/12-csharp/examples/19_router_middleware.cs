// درس ۱۹: Mini Router — الگوی Routing#1 و Middleware#5
// Router با Dictionary + pattern matching؛ Middleware با composition از Func ها.
// اجرا: dotnet run -- 19

namespace Examples;

// مدل‌های ساده‌ی HTTP (Request#3 / Response#4)
public record HttpRequest(string Method, string Path, string? Body = null, int UserId = 0);
public record HttpResponse(int Status, string Body);

public static class Lesson19
{
    // ── Router#1: نگاشت (method, path) → handler ──
    class Router
    {
        // کلید مرکب: "GET /users" — الگوی رایج برای Dictionary
        private readonly Dictionary<string, Func<HttpRequest, HttpResponse>> _routes = new();

        public void Map(string method, string path, Func<HttpRequest, HttpResponse> handler)
            => _routes[$"{method} {path}"] = handler;

        // مسیرهای پارامتری مثل /users/{id} را به‌صورت prefix جدا نگه می‌داریم
        private readonly List<(string prefix, Func<HttpRequest, string, HttpResponse> handler)> _paramRoutes = new();

        public void MapParam(string prefix, Func<HttpRequest, string, HttpResponse> handler)
            => _paramRoutes.Add((prefix, handler));

        public (HttpResponse response, bool found) Dispatch(HttpRequest req)
        {
            // اول مسیر دقیق، بعد مسیر پارامتری
            if (_routes.TryGetValue($"{req.Method} {req.Path}", out var h))
                return (h(req), true);

            foreach (var (prefix, ph) in _paramRoutes)
                if (req.Path.StartsWith(prefix))
                    return (ph(req, req.Path[prefix.Length..]), true);

            return (new HttpResponse(404, $"مسیر '{req.Path}' یافت نشد"), false);
        }
    }

    // ── Middleware#5: composition به سبک Onion ──
    // امضای هر middleware: (request, next) → response
    private static HttpResponse Log(HttpRequest req, Func<HttpResponse> next)
    {
        Console.WriteLine($"  [log] {req.Method} {req.Path} → شروع");
        var res = next();
        Console.WriteLine($"  [log] وضعیت نهایی: {res.Status}");
        return res;
    }

    private static HttpResponse Auth(HttpRequest req, Func<HttpResponse> next)
    {
        if (req.UserId == 0)
            return new HttpResponse(401, "ابتدا وارد شوید");   // زنجیره را قطع می‌کند
        return next();
    }

    // ساخت pipeline: از آخر به اول compose می‌کنیم
    private static Func<HttpRequest, HttpResponse> Compose(
        Func<HttpRequest, Func<HttpResponse>, HttpResponse> outer,
        Func<HttpRequest, HttpResponse> inner)
        => req => outer(req, () => inner(req));

    public static void Run()
    {
        var router = new Router();
        router.Map("GET", "/health", _ => new HttpResponse(200, "OK"));
        router.Map("GET", "/profile", req => new HttpResponse(200, $"پروفایل کاربر {req.UserId}"));
        router.MapParam("/users/", (req, id) => new HttpResponse(200, $"کاربر شماره {id}"));

        // pipeline: log → auth → router
        Func<HttpRequest, HttpResponse> app = req => router.Dispatch(req).response;
        app = Compose(Auth, app);
        app = Compose(Log, app);

        Console.WriteLine("─ درخواست بدون لاگین (401 از Auth):");
        Console.WriteLine(app(new HttpRequest("GET", "/profile")).Status);

        Console.WriteLine("─ درخواست با لاگین:");
        Console.WriteLine(app(new HttpRequest("GET", "/profile", UserId: 7)).Body);

        Console.WriteLine("─ مسیر پارامتری:");
        Console.WriteLine(app(new HttpRequest("GET", "/users/42")).Body);

        Console.WriteLine("─ 404:");
        var (res, found) = router.Dispatch(new HttpRequest("POST", "/nope"));
        Console.WriteLine($"found={found} → {res.Status}: {res.Body}");
    }
}
