package com.minihttp;

/** نقطه‌ی شروع MiniHTTP — پیکربندی و راه‌اندازی */
public class Main {

    public static void main(String[] args) throws Exception {
        // ── پیکربندی از آرگومان‌ها: --port N --root DIR ──
        int port = 8080;
        String webRoot = "webroot";
        for (int i = 0; i < args.length - 1; i++) {
            if (args[i].equals("--port")) port = Integer.parseInt(args[i + 1]);
            if (args[i].equals("--root")) webRoot = args[i + 1];
        }

        // ── ساخت router و اپ دمو ──
        var router = new com.minihttp.router.Router();
        com.minihttp.demo.NotesApp.register(router);            // مسیرهای /api/...
        com.minihttp.staticfiles.StaticFileHandler.register(router, webRoot);

        // ── زنجیره‌ی middleware: logging → timing → CORS → router ──
        var handler = com.minihttp.middleware.Middleware.chain(
                router::dispatch,
                com.minihttp.middleware.Middleware.logging(),
                com.minihttp.middleware.Middleware.timing(),
                com.minihttp.middleware.Middleware.cors());

        // ── سرور + graceful shutdown روی Ctrl+C ──
        var server = new Server(port, 16, handler);
        Runtime.getRuntime().addShutdownHook(new Thread(() -> {
            System.out.println("[main] سیگنال خروج دریافت شد — graceful shutdown…");
            server.stop();
        }, "shutdown-hook"));

        server.start();
        System.out.println("MiniHTTP روی http://localhost:" + port + " بالا آمد");
        System.out.println("  صفحه‌ی دمو:        curl http://localhost:" + port + "/");
        System.out.println("  API یادداشت‌ها:    curl http://localhost:" + port + "/api/notes");
        System.out.println("برای توقف: Ctrl+C");
    }
}
