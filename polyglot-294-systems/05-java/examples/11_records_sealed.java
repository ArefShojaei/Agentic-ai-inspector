// درس ۱۱: Record و Sealed Classes (ویژگی‌های مدرن JDK 21)
// اجرا: java examples/11_records_sealed.java
//
// record = مدل داده‌ی تغییرناپذیر با یک خط (Java 16+)
// sealed = وراثتِ محدود و کنترل‌شده (Java 17+)

import java.util.Set;

public class RecordsSealed {

    // ---- record: constructor + getter + equals + hashCode + toString همه خودکار ----
    record Article(long id, String title, String slug, String status) {
        // «compact constructor» — اعتبارسنجی/نرمال‌سازی در هنگام ساخت
        Article {
            if (title == null || title.isBlank())
                throw new IllegalArgumentException("عنوان خالی است");
            slug = slug == null ? title.toLowerCase().replace(' ', '-') : slug;
            status = status == null ? "draft" : status;
        }

        // متد کاربردی اضافه
        boolean isPublished() { return "published".equals(status); }
    }

    // ---- sealed interface: فقط این سه کلاس اجازه‌ی پیاده‌سازی دارند ----
    sealed interface Result permits Success, Failure, Pending { }

    record Success(String message) implements Result { }
    record Failure(String error) implements Result { }
    record Pending(String note) implements Result { }

    // ---- pattern matching روی sealed (exhaustive — بدون default) ----
    static String render(Result r) {
        return switch (r) {                                  // کامپایلر همه‌ی حالت‌ها را چک می‌کند
            case Success(String m) -> "✓ " + m;
            case Failure(String e) -> "✗ " + e;
            case Pending(String n) -> "… " + n;
        };
    }

    // ---- record با nested record ----
    record User(String name, Set<String> roles) { }

    public static void main(String[] args) {
        Article a1 = new Article(1, "آموزش جاوا ۲۱", null, null);   // slug/status نرمال می‌شوند
        Article a2 = new Article(2, "آموزش جاوا ۲۱", "آموزش-جاوا-۲۱", "draft");
        System.out.println("a1 = " + a1);
        System.out.println("title() = " + a1.title() + " | slug() = " + a1.slug());
        System.out.println("منتشرشده؟ " + a1.isPublished());
        System.out.println("a1.equals(a2): " + a1.equals(a2));        // false چون id فرق دارد

        try {
            new Article(3, "  ", null, null);                        // عنوان خالی
        } catch (IllegalArgumentException e) {
            System.out.println("خطای اعتبارسنجی: " + e.getMessage());
        }

        // sealed + pattern matching
        Result[] results = {
            new Success("مقاله ذخیره شد"),
            new Failure("توکن نامعتبر"),
            new Pending("در صف بررسی است")
        };
        for (Result r : results) System.out.println("  " + render(r));

        User admin = new User("سارا", Set.of("admin", "writer"));
        System.out.println("کاربر: " + admin + " شامل admin؟ " + admin.roles().contains("admin"));
    }
}
