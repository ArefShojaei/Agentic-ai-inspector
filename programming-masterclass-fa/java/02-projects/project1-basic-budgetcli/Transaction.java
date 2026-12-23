// Transaction.java — مدل داده‌ی تراکنش با record (Java 16+)
import java.time.LocalDate;
import java.time.format.DateTimeParseException;

/** تراکنش مالی — immutable داده‌ی خالص */
public record Transaction(LocalDate date, TxType type, String category,
                         String description, double amount) {

    // ── compact constructor: اعتبارسنجی قبل از ساخت شیء ──
    public Transaction {
        if (type == null)
            throw new IllegalArgumentException("نوع تراکنش الزامی است");
        if (amount <= 0)
            throw new IllegalArgumentException("مبلغ باید مثبت باشد: " + amount);
        if (category == null || category.isBlank())
            throw new IllegalArgumentException("دسته‌بندی نمی‌تواند خالی باشد");
        Objects2.requireNonNull(category, "دسته نمی‌تواند null باشد");
        Objects2.requireNonNull(description, "توضیحات می‌تواند خالی باشد ولی null نه");
        category = category.strip();
        description = description.strip();
    }

    /** مبلغ با علامت: هزینه منفی، درآمد مثتی — برای جمع‌های stream */
    public double signedAmount() {
        return amount * type.sign();
    }

    /** کلید ماه به شکل «2025-01» — برای groupingBy */
    public String monthKey() {
        return "%04d-%02d".formatted(date.getYear(), date.getMonthValue());
    }

    /** ساخت ایمن از رشته‌های CSV/JSON — خطا با پیام فارسی */
    public static Transaction of(String dateStr, String typeStr, String category,
                                 String description, String amountStr) {
        LocalDate d;
        try {
            d = LocalDate.parse(dateStr.strip());
        } catch (DateTimeParseException e) {
            throw new IllegalArgumentException("تاریخ نامعتبر «%s» (قالب درست: 2025-01-31)".formatted(dateStr));
        }
        TxType t = TxType.of(typeStr);
        if (t == null)
            throw new IllegalArgumentException("نوع تراکنش نامعتبر: " + typeStr);
        double a;
        try {
            a = Double.parseDouble(amountStr.strip());
        } catch (NumberFormatException e) {
            throw new IllegalArgumentException("مبلغ نامعتبر: " + amountStr);
        }
        return new Transaction(d, t, category, description, a);
    }
}

/** کمکی کوچک برای null-check با پیام فارسی */
final class Objects2 {
    private Objects2() {}
    static <T> T requireNonNull(T obj, String msg) {
        if (obj == null) throw new IllegalArgumentException(msg);
        return obj;
    }
}
