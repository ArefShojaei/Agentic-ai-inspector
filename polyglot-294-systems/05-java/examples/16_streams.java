// درس ۱۶: Stream API — map / filter / reduce / collect
// اجرا: java examples/16_streams.java
//
// Stream = خط لوله‌ی پردازش داده (JDK 8+) — همان چیزی که در پروژه برای
// فیلتر/صفحه‌بندی/گزارش مقالات استفاده می‌شود.

import java.util.*;
import java.util.stream.*;

public class Streams {

    record Article(String title, String author, int views, String status) { }

    public static void main(String[] args) {
        List<Article> articles = List.of(
            new Article("جاوا از صفر", "علی", 500, "published"),
            new Article("Go در عمل", "مینا", 300, "published"),
            new Article("پیش‌نویس Rust", "علی", 0, "draft"),
            new Article("JS پیشرفته", "سارا", 800, "published")
        );

        // ---- filter: انتخاب بر اساس شرط ----
        List<Article> published = articles.stream()
            .filter(a -> a.status().equals("published"))
            .collect(Collectors.toList());
        System.out.println("منتشرشده‌ها: " + published.size() + " مورد");

        // ---- map: تبدیل هر عنصر ----
        List<String> titles = articles.stream()
            .map(Article::title)                        // مرجع متد (method reference)
            .map(t -> "«" + t + "»")
            .collect(Collectors.toList());
        System.out.println("عنوان‌ها: " + titles);

        // ---- sorted / limit / skip: مرتب‌سازی و صفحه‌بندی (Pagination#138) ----
        List<String> top2 = articles.stream()
            .sorted(Comparator.comparingInt(Article::views).reversed())
            .limit(2)
            .map(Article::title)
            .collect(Collectors.toList());
        System.out.println("۲ مقاله‌ی پربیننده: " + top2);

        // ---- reduce: تجمیع به یک مقدار ----
        int totalViews = articles.stream().mapToInt(Article::views).sum();
        OptionalInt maxViews = articles.stream().mapToInt(Article::views).max();
        System.out.println("مجموع بازدید: " + totalViews + " | بیشینه: " + maxViews.getAsInt());

        // ---- groupBy / partitioningBy: گروه‌بندی نویسنده‌ها ----
        Map<String, List<Article>> byAuthor = articles.stream()
            .collect(Collectors.groupingBy(Article::author));
        byAuthor.forEach((author, list) ->
            System.out.println("  " + author + ": " + list.size() + " مقاله"));

        Map<Boolean, List<Article>> byVisibility = articles.stream()
            .collect(Collectors.partitioningBy(a -> a.views() > 100));
        System.out.println("بازدید بالای ۱۰۰: " + byVisibility.get(true).size() + " مورد");

        // ---- count / anyMatch / allMatch / findFirst ----
        long draftCount = articles.stream().filter(a -> a.status().equals("draft")).count();
        System.out.println("پیش‌نویس‌ها: " + draftCount);
        System.out.println("سارا مقاله دارد؟ " + articles.stream().anyMatch(a -> a.author().equals("سارا")));

        // ---- joining / summaryStatistics ----
        String csv = articles.stream().map(Article::title).collect(Collectors.joining(", "));
        System.out.println("CSV: " + csv);
        IntSummaryStatistics stats = articles.stream().mapToInt(Article::views).summaryStatistics();
        System.out.println("آمار بازدید: " + stats);

        // ---- distinct / flatMap / تولید دنباله ----
        List<String> words = articles.stream()
            .flatMap(a -> Arrays.stream(a.title().split(" ")))
            .distinct()
            .collect(Collectors.toList());
        System.out.println("کلمات یکتا: " + words);

        // ---- نکته مهم: Stream یک‌بار مصرف است ----
        Stream<Integer> s = Stream.of(1, 2, 3);
        s.forEach(x -> {});                             // مصرف شد
        try {
            s.forEach(x -> {});                         // IllegalStateException
        } catch (IllegalStateException e) {
            System.out.println("Stream مصرف‌شده → خطا: " + e.getClass().getSimpleName());
        }

        // ---- parallel stream: پردازش موازی خودکار ----
        long sum = IntStream.rangeClosed(1, 1_000).parallel().sum();
        System.out.println("مجموع 1..1000 (موازی): " + sum);
    }
}
