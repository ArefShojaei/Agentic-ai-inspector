// درس ۵: شرط‌ها و حلقه‌ها (Conditionals & Loops)
// اجرا: java examples/05_conditionals_loops.java

public class ConditionalsLoops {

    public static void main(String[] args) {
        // ---- if / else if / else ----
        int score = 72;
        if (score >= 90) {
            System.out.println("عالی (A)");
        } else if (score >= 70) {
            System.out.println("خوب (B)");
        } else {
            System.out.println("نیاز به تلاش");
        }

        // ---- switch کلاسیک ----
        String day = "جمعه";
        switch (day) {
            case "جمعه", "شنبه" -> System.out.println("روز تعطیل/آخر هفته");   // switch جدید (Java 14+)
            default -> System.out.println("روز کاری");
        }

        // ---- switch به‌عنوان عبارت (yield مقدار برمی‌گرداند) ----
        int level = switch (score / 10) {
            case 10, 9 -> 1;
            case 8, 7   -> 2;
            default     -> {
                System.out.println("  (سطح ۳ — تلاش بیشتر لازم است)");
                yield 3;
            }
        };
        System.out.println("سطح کاربر: " + level);

        // ---- for کلاسیک ----
        System.out.print("for: ");
        for (int i = 1; i <= 5; i++) System.out.print(i + " ");
        System.out.println();

        // ---- enhanced for: پیمایش آرایه/مجموعه ----
        String[] langs = {"Java", "Go", "Rust"};
        System.out.print("for-each: ");
        for (String lang : langs) System.out.print(lang + " | ");
        System.out.println();

        // ---- while و do-while ----
        int n = 3;
        while (n > 0) { System.out.println("  while: n=" + n); n--; }
        int m = 0;
        do { System.out.println("  do-while حداقل یک بار اجرا شد (m=" + m + ")"); m++; } while (m < 1);

        // ---- break و continue ----
        System.out.print("اعداد زوج تا ۱۰ (با continue): ");
        for (int k = 1; k <= 10; k++) {
            if (k % 2 != 0) continue;  // فرد را رد کن
            if (k > 8) break;          // بعد از ۸ بایست
            System.out.print(k + " ");
        }
        System.out.println();

        // ---- حلقه روی رشته با codePoints (پشتیبانی از فارسی) ----
        String word = "جاوا";
        System.out.print("حروف جدا: ");
        for (char ch : word.toCharArray()) System.out.print("[" + ch + "] ");
        System.out.println();
    }
}
