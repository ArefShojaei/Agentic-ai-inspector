// Ch10Parallel.java — parallel stream: چه زمانی می‌ارزد و چه زمانی خطرناک است
// javac Ch10Parallel.java && java Ch10Parallel
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ThreadLocalRandom;
import java.util.stream.IntStream;

public class Ch10Parallel {

    public static void main(String[] args) {
        System.out.println("پردنده‌های موجود: " + Runtime.getRuntime().availableProcessors());

        // ── ۱. بار کاری سنگین + مستقل: parallel می‌درخشد ──
        int n = 20_000_000;
        long t0 = System.nanoTime();
        long seq = IntStream.range(0, n).map(Ch10Parallel::heavySquare).sum();
        long t1 = System.nanoTime();
        long par = IntStream.range(0, n).parallel().map(Ch10Parallel::heavySquare).sum();
        long t2 = System.nanoTime();
        System.out.printf("کار سنگین — sequential: %dms , parallel: %dms (نتیجه برابر: %b)%n",
                (t1 - t0) / 1_000_000, (t2 - t1) / 1_000_000, seq == par);

        // ── ۲. کار سبک: overhead تقسیم غالب می‌شود ──
        t0 = System.nanoTime();
        long sum1 = IntStream.range(0, 10_000).map(x -> x + 1).sum();
        t1 = System.nanoTime();
        long sum2 = IntStream.range(0, 10_000).parallel().map(x -> x + 1).sum();
        t2 = System.nanoTime();
        System.out.printf("کار سبک — sequential: %dμs , parallel: %dμs (ممکن است کندتر باشد!)%n",
                (t1 - t0) / 1_000, (t2 - t1) / 1_000);

        // ── ۳. فاجعه‌ی mutation مشترک — «قانون‌شکنی» برای نمایش ──
        List<Integer> broken = new ArrayList<>();
        IntStream.range(0, 10_000).parallel().forEach(broken::add);   // بدترین کار دنیا!
        System.out.println("بدون همگام‌سازی: " + broken.size() + " از 10000 (داده خراب شد!)");

        // نسخه‌ی درست: collect به‌جای mutation
        List<Integer> safe = IntStream.range(0, 10_000).parallel()
                .boxed().collect(java.util.stream.Collectors.toList());
        System.out.println("با collect (درست): " + safe.size() + " از 10000 ✓");

        // ── ۴. منبع split-friendly ──
        var arrayList = new ArrayList<Integer>();
        var linked = new java.util.LinkedList<Integer>();
        for (int i = 0; i < 1_000_000; i++) { arrayList.add(i); linked.add(i); }
        t0 = System.nanoTime();
        arrayList.parallelStream().mapToInt(Integer::intValue).sum();
        t1 = System.nanoTime();
        linked.parallelStream().mapToInt(Integer::intValue).sum();
        t2 = System.nanoTime();
        System.out.printf("پیمایش — ArrayList: %dms , LinkedList: %dms%n",
                (t1 - t0) / 1_000_000, (t2 - t1) / 1_000_000);

        // ── ۵. نکته: ترتیب در forEach غیرقطعی است ──
        System.out.println("parallel forEach (ترتیب نامرتبط):");
        IntStream.range(1, 5).parallel().forEach(i -> System.out.print("  task" + i));
        System.out.println();
        System.out.println("\nقواعد طلایی parallel:");
        System.out.println("  1) عملیات مستقل و بدون side-effect");
        System.out.println("  2) N بزرگ یا عملیات هر عنصر سنگین");
        System.out.println("  3) منبع قابل‌تقسیم (آرایه/ArrayList/range)");
        System.out.println("  4) با benchmark واقعی (JMH) تأیید کنید — حدس نزنید");
    }

    // شبیه‌سازی کار سنگینِ CPU-bound برای نمایش سود parallel
    static int heavySquare(int x) {
        int r = x;
        for (int i = 0; i < 20; i++) r = (r * 31 + 7) % 1_000_003;
        return r;
    }
}
