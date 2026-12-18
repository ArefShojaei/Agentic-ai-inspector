// درس ۱۵: Collections — List، Set، Map و Queue
// اجرا: java examples/15_collections.java
//
// ساختارهای داده‌ی stdlib جاوا — در پروژه، مخزن داده و Container با همین‌ها ساخته می‌شوند.

import java.util.*;

public class CollectionsLesson {

    public static void main(String[] args) {
        // ---- List: مرتب، تکراری‌پذیر ----
        List<String> tags = new ArrayList<>();          // ArrayList = آرایه‌ی پویا
        tags.add("جاوا");
        tags.add("آموزش");
        tags.add("جاوا");                               // تکراری مجاز است
        System.out.println("List: " + tags + " | size=" + tags.size());
        System.out.println("get(1) = " + tags.get(1));
        tags.remove("آموزش");
        System.out.println("بعد از remove: " + tags);
        // LinkedList وقتی بهتر است که حذف/درج وسط لیست زیاد باشد
        List<Integer> nums = new LinkedList<>(List.of(3, 1, 2));
        nums.addFirst(0);
        System.out.println("LinkedList: " + nums);

        // ---- Set: بدون تکرار ----
        Set<String> roles = new HashSet<>();            // HashSet = سریع، بدون ترتیب
        roles.add("admin");
        roles.add("writer");
        boolean added = roles.add("admin");             // false — وجود داشت
        System.out.println("Set: " + roles + " | add تکراری: " + added);
        Set<String> sorted = new TreeSet<>(Set.of("read", "write", "admin")); // مرتب
        System.out.println("TreeSet مرتب: " + sorted);

        // ---- Map: جفت کلید/مقدار (قلب Container#7 پروژه) ----
        Map<String, Integer> ages = new HashMap<>();
        ages.put("علی", 30);
        ages.put("مینا", 25);
        System.out.println("Map: " + ages);
        System.out.println("getOrDefault: " + ages.getOrDefault("رضا", -1));
        ages.computeIfAbsent("رضا", k -> 28);            // اگر نبود، با تابع بساز
        System.out.println("computeIfAbsent: " + ages);
        ages.merge("علی", 1, Integer::sum);             // افزایش مقدار
        System.out.println("merge: " + ages);

        for (Map.Entry<String, Integer> e : ages.entrySet()) {
            System.out.println("  " + e.getKey() + " → " + e.getValue());
        }

        // LinkedHashMap حفظ ترتیب درج می‌کند؛ TreeMap کلید را مرتب نگه می‌دارد
        Map<String, String> ordered = new LinkedHashMap<>();
        ordered.put("b", "دوم"); ordered.put("a", "اول");
        System.out.println("LinkedHashMap (ترتیب درج): " + ordered);

        // ---- Queue و Deque ----
        Queue<String> jobs = new ArrayDeque<>();        // صف کار (Queue#169)
        jobs.offer("ایمیل خوش‌آمد");                      // افزودن به انتهای صف
        jobs.offer("ارسال گزارش");
        System.out.println("peek: " + jobs.peek());      // نگاه بدون برداشتن
        System.out.println("poll: " + jobs.poll());      // برداشتن از ابتدا
        System.out.println("باقی‌مانده: " + jobs);

        // PriorityQueue: اولویت‌بندی (Job Priority#176)
        Queue<Integer> pq = new PriorityQueue<>(Comparator.reverseOrder());
        pq.addAll(List.of(3, 1, 2));
        System.out.println("اولویت‌بندی: " + pq.poll() + " سپس " + pq.poll());

        // ---- Collections ابزارهای آماده ----
        List<Integer> immut = List.of(1, 2, 3);          // لیست تغییرناپذیر
        System.out.println("immutable: " + immut);
        List<String> mut = new ArrayList<>(List.of("b", "a", "c"));
        java.util.Collections.sort(mut);
        System.out.println("sort: " + mut);
    }
}
