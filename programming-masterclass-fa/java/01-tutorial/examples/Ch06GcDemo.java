// Ch06GcDemo.java — دیدن الگوریتم GC و رفتار generational حافظه
// javac Ch06GcDemo.java
// اجرا با لاگ GC و الگوریتم دلخواه:
//   java -Xms64m -Xmx64m -Xlog:gc Ch06GcDemo
//   java -Xms64m -Xmx64m -XX:+UseZGC -Xlog:gc Ch06GcDemo
import java.util.ArrayList;
import java.util.List;

public class Ch06GcDemo {

    public static void main(String[] args) {
        // شناسایی GC فعال — بدون پیکربندی صریح، G1 پیش‌فرض است
        System.out.println("GC انتخاب‌شده: " + System.getProperty("java.vm.name"));
        System.out.println("برای دیدن GC واقعی، با سوئیچ -Xlog:gc اجرا کنید.\n");

        // ── الگوی «بیشتر شیءها زود می‌میرند» ──
        // هر تکرار شیءهای موقت می‌سازد؛ فقط عده‌ی کمی زنده می‌مانند (به old می‌روند)
        List<byte[]> survivors = new ArrayList<>();
        long createdMb = 0;

        for (int round = 0; round < 20; round++) {
            for (int i = 0; i < 100; i++) {
                byte[] temp = new byte[1024 * 64];   // 64KB «نوزاد» در eden
                createdMb += temp.length >> 10;
                if (i % 50 == 0) survivors.add(temp); // فقط ~۲٪ زنده می‌مانند
            }
            // بقایای round های قبلی باید دور ریخته شوند تا list فقط آخرین‌ها را نگه دارد
            if (survivors.size() > 10) survivors.subList(0, survivors.size() - 10).clear();
        }

        Runtime rt = Runtime.getRuntime();
        System.out.printf("کل تخصیص: %,dMB , بازمانده در list: %d , heap استفاده‌شده: %dMB%n",
                createdMb, survivors.size(), (rt.totalMemory() - rt.freeMemory()) >> 20);

        System.out.println("\nنتیجه‌ی آموزشی: با heap 64MB، صدها MB تخصیص انجام شد");
        System.out.println("چون GC نوزادهای مُرده را به‌موقع پس می‌گیرد (minor GC های سریع).");
        System.out.println("\nخلاصه‌ی انتخاب GC:");
        System.out.println("  Serial → heap کوچک/تک‌core؛ Parallel → throughput/batch؛");
        System.out.println("  G1 → پیش‌فرض، heap چندGB؛ ZGC → latency <1ms (سرویس حساس).");

        // OutOfMemoryError کنترل‌شده: برای تجربه، این خط را با -Xmx16m اجرا کنید
        if (args.length > 0 && args[0].equals("--oom")) {
            List<byte[]> hold = new ArrayList<>();
            try {
                while (true) hold.add(new byte[1024 * 1024]); // 1MB هر بار
            } catch (OutOfMemoryError e) {
                System.out.println("\nOutOfMemoryError گرفتم: " + e.getMessage()
                        + " (بعد از " + hold.size() + "MB)");
            }
        }
    }
}
