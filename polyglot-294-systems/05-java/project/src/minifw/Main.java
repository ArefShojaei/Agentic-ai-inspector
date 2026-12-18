// ---------------- Main: نقطه‌ی ورود — سناریوی کامل CMS + گزارش دمو ----------------
// اجرا بعد از کامپایل: java -cp out minifw.Main
// خروجی همین اجرا در demo-output.txt ذخیره می‌شود.

package minifw;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

public class Main {
    private final Application app;
    private final StringBuilder sink;
    private final List<String[]> requestLog = new ArrayList<>();  // متد، مسیر، وضعیت، زمان

    public Main(StringBuilder sink) {
        this.sink = sink;
        this.app = new Application(sink);
    }

    /** اجرای یک درخواست و ثبت در جدول گزارش */
    private Request.Response send(String method, String path,
                                  Map<String, String> body, String token) {
        Map<String, String> full = new LinkedHashMap<>(body == null ? Map.of() : body);
        full.put("_ip", "127.0.0.1");
        long start = System.nanoTime();
        Request.Response res = app.handleAndLog(new Request(method, path, full, token));
        long ms = (System.nanoTime() - start) / 1_000_000;
        requestLog.add(new String[]{method, path, String.valueOf(res.status()), ms + "ms"});
        return res;
    }

    private void print(String line) { app.logger().raw(line); }

    /** ورود و استخراج توکن — اگر موفق نشد خطای معنادار بدهد */
    private String login(String email, String password) {
        Request.Response res = send("POST", "/login", Map.of("email", email, "password", password), null);
        String body = res.body();
        int i = body.indexOf("\"token\":\"");
        if (i < 0) throw new IllegalStateException("ورود ناموفق برای " + email + ": " + body);
        return body.substring(i + 9).split("\"")[0];
    }

    public static void main(String[] args) throws IOException {
        StringBuilder sink = new StringBuilder();
        Main demo = new Main(sink);
        demo.run();
        // ذخیره‌ی خروجی در demo-output.txt
        Path out = Path.of(args.length > 0 ? args[0] : "demo-output.txt");
        Files.writeString(out, sink.toString());
        System.out.println();
        System.out.println("(این خروجی در " + out + " ذخیره شد)");
    }

