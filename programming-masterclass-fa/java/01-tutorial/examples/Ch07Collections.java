// Ch07Collections.java — List/Set/Map/Queue، انتخاب پیاده‌سازی، Comparable/Comparator، Iterable
// javac Ch07Collections.java && java Ch07Collections
import java.util.*;

public class Ch07Collections {

    // ── پیاده‌سازی Iterable سفارشی: با for-each قابل پیمایش ──
    static class Range implements Iterable<Integer> {
        private final int lo, hi;
        Range(int lo, int hi) { this.lo = lo; this.hi = hi; }
        @Override public Iterator<Integer> iterator() {
            return new Iterator<>() {
                int cur = lo;
                public boolean hasNext() { return cur <= hi; }
                public Integer next() { return cur++; }
            };
        }
    }

    record Person(String name, int age) implements Comparable<Person> {
        @Override public int compareTo(Person o) { return Integer.compare(age, o.age); } // ترتیب طبیعی
    }

    public static void main(String[] args) {
        // ── immutable factory ها — نقطه‌ی شروع امن ──
        List<String> names = List.of("علی", "سارا", "مهدی");
        // names.add("x"); // UnsupportedOperationException — immutable است!
        var mutable = new ArrayList<>(names);  // کپی تغییرپذیر
        mutable.add("زهرا");
        System.out.println("List: " + mutable + " , شامل «سارا»: " + mutable.contains("سارا"));

        // ── ArrayList vs LinkedList: در عمل تقریباً همیشه ArrayList ──
        List<Integer> al = new ArrayList<>();
        List<Integer> ll = new LinkedList<>();
        for (int i = 0; i < 100_000; i++) { al.add(i); ll.add(i); }
        long t0 = System.nanoTime();
        al.get(50_000);
        long t1 = System.nanoTime();
        ll.get(50_000);
        long t2 = System.nanoTime();
        System.out.printf("دسترسی وسط — ArrayList: %dns , LinkedList: %dns%n", t1 - t0, t2 - t1);

        // ── Set ها ──
        Set<Integer> hashSet = new HashSet<>(List.of(3, 1, 4, 1, 5));  // تکراری‌ها حذف
        Set<Integer> linked  = new LinkedHashSet<>(List.of(3, 1, 4, 1, 5)); // ترتیب درج
        Set<Integer> tree    = new TreeSet<>(List.of(3, 1, 4, 1, 5));   // مرتب
        System.out.println("HashSet (بی‌ترتیب): " + hashSet);
        System.out.println("LinkedHashSet (ترتیب درج): " + linked);
        System.out.println("TreeSet (مرتب): " + tree);

        // ── Map ها ──
        Map<String, Integer> scores = new HashMap<>();
        scores.put("علی", 18); scores.put("سارا", 20);
        scores.merge("علی", 3, Integer::sum);            // atomic-style update
        scores.putIfAbsent("مهدی", 15);
        scores.computeIfAbsent("رضا", k -> k.length() * 5);
        System.out.println("HashMap: " + scores);
        System.out.println("getOrDefault: " + scores.getOrDefault("ناشناس", 0));

        var sorted = new TreeMap<>(scores);  // کلیدها مرتب
        System.out.println("TreeMap: " + sorted);
        System.out.println("firstKey: " + sorted.firstKey() + " , ceilingKey(«س») → " + sorted.ceilingKey("س"));

        // ── Queue / Deque ──
        Deque<String> stack = new ArrayDeque<>();   // به‌جای java.util.Stack قدیمی!
        stack.push("الف"); stack.push("ب"); stack.push("ج");
        System.out.println("pop از پشته: " + stack.pop() + " , بعدی: " + stack.peek());
        Queue<String> queue = new ArrayDeque<>(List.of("n1", "n2"));
        queue.offer("n3");
        System.out.println("poll از صف: " + queue.poll());

        // ── Comparable و Comparator ──
        List<Person> people = new ArrayList<>(List.of(
                new Person("سارا", 25), new Person("علی", 30), new Person("مینا", 25)));
        people.sort(Comparator.comparingInt(Person::age)      // کامپوزیت
                .thenComparing(Person::name)
                .reversed());
        System.out.println("مرتب‌سازی مرکب (سن↓، نام↓): " + people);
        System.out.println("min طبیعی (کمترین سن): " + Collections.min(people));

        // ── متدهای utility پرکاربرد Collections ──
        Collections.reverse(mutable);
        System.out.println("بعد از reverse: " + mutable);
        System.out.println("frequency «علی»: " + Collections.frequency(mutable, "علی"));

        // ── Iterable سفارشی ──
        System.out.print("Range(2,7): ");
        for (int v : new Range(2, 7)) System.out.print(v + " ");
        System.out.println();

        // ── عملیات‌های آماده‌ی جاوا 21: SequencedCollection ──
        System.out.println("getFirst: " + mutable.getFirst() + " , getLast: " + mutable.getLast());
    }
}
