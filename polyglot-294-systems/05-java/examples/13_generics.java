// درس ۱۳: Generics — کدِ امن و قابل‌استفاده‌ برای هر نوع
// اجرا: java examples/13_generics.java
//
// Generics یعنی پارامترِ نوع (Type Parameter): یک بار می‌نویسیم،
// با String، Integer یا هر مدل دلخواه استفاده می‌کنیم — پایه‌ی Repository#128.

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

public class Generics {

    // ---- کلاس Generic: T جایگزین نوع واقعی می‌شود ----
    static class Box<T> {
        private T item;
        void put(T item) { this.item = item; }
        T get() { return item; }
    }

    // ---- متد Generic: <K, V> قبل از خروجی می‌آید ----
    static <K, V> Map<K, List<V>> group(java.util.List<V> items,
                                       java.util.function.Function<V, K> keyFn) {
        Map<K, List<V>> map = new HashMap<>();
        for (V item : items) {
            map.computeIfAbsent(keyFn.apply(item), k -> new ArrayList<>()).add(item);
        }
        return map;
    }

    // ---- Bounded type: فقط زیرکلاس‌های مشخص (اینجا: رکوردهای مدل) ----
    interface Entity { long id(); }

    record Article(long id, String title) implements Entity { }
    record Comment(long id, String text) implements Entity { }

    // <E extends Entity> یعنی: هر مدلی که id داشته باشد
    static <E extends Entity> E findById(List<E> list, long id) {
        for (E e : list) if (e.id() == id) return e;
        return null;
    }

    // ---- Wildcards ----
    static void printAll(List<? extends Entity> entities) {   // فقط خواندن
        for (Entity e : entities) System.out.println("  #" + e.id());
    }

    public static void main(String[] args) {
        // Box با نوع‌های مختلف
        Box<String> nameBox = new Box<>();
        nameBox.put("سلام");
        System.out.println("Box<String>: " + nameBox.get());

        Box<Integer> intBox = new Box<>();
        intBox.put(42);
        System.out.println("Box<Integer>: " + intBox.get());

        // type-safety: nameBox.put(42) خطای کامپایل می‌داد — قبل از اجرا گرفته می‌شود!

        // متد generic: گروه‌بندی کاربران بر اساس شهر
        record User(String name, String city) { }
        var users = List.of(new User("علی", "تهران"), new User("مینا", "شیراز"),
                            new User("رضا", "تهران"), new User("سارا", "شیراز"));
        Map<String, List<User>> byCity = group(users, User::city);
        byCity.forEach((city, list) -> System.out.println("  " + city + " → " + list));

        // Bounded generic — مثل Repository واقعی
        List<Article> articles = List.of(new Article(1, "جاوا"), new Article(2, "Go"));
        List<Comment> comments = List.of(new Comment(10, "مفید بود"));
        System.out.println("مقاله #2: " + findById(articles, 2L));
        System.out.println("دیدگاه #10: " + findById(comments, 10L));

        // Wildcard
        printAll(articles);
        printAll(comments);
    }
}
