package com.minihttp.router;

import java.util.ArrayList;
import java.util.List;

import com.minihttp.http.HttpRequest;
import com.minihttp.http.HttpResponse;

/**
 * Router: جدول route ها با تطبیق «متد + مسیر».
 * پشتیبانی از پارامتر مسیر: مسیر "/api/notes/:id" با "/api/notes/42" تطبیق می‌شود
 * و req.pathParam("id") == "42".
 */
public class Router {

    private record Route(String method, String[] segments, Handler handler) {}

    private final List<Route> routes = new ArrayList<>();
    private Handler fallback;   // وقتی هیچ route ای نخورد — معمولاً سرو فایل استاتیک

    public void get(String path, Handler h)    { add("GET", path, h); }
    public void post(String path, Handler h)   { add("POST", path, h); }
    public void put(String path, Handler h)    { add("PUT", path, h); }
    public void delete(String path, Handler h) { add("DELETE", path, h); }

    /** وقتی هیچ route ای با مسیر نخورد (catch-all — مثلاً فایل استاتیک) */
    public void fallback(Handler h) { this.fallback = h; }

    private void add(String method, String path, Handler h) {
        routes.add(new Route(method, split(path), h));
    }

    private static String[] split(String path) {
        String p = path.startsWith("/") ? path.substring(1) : path;
        if (p.isBlank()) return new String[0];
        return p.split("/");
    }

    /** dispatch: تطبیق و اجرا؛ اگر چیزی نخورد 404 (یا 405 برای متد اشتباه) */
    public void dispatch(HttpRequest req, HttpResponse res) throws Exception {
        String[] incoming = split(req.path());
        boolean pathMatched = false;

        for (Route r : routes) {
            var params = match(r.segments(), incoming);
            if (params == null) continue;
            pathMatched = true;
            if (!r.method().equals(req.method())) continue;   // مسیر هست ولی متد فرق دارد

            params.forEach(req::setPathParam);                // :param ها تزریق می‌شوند
            r.handler().handle(req, res);
            return;
        }

        if (pathMatched) {
            res.resetTo(HttpResponse.error(405, "Method Not Allowed",
                    "متد " + req.method() + " برای «" + req.path() + "» مجاز نیست"));
            res.header("Allow", allowedMethods(incoming));
            return;
        }
        if (fallback != null) {                    // catch-all (فایل استاتیک)
            fallback.handle(req, res);
            return;
        }
        res.resetTo(HttpResponse.notFound("مسیری با نام «" + req.path() + "» ثبت نشده است"));
    }

    private String allowedMethods(String[] incoming) {
        StringBuilder sb = new StringBuilder();
        for (Route r : routes) {
            if (match(r.segments(), incoming) != null) {
                if (!sb.isEmpty()) sb.append(", ");
                sb.append(r.method());
            }
        }
        return sb.toString();
    }

    /** تطبیق قطعه‌به‌قطعه؛ null یعنی نخورد؛ وگرنه map پارامترها */
    private static java.util.Map<String, String> match(String[] pattern, String[] actual) {
        if (pattern.length != actual.length) return null;
        java.util.Map<String, String> params = new java.util.LinkedHashMap<>();
        for (int i = 0; i < pattern.length; i++) {
            String p = pattern[i];
            if (p.startsWith(":")) {
                params.put(p.substring(1), HttpRequest.urlDecode(actual[i]));
            } else if (!p.equals(actual[i])) {
                return null;
            }
        }
        return params;
    }
}
