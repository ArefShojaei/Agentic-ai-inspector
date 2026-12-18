// درس ۱۲: Enum و Switch روی آن
// اجرا: java examples/12_enums.java
//
// enum = مجموعه‌ی ثابت‌های نام‌دار؛ در فایل زمینه نقش Role#35 و
// Permission#36 و وضعیت‌های محتوا (Moderation#66) با همین ابزار ساخته می‌شوند.

public class Enums {

    // ---- enum ساده ----
    enum Role {
        ADMIN, WRITER, READER
    }

    // ---- enum با فیلد، سازنده و متد ----
    enum Status {
        DRAFT("پیش‌نویس", false),
        PUBLISHED("منتشرشده", true),
        ARCHIVED("بایگانی", false);

        private final String label;    // نام فارسی
        private final boolean visible; // آیا عمومی دیده می‌شود؟

        Status(String label, boolean visible) {   // سازنده‌ی enum (ضمنی private)
            this.label = label;
            this.visible = visible;
        }

        String label() { return label; }
        boolean isVisible() { return visible; }

        // متد static کمکی: جستجو با تحمل خطا
        static Status from(String raw) {
            return valueOf(raw.trim().toUpperCase());
        }
    }

    // ---- enum پیاده‌کننده‌ی interface (تعیین سطح دسترسی) ----
    interface Permittable { boolean canEditArticles(); }

    enum UserRole implements Permittable {
        ADMIN {   // هر ثابت بدنه‌ی خودش را دارد
            @Override public boolean canEditArticles() { return true; }
            public String toString() { return "مدیر"; }
        },
        WRITER {
            @Override public boolean canEditArticles() { return true; }
            public String toString() { return "نویسنده"; }
        },
        READER {
            @Override public boolean canEditArticles() { return false; }
            public String toString() { return "خواننده"; }
        }
    }

    public static void main(String[] args) {
        // مقادیر و ترتیب
        for (Role r : Role.values()) {
            System.out.println("  " + r + " (index=" + r.ordinal() + ")");
        }

        Role current = Role.ADMIN;
        System.out.println("نام: " + current.name());
        System.out.println("مقایسه با ==: " + (current == Role.ADMIN));   // enum با == مقایسه شود

        // enum با داده
        for (Status s : Status.values()) {
            System.out.println("  " + s + " → " + s.label() + " | عمومی: " + s.isVisible());
        }
        System.out.println("from(\"published\") = " + Status.from("published"));

        // switch روی enum + قابلیت‌های آن
        Status st = Status.PUBLISHED;
        String action = switch (st) {
            case DRAFT     -> "انتظار انتشار";
            case PUBLISHED -> "قابل مشاهده";
            case ARCHIVED  -> "مخفی از عموم";
        };
        System.out.println("اقدام: " + action);

        // enum + interface
        for (UserRole u : UserRole.values()) {
            System.out.println("  " + u + " ویرایش مقاله: " + (u.canEditArticles() ? "مجاز" : "غیرمجاز"));
        }

        // EnumSet / EnumMap در java.util برای کارهای واقعی (اینجا فقط نام می‌بریم)
        System.out.println("تعداد نقش‌ها: " + UserRole.values().length);
    }
}
