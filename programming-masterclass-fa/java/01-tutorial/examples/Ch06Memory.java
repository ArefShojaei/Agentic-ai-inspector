// Ch06Memory.java — stack/heap، WeakReference، و رفتار GC
// javac Ch06Memory.java && java Ch06Memory
// برای دیدن لاگ GC: java -Xlog:gc Ch06Memory
import java.lang.ref.WeakReference;
import java.util.ArrayList;
import java.util.List;

public class Ch06Memory {

    public static void main(String[] args) {
        // ── اشتراک stack/heap: متغیر محلی روی stack، شیء روی heap ──
        int primitive = 42;                 // خودِ مقدار روی stack
        List<String> ref = new ArrayList<>(); // فقط «آدرس» روی stack، شیء روی heap
        ref.add("heap");
        System.out.println("primitive = " + primitive + " , ref.size = " + ref.size());

        // ── WeakReference: GC هر وقت بخواهد شیء ضعیف را پس می‌گیرد ──
        byte[] strong = new byte[5_000_000];          // ~5MB
        WeakReference<byte[]> weak = new WeakReference<>(strong);

        System.out.println("با reference قوی → weak.get() != null : " + (weak.get() != null));

        strong = null;        // آخرین reference قوی حذف شد → شیء «قابل بازیافت»
        System.gc();          // «درخواست» اجرای GC (تضمینی نیست، اما معمولاً اجرا می‌شود)

        byte[] after = weak.get();
        System.out.println("بعد از GC → weak.get(): " + (after == null ? "null (شیء مُرد)" : "هنوز زنده!"));
        // کاربرد: cache های موقت؛ WeakHashMap کلیدهایش را بدون reference نگه می‌دارد

        // ── WeakHashMap در عمل: با حذف reference کلید، entry هم می‌رود ──
        java.util.WeakHashMap<Object, String> cache = new java.util.WeakHashMap<>();
        Object key = new Object();
        cache.put(key, "مقدار");
        key = null;
        System.gc();
        System.out.println("WeakHashMap بعد از GC: " + cache.size() + " entry");

        // ── عمق stack: هر فراخوانی یک frame ──
        try {
            deep(0);
        } catch (StackOverflowError e) {
            System.out.println("StackOverflowError — stack تمام شد (فریم‌های بی‌نهایت).");
        }

        // ── آمار حافظه از خود JVM ──
        Runtime rt = Runtime.getRuntime();
        System.out.printf("heap max  : %,d bytes (~%dMB)%n", rt.maxMemory(), rt.maxMemory() >> 20);
        System.out.printf("heap free : %,d bytes%n", rt.freeMemory());
        System.out.printf("heap used : %,d bytes%n", rt.totalMemory() - rt.freeMemory());
        System.out.println("پیشنهاد: برای رصد واقعی، این را اجرا کنید:");
        System.out.println("  java -Xlog:gc Ch06Memory");

        // نکته: finalize() از Java 18 deprecated-for-removal است؛
        // به جای آن try-with-resources یا Cleaner استفاده کنید.
    }

    static void deep(int depth) { deep(depth + 1); }
}
