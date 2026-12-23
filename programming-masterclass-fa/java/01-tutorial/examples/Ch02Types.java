// Ch02Types.java — انواع primitive و reference، var، تبدیل نوع، سرریز
// javac Ch02Types.java && java Ch02Types
public class Ch02Types {

    public static void main(String[] args) {
        // ── انواع primitive: مقدار مستقیم، روی stack ──
        int    count   = 1_000_000;     // underscore برای خوانایی عدد
        long   big     = 9_223_372_036L;// لزوم پسوند L
        double pi      = 3.14159;
        float  f       = 2.5f;          // پسوند f لازم
        char   fa      = 'ا';           // char یونیکد است — یک حرف فارسی بدون مشکل
        boolean on     = true;

        System.out.println("int: " + count + "  long: " + big);
        System.out.println("char فارسی: " + fa + "  کدش: " + (int) fa);

        // ── var: استنتاج نوع (Java 10+) فقط برای متغیر محلی ──
        var message = "سلام";                 // String
        var nums    = new int[]{4, 8, 15};    // int[]
        System.out.println("var message: " + message + ", nums.length = " + nums.length);

        // ── تبدیل نوع ──
        int truncated = (int) 3.99;           // 3 — فقط قطع می‌کند
        byte overflow = (byte) 130;           // -126 — سرریز بی‌صدا!
        System.out.println("(int)3.99 = " + truncated + "   (byte)130 = " + overflow);

        // سرریز int: Math.addExact به جای + برای تشخیص
        System.out.println("MAX+1 (بی‌صدا): " + (Integer.MAX_VALUE + 1));
        try {
            Math.addExact(Integer.MAX_VALUE, 1);  // ArithmeticException پرتاب می‌کند
        } catch (ArithmeticException e) {
            System.out.println("Math.addExact → " + e.getMessage());
        }

        // ── autoboxing / unboxing ──
        Integer boxed = 42;          // int → Integer
        int unboxed = boxed;         // Integer → int
        System.out.println("boxed: " + boxed + "  unboxed: " + unboxed);

        // تله‌ی == روی Integer: فقط بازه‌ی -128..127 کش می‌شود
        Integer a = 127, b = 127;
        Integer c = 128, d = 128;
        System.out.println("127==127: " + (a == b) + "   128==128: " + (c == d)
                + "   (با equals: " + c.equals(d) + ")");

        // ── عملگرها ──
        System.out.println("5/2 = " + (5 / 2) + "   5.0/2 = " + (5.0 / 2));
        System.out.println("7 % 3 = " + (7 % 3));
        int x = 10;
        x += 5; x -= 3; x *= 2;      // عملگرهای ترکیبی
        System.out.println("x پس از عملگرهای ترکیبی: " + x);

        // short-circuit: اگر اولی false باشد، دومی ارزیابی نمی‌شود
        String s = null;
        boolean safe = (s != null) && s.length() > 0;   // بدون NPE
        System.out.println("short-circuit && نجات داد: " + safe);

        System.out.printf("pi = %.3f  on = %b  big = %,d%n", pi, on, big);
    }
}
