// Ch09Exceptions.java — checked/unchecked، try-with-resources، chaining، anti-pattern ها
// javac Ch09Exceptions.java && java Ch09Exceptions
import java.io.BufferedReader;
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;

public class Ch09Exceptions {

    // ── exception سفارشی: همیشه پیام و علت را حفظ کنید ──
    static class ServiceException extends RuntimeException {
        ServiceException(String msg, Throwable cause) {
            super(msg, cause);   // chaining: stack trace علت حفظ می‌شود
        }
    }

    // ── checked: caller مجبور به مدیریت است ──
    static String readConfig(Path path) throws IOException {
        try (BufferedReader r = Files.newBufferedReader(path, StandardCharsets.UTF_8)) {
            return r.readLine();     // close خودکار — حتی اگر خطا رخ دهد
        }
    }

    public static void main(String[] args) {
        // ── سلسله‌مراتب: Error را catch نکنید! ──
        System.out.println("سلسله‌مراتب: Throwable → Error | Exception → RuntimeException");

        // ── checked با try/catch و chaining ──
        try {
            readConfig(Path.of("/nonexistent/config.txt"));
        } catch (IOException e) {
            // علت را در wrapper حفظ می‌کنیم — stack trace اصلی از بین نمی‌رود
            ServiceException wrapped = new ServiceException("خواندن پیکربندی ناموفق: config.txt", e);
            System.out.println("wrapper: " + wrapped.getMessage());
            System.out.println("cause  : " + wrapped.getCause().getClass().getSimpleName());
        }

        // ── finally: همیشه اجرا می‌شود (برای cleanup غیر-AutoCloseable) ──
        try {
            int[] arr = {1, 2, 3};
            System.out.println("arr[10] = " + arr[10]);
        } catch (ArrayIndexOutOfBoundsException e) {
            System.out.println("1) IndexOutOfBounds: " + e.getMessage());
        } finally {
            System.out.println("   finally اجرا شد (حتی بعد از exception)");
        }

        // ── multi-catch ──
        try {
            Object o = "متن";
            Integer i = (Integer) o;    // ClassCastException
        } catch (ClassCastException | NullPointerException e) {
            System.out.println("2) multi-catch گرفتم: " + e.getClass().getSimpleName());
        }

        // ── anti-pattern های رایج (برای آموزش نمایش داده می‌شوند!) ──
        // ۱. بلعیدن ساکت — در کد واقعی ممنوع:
        try { risky(); } catch (Exception e) { /* سکوت مطلق — دیباگ جهنمی */ }
        System.out.println("3) بلعیدن ساکت: اتفاقی نیفتاد (به ظاهر!)");

        // ۲. کنترل جریان با exception — گران و ناخوانا:
        try {
            parse("abc");
        } catch (NumberFormatException e) {
            System.out.println("4) NumberFormatException: «" + e.getMessage() + "»");
        }

        // ── خواندن stack trace — از بالا به پایین ──
        try {
            level3();
        } catch (IllegalStateException e) {
            StackTraceElement[] st = e.getStackTrace();
            System.out.println("5) stack trace — فریم‌های اصلی:");
            for (int i = 0; i < Math.min(3, st.length); i++) {
                System.out.printf("   at %s.%s(%s:%d)%n",
                        st[i].getClassName(), st[i].getMethodName(),
                        st[i].getFileName(), st[i].getLineNumber());
            }
        }

        // ── suppressed exceptions در try-with-resources ──
        try (var res = new LeakyResource()) {
            throw new IllegalStateException("خطای اصلی بدنه");
        } catch (IllegalStateException e) {
            System.out.println("6) پیام اصلی: " + e.getMessage());
            for (Throwable sup : e.getSuppressed()) {
                System.out.println("   suppressed (از close): " + sup.getMessage());
            }
        }

        // ── rethrow دقیق‌تر با type refinement (Java 7+) ──
        try {
            classify();
        } catch (IOException | RuntimeException e) {
            System.out.println("7) دقیق catch شد: " + e.getClass().getSimpleName());
        }
    }

    static void risky() { throw new RuntimeException("خطای پنهان"); }
    static int parse(String s) { return Integer.parseInt(s); }
    static void level3() { level2(); }
    static void level2() { level1(); }
    static void level1() { throw new IllegalStateException("عمق ماجرا"); }

    static void classify() throws IOException {
        boolean disk = false;
        if (!disk) throw new IOException("دیسک در دسترس نیست");
    }

    // منبع سفارشی برای نمایش suppressed
    static class LeakyResource implements AutoCloseable {
        @Override public void close() {
            throw new IllegalStateException("خطا هنگام close هم!");  // suppressed می‌شود
        }
    }
}
