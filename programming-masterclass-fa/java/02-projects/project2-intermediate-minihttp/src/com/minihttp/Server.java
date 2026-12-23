package com.minihttp;

import java.io.IOException;
import java.net.ServerSocket;
import java.net.Socket;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.TimeUnit;

import com.minihttp.http.HttpRequest;
import com.minihttp.http.HttpResponse;
import com.minihttp.router.Handler;

/**
 * هسته‌ی سرور: accept-loop + thread pool.
 * هر اتصال TCP به یک worker سپرده می‌شود که درخواست‌های HTTP آن را می‌خواند.
 */
public class Server {

    private final int port;
    private final int poolSize;
    private final Handler rootHandler;

    private volatile boolean running = false;
    private ServerSocket serverSocket;
    private ExecutorService pool;

    public Server(int port, int poolSize, Handler rootHandler) {
        this.port = port;
        this.poolSize = poolSize;
        this.rootHandler = rootHandler;
    }

    /** راه‌اندازی — blocking نمی‌ماند (accept در thread جدا) */
    public void start() throws IOException {
        serverSocket = new ServerSocket(port);
        running = true;
        // thread pool با صف نامحدود؛ در production باید bounded + rejection policy داشت
        pool = Executors.newFixedThreadPool(poolSize);
        // جایگزین مدرن (Java 21) برای I/O سنگین:
        //   pool = Executors.newVirtualThreadPerTaskExecutor();

        Thread acceptor = new Thread(this::acceptLoop, "acceptor");
        acceptor.setDaemon(false);
        acceptor.start();
    }

    private void acceptLoop() {
        while (running) {
            try {
                Socket client = serverSocket.accept();     // بلاک تا اتصال جدید
                pool.submit(() -> handleConnection(client));
            } catch (IOException e) {
                if (running) {
                    System.err.println("[server] خطای accept: " + e.getMessage());
                }
                // اگر running=false باشد یعنی stop() عمداً socket را بسته — حلقه تمام
            }
        }
        System.out.println("[server] accept-loop تمام شد");
    }

    /** هر اتصال: حلقه‌ی keep-alive تا client ببندد یا timeout شود */
    private void handleConnection(Socket client) {
        String peer = client.getRemoteSocketAddress().toString();
        try (client) {
            client.setSoTimeout(10_000);                   // اگر ۱۰ ثانیه خبری نشد، ببند
            while (running) {
                HttpRequest req;
                try {
                    req = HttpRequest.parse(client.getInputStream(), peer);
                } catch (HttpRequest.EmptyRequestException e) {
                    return;                                 // اتصال بسته شد
                } catch (java.net.SocketTimeoutException e) {
                    return;                                 // سکوت طولانی keep-alive — ببند
                } catch (IOException | HttpRequest.ParseException e) {
                    // درخواست خراب: پاسخ سریع 400 و بستن اتصال
                    try {
                        HttpResponse.badRequest(e.getMessage()).writeTo(client.getOutputStream());
                    } catch (IOException ignored) {}
                    return;
                }
                var res = new HttpResponse();
                try {
                    rootHandler.handle(req, res);
                } catch (Exception e) {                     // باگ handler نباید سرور را بکشد
                    System.err.println("[server] خطای handler: " + e);
                    res.resetTo(HttpResponse.internalError("خطای داخلی: " + e));
                }
                // HTTP/1.1 = keep-alive پیش‌فرض؛ مگر client خلافش را بخواهد
                boolean keepAlive = req.isKeepAlive();
                res.header("Connection", keepAlive ? "keep-alive" : "close");
                res.writeTo(client.getOutputStream());
                if (!keepAlive) return;
            }
        } catch (IOException e) {
            System.err.println("[server] خطای اتصال " + peer + ": " + e.getMessage());
        }
    }

    /** توقف نرم: بستن socket (بیدارکردن accept) + مهلت‌دادن به worker ها */
    public void stop() {
        running = false;
        try {
            if (serverSocket != null) serverSocket.close();
        } catch (IOException ignored) {}
        if (pool != null) {
            pool.shutdown();
            try {
                if (!pool.awaitTermination(5, TimeUnit.SECONDS)) {
                    System.err.println("[server] worker ها در ۵ ثانیه تمام نشدند — shutdownNow");
                    pool.shutdownNow();
                }
            } catch (InterruptedException e) {
                pool.shutdownNow();
                Thread.currentThread().interrupt();
            }
        }
        System.out.println("[server] متوقف شد");
    }
}
