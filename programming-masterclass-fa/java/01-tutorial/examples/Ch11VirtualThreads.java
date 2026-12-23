// Ch11VirtualThreads.java — Virtual Threads (Java 21): میلیون‌ها task سبک I/O
// javac Ch11VirtualThreads.java && java Ch11VirtualThreads
import java.time.Duration;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.ThreadLocalRandom;
import java.util.concurrent.atomic.AtomicInteger;

public class Ch11VirtualThreads {

    public static void main(String[] args) throws Exception {
        // ── مقایسه‌ی عددی: thread پلتفرمی گران است، virtual thread تقریباً رایگان ──
        final int TASKS = 5_000;
        System.out.println("می‌خواهیم " + TASKS + " task که هرکدام ~۱۰۰ms «منتظر I/O» می‌مانند اجرا کنیم…");

        // ۱) با thread pool پلتفرمی (۱۰۰ thread): بقیه در صف می‌مانند و پشت‌سرهم اجرا می‌شوند
        long t0 = System.nanoTime();
        try (ExecutorService platform = Executors.newFixedThreadPool(100)) {
            for (int i = 0; i < TASKS; i++) platform.submit(Ch11VirtualThreads::ioBoundWork);
        }
        long t1 = System.nanoTime();
        System.out.printf("پلتفرمی (pool=100): %d ms%n", (t1 - t0) / 1_000_000);

        // ۲) با virtual thread per task: همه‌ی task ها «همزمان» منتظر I/O می‌مانند
        t0 = System.nanoTime();
        try (ExecutorService virtual = Executors.newVirtualThreadPerTaskExecutor()) {
            for (int i = 0; i < TASKS; i++) virtual.submit(Ch11VirtualThreads::ioBoundWork);
        }
        t1 = System.nanoTime();
        System.out.printf("Virtual threads:     %d ms%n", (t1 - t0) / 1_000_000);

        // ── راه‌های ساخت ──
        Thread vt = Thread.ofVirtual().name("my-vt-").start(() ->
                System.out.println("  «" + Thread.currentThread() + "»"));
        vt.join();

        Thread.startVirtualThread(() ->
                System.out.println("  startVirtualThread: میان‌بر سریع"));
        Thread.sleep(200);

        // ── نکته: carrier thread و نام‌گذاری برای دیباگ ──
        var byThread = Thread.ofVirtual().name("worker-", 0);
        byThread.start(() -> System.out.println("  نام‌گذاری: " + Thread.currentThread()));
        Thread.sleep(200);

        // ── آیا این thread ها واقعاً «virtual»ند؟ ──
        System.out.println("isVirtual: " + Thread.currentThread().isVirtual()
                + " (main پلتفرمی است)");

        AtomicInteger done = new AtomicInteger();
        try (var ex = Executors.newVirtualThreadPerTaskExecutor()) {
            for (int i = 0; i < 100_000; i++) {          // ۱۰۰ هزار! سعی کنید با پلتفرمی…
                ex.submit(() -> {
                    try {
                        Thread.sleep(Duration.ofMillis(50));  // block ارزان
                    } catch (InterruptedException ie) {
                        Thread.currentThread().interrupt();
                    }
                    done.incrementAndGet();
                });
            }
        }
        System.out.println("۱۰۰,۰۰۰ virtual task کامل شد: " + done.get());

        System.out.println("\nقواعد طلایی virtual threads:");
        System.out.println("  ۱) برای I/O-bound عالی؛ برای CPU-bound بی‌فایده (همان تعداد core)");
        System.out.println("  ۲) pool نکنید — هر task یک virtual thread");
        System.out.println("  ۳) synchronized طولانی، carrier را قفل می‌کند (ReentrantLock جایگزین)");
        System.out.println("  ۴) ThreadLocal سنگین با میلیون‌ها thread = حافظه‌بلع");
    }

    // شبیه‌سازی کار I/O-bound: block شدن thread
    static void ioBoundWork() {
        try {
            Thread.sleep(100);
        } catch (InterruptedException e) {
            Thread.currentThread().interrupt();
        }
    }
}
