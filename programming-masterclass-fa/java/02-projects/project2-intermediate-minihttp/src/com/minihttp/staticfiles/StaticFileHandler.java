package com.minihttp.staticfiles;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Map;

import com.minihttp.http.HttpRequest;
import com.minihttp.http.HttpResponse;
import com.minihttp.router.Router;

/**
 * سرو فایل استاتیک از webroot — با دفاع مسیری!
 * «../» نباید بتواند از ریشه بیرون بزند (path traversal).
 */
public final class StaticFileHandler {

    /** پسوند → MIME (برای Content-Type مرورگر) */
    private static final Map<String, String> MIME = Map.ofEntries(
            Map.entry("html", "text/html; charset=utf-8"),
            Map.entry("htm",  "text/html; charset=utf-8"),
            Map.entry("css",  "text/css; charset=utf-8"),
            Map.entry("js",   "application/javascript; charset=utf-8"),
            Map.entry("json", "application/json; charset=utf-8"),
            Map.entry("txt",  "text/plain; charset=utf-8"),
            Map.entry("png",  "image/png"),
            Map.entry("jpg",  "image/jpeg"),
            Map.entry("jpeg", "image/jpeg"),
            Map.entry("gif",  "image/gif"),
            Map.entry("svg",  "image/svg+xml"),
            Map.entry("ico",  "image/x-icon"),
            Map.entry("pdf",  "application/pdf"));

    private final Path root;

    private StaticFileHandler(Path root) {
        this.root = root.toAbsolutePath().normalize();
    }

    /** GET / → index.html ؛ بقیه‌ی مسیرها از طریق fallback سرو می‌شوند */
    public static void register(Router router, String webRoot) {
        var h = new StaticFileHandler(Path.of(webRoot));
        router.get("/", h::serveIndex);
        router.fallback(h::serve);            // آخر ثبت می‌شود؛ یعنی هیچ route ای نخورد
    }

    private void serveIndex(HttpRequest req, HttpResponse res) throws IOException {
        serveFile("index.html", res);
    }

    private void serve(HttpRequest req, HttpResponse res) throws IOException {
        if (!req.method().equals("GET")) {   // استاتیک فقط GET
            res.resetTo(HttpResponse.error(405, "Method Not Allowed", "فایل استاتیک فقط GET است"));
            return;
        }
        // مسیر درخواستی نسبت به ریشه
        serveFile(req.path().substring(1), res);
    }

    private void serveFile(String relative, HttpResponse res) throws IOException {
        Path target = root.resolve(relative).normalize();

        // دفاع حیاتی: مسیر نرمال‌شده باید داخل ریشه بماند
        if (!target.startsWith(root)) {
            res.resetTo(HttpResponse.error(403, "Forbidden", "دسترسی خارج از ریشه مجاز نیست"));
            return;
        }
        if (!Files.isRegularFile(target)) {
            res.resetTo(HttpResponse.notFound("فایلی با نام «" + relative + "» نیست"));
            return;
        }

        String name = target.getFileName().toString();
        int dot = name.lastIndexOf('.');
        String mime = dot > 0 ? MIME.getOrDefault(name.substring(dot + 1).toLowerCase(), "application/octet-stream")
                              : "application/octet-stream";
        res.header("Content-Type", mime)
           .header("Cache-Control", "no-cache")   // برای توسعه؛ در production: max-age
           .body(Files.readAllBytes(target));
        res.status(200, "OK");
    }
}
