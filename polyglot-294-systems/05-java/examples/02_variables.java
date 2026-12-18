// درس ۲: متغیرها و انواع اولیه (Primitive Types)
// اجرا: java examples/02_variables.java
//
// جاوا زبانی با «تایپ ایستا» است: نوع هر متغیر باید هنگام تعریف مشخص شود.
// هشت نوع اولیه (primitive) دارد که روی استک ذخیره می‌شوند و ارزان/سریع هستند.

public class Variables {

    public static void main(String[] args) {
        // ---- انواع عددی صحیح ----
        byte  tiny   = 120;                 // ۸ بیت  → -128..127
        short small  = 30000;               // ۱۶ بیت
        int   count  = 2_000_000;           // ۳۲ بیت — زیرخط _ فقط خوانایی است
        long  big    = 9_000_000_000L;      // ۶۴ بیت — پسوند L لازم است

        // ---- انواع اعشاری ----
        float price   = 19.99f;             // ۳۲ بیت — پسوند f لازم است
        double pi     = 3.141592653589793;  // ۶۴ بیت — پیش‌فرض اعداد اعشاری

        // ---- سایر انواع اولیه ----
        char    letter = 'ج';               // یک کاراکتر یونیکد (۱۶ بیت)
        boolean active = true;              // true یا false

        System.out.println("byte=" + tiny + " short=" + small);
        System.out.println("int=" + count + " long=" + big);
        System.out.println("float=" + price + " double=" + pi);
        System.out.println("char=" + letter + " boolean=" + active);

        // ---- var: استنباط نوع (Java 10+) — نوع از سمت راست حد زده می‌شود ----
        var message = "این یک رشته است";    // کامپایلر آن را String می‌داند
        var total   = 42;                   // int
        System.out.println(message + " / نوع total فقط int است: " + total);

        // ---- ثابت‌ها با final ----
        final int MAX_USERS = 100;          // مقدارش دیگر تغییر نمی‌کند
        System.out.println("حداکثر کاربران: " + MAX_USERS);

        // ---- تبدیل نوع (Casting) ----
        int  intPart  = (int) 19.99;        // cast صریح → برش اعشار
        double widened = count;             // تبدیل خودکار (int → double)
        System.out.println("(int)19.99 = " + intPart + " , int→double = " + widened);

        // ---- محدوده‌ی انواع ----
        System.out.println("محدوده‌ی int: " + Integer.MIN_VALUE + " تا " + Integer.MAX_VALUE);
    }
}
