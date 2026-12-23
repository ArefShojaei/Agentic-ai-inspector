// Ch08Generics.java — type erasure، bounded types، heap pollution
// javac Ch08Generics.java && java Ch08Generics
import java.util.ArrayList;
import java.util.Arrays;
import java.util.List;

public class Ch08Generics {

    // ── متد generic با bounded type: T باید Comparable باشد ──
    static <T extends Comparable<T>> T max(List<T> list) {
        if (list.isEmpty()) throw new IllegalArgumentException("لیست خالی");
        T best = list.get(0);
        for (T t : list) if (t.compareTo(best) > 0) best = t;
        return best;
    }

    // ── چند bound با & ──
    static <T extends Number & Comparable<T>> T pick(T a, T b) {
        return a.compareTo(b) >= 0 ? a : b;
    }

    // ── API طراحی‌شده: generic + functional ──
    static <K, V> java.util.Map<K, List<V>> groupBy(List<V> items,
            java.util.function.Function<V, K> keyFn) {
        java.util.Map<K, List<V>> out = new java.util.HashMap<>();
        for (V v : items) out.computeIfAbsent(keyFn.apply(v), k -> new ArrayList<>()).add(v);
        return out;
    }

    public static void main(String[] args) {
        // ── ایمنی compile-time ──
        List<String> names = new ArrayList<>();
        names.add("علی");
        // names.add(42);   // خطای کامپایل — این همان ارزش generics است
        String s = names.get(0);   // بدون cast

        // ── type erasure: در runtime همه‌ی List ها یک کلاس‌اند ──
        List<Integer> ints = new ArrayList<>();
        System.out.println("کلاس یکسان؟ " + (names.getClass() == ints.getClass()));  // true!
        // یعنی: List<String> و List<Integer> بعد از کامپایل فقط «List» هستند

        // instanceof فقط با wildcard مجاز است:
        Object any = names;
        System.out.println("instanceof List<?> : " + (any instanceof List<?>));

        // ── bounded type در عمل ──
        System.out.println("max: " + max(List.of(3, 9, 2, 7)));
        System.out.println("max رشته: " + max(List.of("alborz", "damavand", "sabalan")));
        System.out.println("pick(3.5, 2.1) = " + pick(3.5, 2.1));

        // ── متد کمکی generic ──
        var byLen = groupBy(List.of("ab", "cd", "efg", "h"), String::length);
        System.out.println("groupBy طول: " + byLen);

        // ── heap pollution: وقتی نوع واقعی با declared نمی‌خواند ──
        List<String> safe = new ArrayList<>(List.of("a", "b"));
        List<?> leaked = leaky(safe);        // varargs generic → هشدار unchecked
        System.out.println("leaked size: " + leaked.size());
        System.out.println("نکته: leaky(...) @SafeVarargs دارد چون آرایه را به بیرون نشت نمی‌دهد");

        // ── تله‌ی آرایه‌های covariant در برابر generics invariant ──
        Object[] objs = new String[2];   // مجاز — آرایه covariant
        try {
            objs[0] = 42;                // کامپایل می‌شود ولی در runtime می‌ترکد:
        } catch (ArrayStoreException e) {
            System.out.println("ArrayStoreException: " + e.getMessage());
        }
        // List<Object> lo = names;  // خطای کامپایل — generics این خطا را زودتر می‌گیرد!
    }

    // @SafeVarargs: به کامپایلر می‌گوید «می‌دانم چه می‌کنم» — آرایه نشت نمی‌کند
    @SafeVarargs
    static <T> List<T> leaky(List<T>... lists) {
        List<T> out = new ArrayList<>();
        for (List<T> l : lists) out.addAll(l);
        return out;
    }
}
