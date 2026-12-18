// درس ۱۷: Optional — مدیریت امن نبودِ مقدار (بدون NullPointerException)
// اجرا: java examples/17_optional.java
//
// Optional یک «جعبه» است که یا مقدار دارد یا خالی است؛ به‌جای برگرداندن null.

import java.util.Optional;

public class Optionals {

    // روش قدیمی و خطرناک: برگرداندن null → فراخواننده فراموش می‌کند چک کند
    static String findTitleOld(long id) {
        return id == 1 ? "مقاله‌ی جاوا" : null;
    }

    // روش مدرن: Optional — نوع خروجی صادقانه نشان می‌دهد «ممکن است نباشد»
    static Optional<String> findTitle(long id) {
        return id == 1 ? Optional.of("مقاله‌ی جاوا") : Optional.empty();
    }

    public static void main(String[] args) {
        // مشکل null سنتی
        String t = findTitleOld(2);
        if (t != null) System.out.println("قدیمی: " + t);
        else System.out.println("قدیمی: مقدار null بود");

        // ---- ساخت Optional ----
        Optional<String> some = Optional.of("مقدار");           // نمی‌تواند null باشد
        Optional<Object> none = Optional.empty();                 // خالی
        Optional<String> maybe = Optional.ofNullable(null);      // null را می‌پذیرد → empty

        // ---- بررسی و استخراج ----
        System.out.println("isPresent: " + some.isPresent() + " / isEmpty: " + maybe.isEmpty());

        Optional<String> title = findTitle(1);
        System.out.println("found: " + title.get());              // فقط وقتی مطمئنیم مقدار دارد
        System.out.println("orElse: " + findTitle(2).orElse("پیدا نشد"));
        System.out.println("orElseGet: " + findTitle(2).orElseGet(() -> "ساخته‌شده با تابع"));

        // orElseThrow → به‌جای null، خطای معنادار (پروژه: 404)
        try {
            String notFound = findTitle(99).orElseThrow(
                () -> new IllegalArgumentException("مقاله #99 وجود ندارد (404)"));
            System.out.println(notFound);
        } catch (IllegalArgumentException e) {
            System.out.println("گرفته شد: " + e.getMessage());
        }

        // ---- زنجیره‌ی عملیات: map / flatMap / filter ----
        Optional<String> upper = findTitle(1)
            .map(String::toUpperCase)                            // تبدیل داخل جعبه
            .filter(s -> s.contains("JAVA"));
        System.out.println("map+filter: " + upper.orElse("—"));

        Optional<Integer> length = findTitle(2)
            .map(String::length);                                // چون empty است، map اجرا نمی‌شود
        System.out.println("طولِ مقدار نبود: " + length.isPresent());

        // flatMap وقتی خودِ تابع Optional برمی‌گرداند
        Optional<String> chained = findTitle(1)
            .flatMap(Optionals::findAuthorByTitle);
        System.out.println("نویسنده: " + chained.orElse("ناشناس"));

        // ---- ifPresent / ifPresentOrElse ----
        findTitle(1).ifPresent(v -> System.out.println("ifPresent: " + v));
        findTitle(2).ifPresentOrElse(
            v -> System.out.println("دارد: " + v),
            () -> System.out.println("ifPresentOrElse: مقداری نبود"));

        // ---- الگوی Wrapper در پروژه: Repository باید Optional بدهد ----
        Optional<String> article = findArticle(1);
        System.out.println("ریپازیتوری: " + article.map(a -> "نمایش " + a).orElse("404 - مقاله نیست"));
    }

    static Optional<String> findAuthorByTitle(String title) {
        return title.contains("جاوا") ? Optional.of("علی") : Optional.empty();
    }

    static Optional<String> findArticle(long id) {
        return id == 1 ? Optional.of("«آموزش جاوا»") : Optional.empty();
    }
}