    void run() {
        print("=====================================================================");
        print("  MiniFW (Java 21) — دموی مینی‌فریم‌ورک CMS با الگوهای فایل زمینه");
        print("=====================================================================");
        print("");

        // ---------------- صحنه ۱: ثبت‌نام و ورود (Auth #21-#25) ----------------
        print("── صحنه ۱: ثبت‌نام و ورود ────────────────────────────────────────────");
        send("POST", "/register", Map.of("name", "علی", "email", "ali@example.com", "password", "secret99", "role", "WRITER"), null);
        send("POST", "/register", Map.of("name", "مینا", "email", "mina@example.com", "password", "secret99"), null);
        send("POST", "/register", Map.of("name", "مدیر", "email", "admin@example.com", "password", "admin99x", "role", "ADMIN"), null);
        // validation خطا → 422
        send("POST", "/register", Map.of("name", "ک", "email", "not-email", "password", "123"), null);
        // تکراری → 409
        send("POST", "/register", Map.of("name", "علی دوباره", "email", "ali@example.com", "password", "secret99"), null);
        // ورود
        String aliToken = login("ali@example.com", "secret99");
        send("POST", "/login", Map.of("email", "ali@example.com", "password", "wrong"), null);   // 401
        String adminToken = login("admin@example.com", "admin99x");
        login("mina@example.com", "secret99");
        print("");

        // ---------------- صحنه ۲: نوشتن و انتشار مقاله (#57/#69/#70) ----------------
        print("── صحنه ۲: مقاله‌ها ─────────────────────────────────────────────────");
        Request.Response created = send("POST", "/articles",
            Map.of("title", "آموزش جاوا ۲۱!", "body", "جاوا مدرن را از صفر یاد بگیرید."), aliToken);
        long articleId = Long.parseLong(created.body().split("\"id\":")[1].split(",")[0]);
        send("POST", "/articles", Map.of("title", "xx", "body", "short"), aliToken);              // 422
        send("POST", "/articles", Map.of("title", "مقاله‌ی دیگر", "body", "محتوای کافی است."), aliToken);
        send("POST", "/articles/{id}".replace("{id}", String.valueOf(articleId)) + "/publish", Map.of(), aliToken);
        // بدون لاگین → 401 ؛ خواننده → 403
        // خواننده → 403 (نقش کافی نیست)
        String minaToken = login("mina@example.com", "secret99");
        send("POST", "/articles", Map.of("title", "بدون توکن", "body", "این نباید موفق شود."), null);
        send("PUT", "/articles/{id}".replace("{id}", String.valueOf(articleId)),
            Map.of("title", "آموزش جاوا ۲۱ — ویرایش‌شده", "body", "..."), minaToken);             // 403 (نویسنده نیست)
        send("PUT", "/articles/{id}".replace("{id}", String.valueOf(articleId)),
            Map.of("title", "آموزش جاوا ۲۱ — ویرایش‌شده", "body", "..."), aliToken);              // 200 (نویسنده)
        print("");

        // ---------------- صحنه ۳: دیدگاه و لایک (#60/#61/#66) ----------------
        print("── صحنه ۳: دیدگاه، لایک و مدیریت ──────────────────────────────────");
        send("POST", "/articles/{id}/comments".replace("{id}", String.valueOf(articleId)),
            Map.of("text", "مقاله‌ی فوق‌العاده‌ای بود!"), minaToken);
        send("POST", "/articles/{id}/comments".replace("{id}", String.valueOf(articleId)),
            Map.of("text", "ممنون، منتظر ادامه هستیم."), minaToken);
        send("POST", "/articles/{id}/like".replace("{id}", String.valueOf(articleId)), Map.of(), minaToken);
        send("POST", "/articles/{id}/like".replace("{id}", String.valueOf(articleId)), Map.of(), minaToken); // 409
        // moderation فقط ادمین
        send("PATCH", "/comments/1/moderate", Map.of("decision", "approve"), minaToken);         // 403
        send("PATCH", "/comments/1/moderate", Map.of("decision", "approve"), adminToken);        // 200
        send("PATCH", "/comments/2/moderate", Map.of("decision", "reject"), adminToken);         // 200
        send("PATCH", "/comments/1/moderate", Map.of("decision", "badvalue"), adminToken);       // 422
        print("");

        // ---------------- صحنه ۴: لیست، داشبورد و خطاها ----------------
        print("── صحنه ۴: لیست، داشبورد، 404 و حذف نرم ──────────────────────────");
        send("GET", "/articles", Map.of(), null);
        send("GET", "/articles?page=2", Map.of("page", "2"), null);
        send("GET", "/admin/dashboard", Map.of(), aliToken);      // 403
        send("GET", "/admin/dashboard", Map.of(), adminToken);    // 200
        send("GET", "/nonexistent", Map.of(), null);              // 404
        send("DELETE", "/articles/{id}".replace("{id}", String.valueOf(articleId)), Map.of(), minaToken);  // 403
        send("DELETE", "/articles/{id}".replace("{id}", String.valueOf(articleId)), Map.of(), aliToken);    // 200 (نویسنده)
        send("GET", "/articles", Map.of(), null);                 // مقاله حذف‌شده دیگر نیست
        print("");

        // ---------------- صف کارها (#169/#174) ----------------
        print("── صف کارها (Worker + Retry) ─────────────────────────────────────");
        JobQueue queue = app.container().resolve(JobQueue.class);
        queue.push("email.digest", Map.of("to", "subscribers@site"));
        queue.workAll();
        print("  کارهای ناموفق: " + queue.failed().size() + " مورد");
        print("");

        // ---------------- گزارش نهایی ----------------
        print("═══ گزارش درخواست‌ها ═════════════════════════════════════════════");
        print(String.format("  %-7s %-38s %-7s %-6s", "متد", "مسیر", "وضعیت", "زمان"));
        print("  " + "-".repeat(60));
        for (String[] row : requestLog) {
            print(String.format("  %-7s %-38s %-7s %-6s", row[0], row[1], row[2], row[3]));
        }
        print("");

        print("═══ Audit Trail (#49) ════════════════════════════════════════════");
        for (String entry : app.logger().auditLog()) {
            print("  • " + entry);
        }
        print("");

        // ---------------- سیستم‌های فعال ----------------
        var c = app.container();
        int events = 0;
        print("═══ سیستم‌های فعال (فایل زمینه) ══════════════════════════════════");
        List<String> systems = List.of(
            "Routing#1 (Router + params)", "Request#3 / Response#4",
            "Middleware#5 (Logger + RateLimiter)", "Controller#6", "Container#7 + DI#8",
            "Config#9 + Env#10 (env.txt)", "Event#11 / Dispatcher#12 / Observer#13",
            "Lifecycle#14", "Exception Handler#15", "Auth#21-25 + Token#28",
            "Role#35 + Permission#36 + Policy#37 + Gate#38", "RateLimiter#39",
            "Audit Trail#49", "CMS#56 + Article#57", "Comment#60 + Like#61",
            "Moderation#66 + Draft#69 + Publish#70", "Slug#72",
            "Repository#128 + Pagination#138 + SoftDelete#147",
            "Queue#169 + Job#170 + Worker#171 + Retry#174 + FailedJob#175"
        );
        for (String s : systems) print("  ✓ " + s);
        print("  سرویس‌های Container: " + java.util.List.of("Logger", "EventBus", "JobQueue",
            "AuthService", "Config", "RateLimiter", "Controllers").size() + " + 3 Repository");
        print("=====================================================================");
    }
}
