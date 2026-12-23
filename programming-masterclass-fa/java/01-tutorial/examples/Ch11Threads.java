// Ch11Threads.java — Thread، synchronized، volatile، memory visibility، ExecutorService
// javac Ch11Threads.java && java Ch11Threads
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.Callable;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.Future;
import java.util.concurrent.ThreadLocalRandom;
import java.util.concurrent.atomic.AtomicLong;

public class Ch11Threads {

    // ── race condition: بدون همگام‌سازی، ++ سه گام دارد (read/add/write) ──
    static class UnsafeCounter {
        long count = 0;
        void inc() { count++; }                 // نه thread-safe!
    }
    static class SafeCounter {
        private long count = 0;
        synchronized void inc() { count++; }    // mutex + visibility با هم
        synchronized long get() { return count; }
    }

    // ── volatile: پرچم توقف — visibility بدون mutex ──
    static class Worker implements Runnable {
        private volatile boolean running = true;   // بدون volatile ممکن است هرگز دیده نشود!
        void stop() { running = false; }
        @Override public void run() {
            long spins = 0;
            while (running) spins++;    // busy-loop برای نمایش visibility
            System.out.println("  worker متوقف شد پس از " + spins + " حلقه");
        }
    }

    public static void main(String[] args) throws Exception {
        // ── Thread ساده ──
        Thread t = new Thread(() -> {
            System.out.println("سلام از thread: " + Thread.currentThread().getName());
        }, "worker-1");
        t.start();     // نه run()! run مستقیم thread جدید نمی‌سازد
        t.join();
        System.out.println("thread پیوست شد (join)");

        // ── اثبات race ──
        UnsafeCounter unsafe = new UnsafeCounter();
        Thread a = new Thread(() -> { for (int i = 0; i < 100_000; i++) unsafe.inc(); });
        Thread b = new Thread(() -> { for (int i = 0; i < 100_000; i++) unsafe.inc(); });
        a.start(); b.start(); a.join(); b.join();
        System.out.println("نتیجه‌ی ناامن: " + unsafe.count + " از 200000 (معمولاً کمتر!)");

        // ── راه‌حل ۱: synchronized ──
        SafeCounter safe = new SafeCounter();
        Thread c = new Thread(() -> { for (int i = 0; i < 100_000; i++) safe.inc(); });
        Thread d = new Thread(() -> { for (int i = 0; i < 100_000; i++) safe.inc(); });
        c.start(); d.start(); c.join(); d.join();
        System.out.println("نتیجه‌ی synchronized: " + safe.get() + " ✓");

        // ── راه‌حل ۲: atomic بدون lock ──
        AtomicLong atomic = new AtomicLong();
        Thread e = new Thread(() -> { for (int i = 0; i < 100_000; i++) atomic.incrementAndGet(); });
        Thread f = new Thread(() -> { for (int i = 0; i < 100_000; i++) atomic.incrementAndGet(); });
        e.start(); f.start(); e.join(); f.join();
        System.out.println("نتیجه‌ی AtomicLong: " + atomic.get() + " ✓");

        // ── volatile visibility ──
        Worker w = new Worker();
        Thread wt = new Thread(w, "volatile-worker");
        wt.start();
        Thread.sleep(50);     // کمی صبر تا busy-loop راه بیفتد
        w.stop();
        wt.join();

        // ── Callable + ExecutorService ──
        Callable<Integer> task = () -> {
            Thread.sleep(100);           // شبیه‌سازی I/O
            return ThreadLocalRandom.current().nextInt(100);
        };
        // try-with-resources روی pool (از Java 19): shutdown + awaitTermination خودکار
        try (ExecutorService pool = Executors.newFixedThreadPool(4)) {
            List<Future<Integer>> futures = new ArrayList<>();
            for (int i = 0; i < 6; i++) futures.add(pool.submit(task));
            int sum = 0;
            for (Future<Integer> fu : futures) sum += fu.get();   // صبر برای نتیجه
            System.out.println("مجموع نتایج Future: " + sum);
        }

        System.out.println("\nخلاصه: volatile فقط visibility؛ synchronized و atomic");
        System.out.println("همچنین correctness و atomic-بودن چند-operation را می‌دهند.");
    }
}
