// Ch03ControlFlow.java — حلقه‌ها، enhanced for، labeled break/continue
// javac Ch03ControlFlow.java && java Ch03ControlFlow
public class Ch03ControlFlow {

    public static void main(String[] args) {
        // ── for کلاسیک ──
        int sum = 0;
        for (int i = 1; i <= 10; i++) sum += i;
        System.out.println("مجموع 1..10 = " + sum);

        // ── while / do-while ──
        int n = 1024, steps = 0;
        while (n > 1) { n /= 2; steps++; }
        System.out.println("لوگاریتم 1024 = " + steps + " گام");

        int guess;
        do { guess = 7; } while (guess < 5);  // do حداقل یک‌بار اجرا می‌شود
        System.out.println("do-while حداقل یک‌بار اجرا شد: " + guess);

        // ── enhanced for روی آرایه و List ──
        int[] nums = {3, 5, 8, 13, 21};
        int max = Integer.MIN_VALUE;
        for (int v : nums) if (v > max) max = v;
        System.out.println("max آرایه = " + max);

        // ── for-each روی Map ──
        var prices = java.util.Map.of("نان", 50, "پنیر", 320, "چای", 180);
        for (var entry : prices.entrySet()) {
            System.out.printf("  %-6s → %,d تومان%n", entry.getKey(), entry.getValue());
        }

        // ── labeled break: خروج از حلقه‌ی تودرتو ──
        System.out.println("جستجوی اولین جفت (i,j) با i*j>6:");
        outer:
        for (int i = 1; i <= 5; i++) {
            for (int j = 1; j <= 5; j++) {
                if (i * j > 6) {
                    System.out.println("  پیدا شد: i=" + i + ", j=" + j);
                    break outer;               // کل ساختار تودرتو را می‌شکند
                }
            }
        }

        // ── labeled continue: پرش به تکرار بعدی حلقه‌ی بیرونی ──
        System.out.println("اعداد اول کوچک از 2 تا 30:");
        outer2:
        for (int candidate = 2; candidate <= 30; candidate++) {
            for (int d = 2; d * d <= candidate; d++) {
                if (candidate % d == 0) continue outer2;  // غیر اول → بعدی
            }
            System.out.print(candidate + " ");
        }
        System.out.println();

        // ── سه‌تایی ──
        int age = 20;
        String دسته = (age >= 18) ? "بزرگسال" : "کودک";
        System.out.println("سه‌تایی: " + دسته);

        // نکته: استفاده‌ی زیاد از label نشانه‌ی کد پیچیده است؛
        // معمولاً با استخراج متد (extract method) تمیزتر می‌شود.
    }
}
