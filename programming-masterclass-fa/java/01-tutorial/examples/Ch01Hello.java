// Ch01Hello.java — اولین برنامه‌ی جاوا: تحلیل اجزا
// کامپایل: javac Ch01Hello.java   و اجرا: java Ch01Hello
public class Ch01Hello {

    // نقطه‌ی شروع اجرای JVM — signature دقیق و اجباری
    public static void main(String[] args) {
        System.out.println("سلام، دنیا! 🌍");

        // args آرگومان‌های خط فرمان است: java Ch01Hello علی سارا
        System.out.println("تعداد آرگومان‌ها: " + args.length);
        for (int i = 0; i < args.length; i++) {
            System.out.println("  arg[" + i + "] = " + args[i]);
        }

        // شناسنامه‌ی JVM در حال اجرا — مفید برای تشخیص نسخه
        System.out.println("Java version: " + System.getProperty("java.version"));
        System.out.println("Vendor: " + System.getProperty("java.vendor"));

        // یک ترفند bytecode: برای دیدن کد میانی، در ترمینال این را اجرا کنید:
        //   javap -c Ch01Hello
        System.out.println("\nنکته: فایل Ch01Hello.class الان کنار همین فایل ساخته شده؛");
        System.out.println("با «javap -c Ch01Hello» می‌توانید bytecode واقعی JVM را ببینید!");
    }
}
