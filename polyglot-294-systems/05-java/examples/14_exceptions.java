// درس ۱۴: Exception، try/catch و try-with-resources
// اجرا: java examples/14_exceptions.java
//
// Exception = مکانیزم خطای جاوا — پایه‌ی Exception Handler#15 فایل زمینه.

public class Exceptions {

    // ---- ساخت Exception سفارشی ----
    static class ValidationError extends RuntimeException {
        ValidationError(String message) { super(message); }
    }

    static class AuthError extends RuntimeException {
        AuthError(String message) { super(message); }
    }

    // متدی که خطا «پرتاب» می‌کند
    static void validateEmail(String email) {
        if (email == null || !email.contains("@")) {
            throw new ValidationError("ایمیل نامعتبر است: " + email);
        }
    }

    // checked exception: فراخواننده مجبور به try یا throws است
    static String readConfig() throws java.io.IOException {
        throw new java.io.IOException("فایل config.yml پیدا نشد");
    }

    public static void main(String[] args) {
        // ---- try / catch / finally ----
        try {
            validateEmail("ali-at-example.com");
        } catch (ValidationError e) {
            System.out.println("گرفته شد: " + e.getMessage());
        } finally {
            System.out.println("finally همیشه اجرا می‌شود (مثلاً برای بستن منبع)");
        }

        // ---- multi-catch: چند نوع در یک catch ----
        try {
            int choice = 2;
            switch (choice) {
                case 1 -> { int[] a = new int[1]; a[5] = 1; }               // ArrayIndexOutOfBounds
                case 2 -> { Object o = null; o.toString(); }                 // NullPointerException
                default -> { Integer.parseInt("abc"); }                      // NumberFormatException
            }
        } catch (ArrayIndexOutOfBoundsException | NullPointerException e) {
            System.out.println("خطای دسترسی: " + e.getClass().getSimpleName());
        } catch (RuntimeException e) {
            System.out.println("خطای زمان اجرا: " + e.getClass().getSimpleName());
        }

        // ---- checked exception باید مدیریت شود ----
        try {
            readConfig();
        } catch (java.io.IOException e) {
            System.out.println("خطای IO: " + e.getMessage());
        }

        // ---- try-with-resources: بستن خودکار منبع (AutoCloseable) ----
        try (var res = new java.io.StringWriter()) {   // بعد از بلاک، close() خودکار صدا زده می‌شود
            res.write("داده‌ی داخل منبع");
            System.out.println("منبع باز است: " + res);
        } catch (java.io.IOException e) {
            System.out.println("خطا در منبع: " + e.getMessage());
        }

        // ---- رابطه‌ی ارث‌بری خطاها ----
        try {
            throw new AuthError("توکن منقضی شده");
        } catch (ValidationError e) {                       // AuthError فرزند آن نیست
            System.out.println("ValidationError گرفته شد (نمی‌افتد)");
        } catch (RuntimeException e) {                       // AuthError فرزند این است
            System.out.println("RuntimeException گرفته شد: " + e.getMessage()
                + " (نوع دقیق: " + e.getClass().getSimpleName() + ")");
        }

        System.out.println("برنامه با موفقیت تا انتها اجرا شد");
    }
}
