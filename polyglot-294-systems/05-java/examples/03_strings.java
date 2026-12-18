// درس ۳: رشته‌ها (String) و متدهای کاربردی آن‌ها
// اجرا: java examples/03_strings.java
//
// String در جاوا «تغییرناپذیر» (immutable) است: هر عملیات، رشته‌ی جدید می‌سازد.
// برای ساخت‌های تکراری از StringBuilder استفاده می‌کنیم.

public class Strings {

    public static void main(String[] args) {
        String name = "سارا";
        String greeting = "سلام";

        // ---- الحاق و قالب‌بندی ----
        String joined = greeting + " " + name + "!";          // عملگر +
        String formatted = String.format("%s عزیز، خوش آمدی (سن: %d)", name, 25);
        System.out.println(joined);
        System.out.println(formatted);

        // ---- متدهای رایج ----
        String text = "  Java Programming  ";
        System.out.println("طول: " + text.length());
        System.out.println("trim: [" + text.trim() + "]");            // حذف فاصله‌ها
        System.out.println("بزرگ: " + text.toUpperCase());
        System.out.println("کوچک: " + text.toLowerCase());
        System.out.println("شامل Pro؟ " + text.contains("Pro"));     // true
        System.out.println("جایگزینی: " + text.replace("Java", "جاوا").trim());
        System.out.println("کاراکتر دوم: " + text.charAt(2));         // 'J'
        System.out.println("startswith: " + text.strip().startsWith("Java"));

        // ---- برش و جستجو ----
        String url = "/articles/42/comments";
        System.out.println("substring(11): " + url.substring(11));     // "42/comments"
        System.out.println("indexOf: " + url.indexOf("comments"));     // 14
        String[] parts = url.split("/");                              // برش با جداکننده
        for (String p : parts) System.out.println("  بخش: [" + p + "]");
        System.out.println("equals؟ " + "java".equals("Java"));        // false — حساس به حالت
        System.out.println("equalsIgnoreCase؟ " + "java".equalsIgnoreCase("Java"));

        // ---- مقایسه با == در برابر equals ----
        String a = "hello";
        String b = "hello";
        String c = new String("hello");
        System.out.println("a == b: " + (a == b));        // true (یکسان در String pool)
        System.out.println("a == c: " + (a == c));        // false (شیء جدید) — همیشه equals استفاده کنید
        System.out.println("a.equals(c): " + a.equals(c)); // true

        // ---- text blocks (Java 15+): رشته‌ی چندخطی تمیز ----
        String json = """
                {
                  "title": "آموزش جاوا",
                  "status": "published"
                }
                """;
        System.out.println("Text Block:\n" + json);

        // ---- StringBuilder: برای ساخت رشته در حلقه ----
        StringBuilder sb = new StringBuilder();
        for (int i = 1; i <= 5; i++) sb.append("ردیف-").append(i).append("; ");
        System.out.println("StringBuilder: " + sb);
    }
}
