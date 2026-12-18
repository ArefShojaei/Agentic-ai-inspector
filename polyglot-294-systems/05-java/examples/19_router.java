// درس ۱۹: الگوی زمینه — Routing System (#1) با Pattern Matching
// اجرا: java examples/19_router.java
//
// فایل زمینه:  $app->get('/users', [UserController::class, 'index']);
// معادل جاوا:  router.get("/users", ctx -> "...")  — با مسیرهای پارامتری {id}

import java.util.*;
import java.util.regex.*;

public class Router {

    // ---- مدل‌های HTTP (Request#3 / Response#4 ساده‌شده) ----
    record Req(String method, String path, Map<String, String> body) { }
    record Res(int status, String body) {
        static Res ok(String body)   { return new Res(200, body); }
        static Res notFound()         { return new Res(404, "404 — مسیر پیدا نشد"); }
    }

    @FunctionalInterface
    interface Handler { Res handle(Req req, Map<String, String> params); }

    // ---- ساختار مسیر ثبت‌شده ----
    record Route(String method, Pattern regex, List<String> paramNames, Handler handler) { }

    private final List<Route> routes = new ArrayList<>();

    // '/articles/{id}/comments' → regex با گروه‌های نامدار
    private Route compile(String method, String pattern, Handler handler) {
        List<String> names = new ArrayList<>();
        String[] parts = pattern.split("/");           // "/users" → ["", "users"]
        StringBuilder re = new StringBuilder("^");
        for (int i = 0; i < parts.length; i++) {
            String part = parts[i];
            if (part.startsWith("{") && part.endsWith("}")) {
                names.add(part.substring(1, part.length() - 1));
                re.append("([^/]+)");
            } else if (!part.isEmpty()) {
                re.append(Pattern.quote(part));
            }
            if (i < parts.length - 1) re.append("/");
        }
        re.append("$");
        return new Route(method, Pattern.compile(re.toString()), names, handler);
    }

    // ثبت مسیر — chainable: router.get(...).post(...)
    public Router get(String p, Handler h)    { routes.add(compile("GET", p, h));    return this; }
    public Router post(String p, Handler h)   { routes.add(compile("POST", p, h));   return this; }
    public Router put(String p, Handler h)    { routes.add(compile("PUT", p, h));    return this; }
    public Router delete(String p, Handler h) { routes.add(compile("DELETE", p, h)); return this; }

    // ---- تطبیق و اجرا (dispatch) ----
    public Res dispatch(Req req) {
        for (Route r : routes) {
            if (!r.method().equals(req.method())) continue;
            Matcher m = r.regex().matcher(req.path());
            if (!m.matches()) continue;
            Map<String, String> params = new HashMap<>();
            for (int i = 0; i < r.paramNames().size(); i++) {
                params.put(r.paramNames().get(i), m.group(i + 1));
            }
            return r.handler().handle(req, params);   // اجرای کنترلر
        }
        return Res.notFound();                        // هیچ مسیری مطابقت نکرد
    }

    public static void main(String[] args) {
        Router router = new Router();

        router
            .get("/users",             (req, p) -> Res.ok("[GET] لیست کاربران"))
            .get("/users/{id}",        (req, p) -> Res.ok("[GET] پروفایل کاربر " + p.get("id")))
            .post("/users",            (req, p) -> Res.ok("[POST] ساخت کاربر " + req.body().get("name")))
            .put("/users/{id}",        (req, p) -> Res.ok("[PUT] ویرایش کاربر " + p.get("id")))
            .delete("/users/{id}",     (req, p) -> Res.ok("[DELETE] حذف کاربر " + p.get("id")))
            .get("/articles/{id}/comments",
                 (req, p) -> Res.ok("[GET] دیدگاه‌های مقاله " + p.get("id")));

        // شبیه‌سازی درخواست‌ها
        List<Req> requests = List.of(
            new Req("GET",    "/users", Map.of()),
            new Req("GET",    "/users/42", Map.of()),
            new Req("POST",   "/users", Map.of("name", "سارا")),
            new Req("DELETE", "/users/42", Map.of()),
            new Req("GET",    "/articles/7/comments", Map.of()),
            new Req("GET",    "/unknown/path", Map.of())          // → 404
        );

        for (Req req : requests) {
            Res res = router.dispatch(req);
            System.out.printf("  %-7s %-28s → %d  %s%n",
                req.method(), req.path(), res.status(), res.body());
        }
    }
}
