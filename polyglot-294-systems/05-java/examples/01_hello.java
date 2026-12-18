// درس ۱: اولین برنامه جاوا — چاپ خروجی و ساختار برنامه
// اجرا: java examples/01_hello.java  (اجرای تک‌فایلی JDK 11+ — بدون نیاز به javac)
//
// هر فایل جاوا یک public class هم‌نام فایل دارد؛ چون اینجا فایل «01_hello.java»
// است، کلاس را Hello نامیده‌ایم و java اجازه می‌دهد فایل را مستقیم اجرا کنیم.

public class Hello {

    // نقطه‌ی شروع اجرای هر برنامه جاوا متد main است:
    // public static void main(String[] args)
    public static void main(String[] args) {
        System.out.println("سلام دنیا!");                     // چاپ یک خط
        System.out.println("جاوا" + " روی " + "JDK 21");        // الحاق با +
        System.out.print("بدون خط جدید ");                     // print خط جدید اضافه نمی‌کند
        System.out.println("→ ادامه همان خط");

        System.out.printf("قالب‌بندی: نام=%s سن=%d عدد=%.2f%n", "علی", 25, 3.14159);

        System.out.println("نسخه‌ی جاوا: " + Runtime.version().feature()); // 21
        System.err.println("این یک پیام خطای آزمایشی است");   // stderr برای خطاها
    }
}
