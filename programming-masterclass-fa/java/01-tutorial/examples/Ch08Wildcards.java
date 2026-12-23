// Ch08Wildcards.java — PECS: Producer-Extends, Consumer-Super
// javac Ch08Wildcards.java && java Ch08Wildcards
import java.util.ArrayList;
import java.util.Arrays;
import java.util.List;

public class Ch08Wildcards {

    // ── PECS در عمل: همان امضای JDK (Collections.copy) ──
    // src فقط «خوانده» می‌شود → producer → extends
    // dest فقط «نوشته» می‌شود → consumer → super
    static <T> void copy(List<? extends T> src, List<? super T> dest) {
        for (T t : src) dest.add(t);
    }

    // ── عددیِ عام: پذیرش هر لیستی از Number یا فرزندش ──
    static double sum(List<? extends Number> nums) {
        double total = 0;
        for (Number n : nums) total += n.doubleValue();  // خواندن: مجاز
        // nums.add(42);  // خطای کامپایل — نمی‌دانیم نوع دقیق چیست، پس نوشتن ممنوع
        return total;
    }

    // ── consumer: فقط نوشتن ──
    static void fill(List<? super Integer> dest, int count) {
        for (int i = 0; i < count; i++) dest.add(i);      // نوشتن Integer: مجاز
        // Integer x = dest.get(0);  // خطا — خواندن فقط Object می‌دهد
    }

    static double sumNumbers(List<? extends Number> nums) { return sum(nums); }

    public static void main(String[] args) {
        List<Integer> ints = new ArrayList<>(Arrays.asList(1, 2, 3));
        List<Double> doubles = new ArrayList<>(Arrays.asList(1.5, 2.5));
        System.out.println("sum(ints)    = " + sum(ints));
        System.out.println("sum(doubles) = " + sum(doubles));

        // ── چرا extends لازم است؟ ──
        // List<Number> nums = ints;  // خطا! (چنین انتسابی generic ها را invariant می‌کند)
        List<Number> wide = new ArrayList<>();
        copy(ints, wide);          // با PECS کار می‌کند
        copy(doubles, wide);
        System.out.println("پس از copy: " + wide);

        // ── consumer-super: لیست Object هم مقصد قابل‌قبول Integer است ──
        List<Object> objs = new ArrayList<>();
        fill(objs, 3);
        System.out.println("fill در List<Object>: " + objs);

        // ── wildcard نامحدود: فقط خواندن به‌عنوان Object ──
        List<?> unknown = ints;
        Object first = unknown.get(0);
        System.out.println("List<?> get(0) به‌عنوان Object: " + first);
        // unknown.add("x");  // هیچ نوعی (جز null) قابل درج نیست

        // ── Comparator.super در JDK: natural-order با «همان نوع» ──
        List<Integer> sorted = new ArrayList<>(Arrays.asList(5, 1, 3));
        sorted.sort(null);   // null یعنی natural ordering
        System.out.println("sorted: " + sorted);

        // خلاصه‌ی PECS با یک مثال جمع‌بندی:
        // ? extends T → «از آن می‌خوانم»   ? super T → «در آن می‌نویسم»
        System.out.println("\nقاعده: Producer → extends ، Consumer → super");
    }
}
