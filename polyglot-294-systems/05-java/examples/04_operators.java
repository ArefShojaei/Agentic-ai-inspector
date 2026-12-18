// درس ۴: عملگرها (Operators)
// اجرا: java examples/04_operators.java

public class Operators {

    public static void main(String[] args) {
        // ---- عملگرهای حسابی ----
        int a = 17, b = 5;
        System.out.println("17 + 5  = " + (a + b));   // 22
        System.out.println("17 - 5  = " + (a - b));   // 12
        System.out.println("17 * 5  = " + (a * b));   // 85
        System.out.println("17 / 5  = " + (a / b));   // 3  — تقسیم صحیح برش می‌خورد!
        System.out.println("17 %% 5  = " + (a % b));  // 2  — باقیمانده
        System.out.println("17 / 5.0 = " + (17 / 5.0)); // 3.4 — اگر یک طرف اعشاری باشد درست می‌شود

        // ---- عملگرهای انتساب ترکیبی ----
        int score = 10;
        score += 5;   // 15
        score -= 3;   // 12
        score *= 2;   // 24
        score /= 4;   // 6
        System.out.println("score پس از انتساب‌ها: " + score);

        // ---- افزایش/کاهش ----
        int i = 5;
        System.out.println("i++ = " + (i++) + " سپس i=" + i); // اول مقدار، بعد افزایش
        System.out.println("++i = " + (++i));                  // اول افزایش، بعد مقدار

        // ---- مقایسه‌ای ----
        System.out.println("10 > 3?  " + (10 > 3));
        System.out.println("10 <= 10? " + (10 <= 10));
        System.out.println("برابر رشته: " + "abc".equals("abc"));

        // ---- منطقی ----
        boolean isAdmin = true, isOwner = false;
        System.out.println("isAdmin && isOwner: " + (isAdmin && isOwner)); // و
        System.out.println("isAdmin || isOwner: " + (isAdmin || isOwner)); // یا
        System.out.println("!isAdmin: " + (!isAdmin));                    // نقیض
        // short-circuit: اگر عبارت اول true باشد دومی ارزیابی نمی‌شود (برای جلوگیری از NPE)
        String maybeNull = null;
        System.out.println("short-circuit: " + (maybeNull == null || maybeNull.length() > 0));

        // ---- سه‌تایی (Ternary) ----
        int age = 20;
        String status = age >= 18 ? "بزرگسال" : "نوجوان";
        System.out.println("وضعیت: " + status);

        // ---- instanceof برای تشخیص نوع ----
        Object obj = "یک رشته";
        if (obj instanceof String s) {                 // pattern matching (Java 16+)
            System.out.println("طول رشته: " + s.length());
        }

        // ---- بیتی (Bitwise) ----
        int x = 0b1100, y = 0b1010;
        System.out.printf("1100 & 1010 = %s%n", Integer.toBinaryString(x & y)); // 1000
        System.out.printf("1100 | 1010 = %s%n", Integer.toBinaryString(x | y)); // 1110
        System.out.printf("1100 ^ 1010 = %s%n", Integer.toBinaryString(x ^ y)); // 0110
        System.out.println("1 << 3 = " + (1 << 3));     // 8 — شیفت چپ
    }
}
