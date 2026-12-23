// TxType.java — نوع تراکنش: enum با رفتار (فصل ۵ آموزش)
public enum TxType {
    EXPENSE,   // هزینه — از بودجه کم می‌شود
    INCOME;    // درآمد — به بودجه اضافه می‌شود

    /** علامت عددی برای محاسبات: هزینه منفی، درآمد مثبت */
    public double sign() {
        return this == EXPENSE ? -1.0 : 1.0;
    }

    /** برچسب فارسی برای نمایش در CLI */
    public String label() {
        return this == EXPENSE ? "هزینه" : "درآمد";
    }

    /** parse امن ورودی کاربر (بدون exception) */
    public static TxType of(String input) {
        if (input == null) return null;
        return switch (input.trim().toLowerCase()) {
            case "e", "expense", "هزینه", "1" -> EXPENSE;
            case "i", "income", "درآمد", "2"   -> INCOME;
            default -> null;
        };
    }
}
