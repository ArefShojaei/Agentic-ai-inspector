package com.minihttp.middleware;

import com.minihttp.router.Handler;

/**
 * Middleware: پوششی دور handler بعدی — قبل و بعد از اجرا کار می‌کند.
 * الگوی «پیاز»: هر لایه دور زنجیره‌ی باقی‌مانده را می‌پوشاند.
 */
@FunctionalInterface
public interface Middleware {

    /** next را در لایه‌ی خود بپوشان */
    Handler around(Handler next);

    /**
     * ساخت pipeline: chain(handler, m1, m2) یعنی m1(m2(handler)).
     * ترتیب آرگومان: اول handler نهایی، بعد middleware ها از بیرونی به درونی.
     */
    static Handler chain(Handler last, Middleware... middlewares) {
        Handler h = last;
        for (int i = middlewares.length - 1; i >= 0; i--) {
            h = middlewares[i].around(h);
        }
        return h;
    }

    // ─────────── Middleware های آماده ───────────

    /** لاگ هر درخواست: متد، مسیر و وضعیت پاسخ */
    static Middleware logging() {
        return next -> (req, res) -> {
            System.out.printf("[log] %s %s%n", req.method(), req.rawPath());
            next.handle(req, res);
            System.out.printf("[log]   → %d%n", res.status());
        };
    }

    /** اندازه‌گیری زمان پردازش (nanoTime دقیق) + header X-Response-Time-µs */
    static Middleware timing() {
        return next -> (req, res) -> {
            long t0 = System.nanoTime();
            next.handle(req, res);
            long micros = (System.nanoTime() - t0) / 1_000;
            res.header("X-Response-Time-µs", String.valueOf(micros));
            if (micros > 50_000)                          // هشدار کندی
                System.out.printf("[timing] کند! %s → %,dµs%n", req.path(), micros);
        };
    }

    /** CORS: اجازه‌ی خواندن API از دامنه‌ی دیگر (مرورگرها این header ها را می‌خواهند) */
    static Middleware cors() {
        return next -> (req, res) -> {
            res.header("Access-Control-Allow-Origin", "*");
            res.header("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS");
            res.header("Access-Control-Allow-Headers", "Content-Type, Authorization");
            // preflight: مرورگر قبل از POST/DELETE یک OPTIONS می‌فرستد
            if (req.method().equals("OPTIONS")) {
                res.status(204, "No Content");
                return;
            }
            next.handle(req, res);
        };
    }
}
