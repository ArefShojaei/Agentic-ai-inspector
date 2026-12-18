// درس ۲۱: الگوی زمینه — Middleware System (#5) با Function Composition
// اجرا: java examples/21_middleware.java
//
// Middleware = لایه‌ای قبل/بعد کنترلر؛ در جاوا با Function<Req,Res> composition.
// الگوی «پیاز» (onion): هر لایه درخواست را می‌گیرد، کاری می‌کند و پاسخ را پس می‌دهد.

import java.util.*;
import java.util.function.Function;

public class Middleware {

    // ---- مدل ساده Request/Response ----
    record Req(String ip, String token, String body) { }
    record Res(int status, String body) {
        static Res ok(String body)   { return new Res(200, body); }
        static Res deny(int code, String why) { return new Res(code, why); }
    }

    // کنترلر: تابعی از درخواست به پاسخ
    @FunctionalInterface
    interface Endpoint extends Function<Req, Res> { }

    // Middleware: یک لایه که endpoint را «تقویت‌شده» برمی‌گرداند
    @FunctionalInterface
    interface Layer {
        Endpoint wrap(Endpoint next);

        // composition: اول this اجرا می‌شود، بعدِ next
        default Layer andThen(Layer after) {
            return next -> wrap(after.wrap(next));
        }
    }

    // ---- لایه‌های آماده ----
    static Layer logger = next -> req -> {
        Res res = next.apply(req);                       // بقیه‌ی زنجیره اجرا شود
        System.out.println("  [logger] درخواست از " + req.ip() + " → " + res.status());
        return res;
    };

    static Layer rateLimiter = next -> req -> {
        if (req.ip().equals("1.2.3.4")) {                // RateLimiter#39 ساده
            System.out.println("  [rateLimiter] مسدود: " + req.ip());
            return Res.deny(429, "429 — درخواست بیش از حد");
        }
        return next.apply(req);
    };

    static Layer auth = next -> req -> {
        if (req.token() == null || req.token().isBlank()) {
            return Res.deny(401, "401 — ابتدا وارد شوید");
        }
        System.out.println("  [auth] توکن پذیرفته شد");
        return next.apply(req);
    };

    // ---- Pipeline: زنجیره‌ی middleware + کنترلر ----
    public static void main(String[] args) {
        Endpoint controller = req -> Res.ok("محتوای اصلی برای " + req.body());

        // زنجیره: logger → rateLimiter → auth → controller
        Endpoint pipeline = logger
            .andThen(rateLimiter)
            .andThen(auth)
            .wrap(controller);

        List<Req> requests = List.of(
            new Req("5.5.5.5", "token-123", "کاربر عادی"),
            new Req("5.5.5.5", null,         "بدون توکن"),     // → 401
            new Req("1.2.3.4", "token-123", "کاربر مشکل‌ساز") // → 429
        );

        for (Req req : requests) {
            System.out.println("درخواست از " + req.ip());
            Res res = pipeline.apply(req);
            System.out.println("  پاسخ نهایی: " + res.status() + " — " + res.body() + "\n");
        }
    }
}
