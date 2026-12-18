// ---------------- Logger + Audit Trail (#49) ----------------
// لاگ برنامه و ثبت رویدادهای حساس — خروجی به Console و StringBuilder دمو

package minifw;

import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.ArrayList;
import java.util.List;

public class Logger {
    private static final DateTimeFormatter FMT =
        DateTimeFormatter.ofPattern("HH:mm:ss.SSS");

    private final List<String> auditLog = new ArrayList<>();
    private final StringBuilder consoleSink;   // برای ذخیره‌ی خروجی دمو در فایل

    public Logger(StringBuilder consoleSink) { this.consoleSink = consoleSink; }

    public void info(String message) {
        String line = "[" + LocalDateTime.now().format(FMT) + "] INFO  " + message;
        System.out.println(line);
        if (consoleSink != null) consoleSink.append(line).append('\n');
    }

    /** Audit Trail: ثبت رویداد حساس با زمان */
    public void audit(String event, String detail) {
        String line = "[" + LocalDateTime.now().format(FMT) + "] AUDIT " + event + " — " + detail;
        System.out.println(line);
        if (consoleSink != null) consoleSink.append(line).append('\n');
        auditLog.add(event + " | " + detail);
    }

    /** یک خط بدون افزودن به audit (مثلاً خروجی جدول) */
    public void raw(String line) {
        System.out.println(line);
        if (consoleSink != null) consoleSink.append(line).append('\n');
    }

    public List<String> auditLog() { return auditLog; }
}
