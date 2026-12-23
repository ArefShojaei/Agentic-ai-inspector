// Ch11Deadlock.java — قفل‌المپ (deadlock) عمدی + پیشگیری با «ترتیب قفل»
// javac Ch11Deadlock.java && java Ch11Deadlock
// نکته: برای تحلیل deadlock واقعی در محیط production: jstack <pid>
import java.util.concurrent.TimeUnit;
import java.util.concurrent.locks.ReentrantLock;

public class Ch11Deadlock {

    // هر سناریو قفل‌های «خودش» را دارد تا یک deadlock آموزشی، سناریوی بعدی را مسموم نکند
    static final Object deadA = new Object(), deadB = new Object();
    static final Object ordA  = new Object(), ordB  = new Object();

    public static void main(String[] args) throws Exception {
        System.out.println("سناریوی ۱: deadlock واقعی (عمدی، برای آموزش!) — ۲ ثانیه صبر می‌کنیم");
        deadlockDemo();

        System.out.println("\nسناریوی ۲: همان مشکل با «ترتیب یکسان» قفل‌ها → بدون deadlock");
        orderedDemo();

        System.out.println("\nسناریوی ۳: tryLock با timeout — راه نجات عملی");
        tryLockDemo(new ReentrantLock(), new ReentrantLock());
    }

    // ── نسخه‌ی شکست‌خورده: ترتیب معکوس قفل‌ها ──
    static void deadlockDemo() throws Exception {
        // daemon: تا وقتی JVM زنده است بلاک می‌ماند اما خروج برنامه را نگه نمی‌دارد
        Thread t1 = new Thread(() -> {
            synchronized (deadA) {
                sleep(100);                     // فرصت‌دادن به t2 برای گرفتن deadB
                synchronized (deadB) {
                    System.out.println("t1 هرگز به اینجا نمی‌رسد");
                }
            }
        }, "t1-dead");
        t1.setDaemon(true);

        Thread t2 = new Thread(() -> {
            synchronized (deadB) {
                sleep(100);
                synchronized (deadA) {
                    System.out.println("t2 هم هرگز!");
                }
            }
        }, "t2-dead");
        t2.setDaemon(true);

        t1.start();
        t2.start();

        // در production این hang «ابدی» است؛ اینجا فقط برای ادامه‌ی درس timeout می‌زنیم
        t1.join(2_000);
        if (t1.isAlive()) {
            System.out.println("  → t1 هنوز زنده و بلاک‌شده است: DEADLOCK رخ داد!");
            System.out.println("  → جریان انتظار: t1 دارد deadA را نگه داشته و منتظر deadB است؛");
            System.out.println("     t2 برعکس. با jstack <pid> عبارت «Found one Java-level deadlock» را می‌بینید.");
        }
        // توجه: t1 و t2 همچنان قفل‌ها را نگه داشته‌اند؛ چون daemon اند با خروج JVM می‌میرند.
    }

    // ── نسخه‌ی درست: قانون «همیشه اول A بعد B» در همه‌ی thread ها ──
    static void orderedDemo() throws Exception {
        Thread t1 = new Thread(() -> withOrder("t1"), "t1-ord");
        Thread t2 = new Thread(() -> withOrder("t2"), "t2-ord");
        t1.start();
        t2.start();
        t1.join();
        t2.join();
        System.out.println("  هر دو thread کارشان را تمام کردند ✓");
    }

    static void withOrder(String name) {
        synchronized (ordA) {           // ترتیب جهانی: اول A
            sleep(50);
            synchronized (ordB) {       // بعد B — هر دو thread همین ترتیب را رعایت می‌کنند
                System.out.println("  " + name + " هر دو قفل را گرفت و رها کرد");
            }
        }
    }

    // ── جایگزین مدرن: ReentrantLock با tryLock و timeout ──
    static void tryLockDemo(ReentrantLock a, ReentrantLock b) throws InterruptedException {
        if (a.tryLock(200, TimeUnit.MILLISECONDS)) {   // نه برای همیشه صبر نکن
            try {
                if (b.tryLock(200, TimeUnit.MILLISECONDS)) {
                    try { System.out.println("  هر دو با tryLock گرفته شدند"); }
                    finally { b.unlock(); }
                }
            } finally { a.unlock(); }
        } else {
            System.out.println("  قفل اول در ۲۰۰ms گرفته نشد → مأموریت را رها می‌کنیم (نه deadlock!)");
        }
    }

    static void sleep(long ms) {
        try { Thread.sleep(ms); }
        catch (InterruptedException e) { Thread.currentThread().interrupt(); }
    }
}
