// ExpenseManager.java — منطق کسب‌وکار و گزارش‌های Stream-محور (فصل ۱۰ آموزش)
import java.time.LocalDate;
import java.util.Comparator;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.stream.Collectors;

/** مدیریت مجموعه‌ی تراکنش‌ها + گزارش‌گیری */
public class ExpenseManager {

    private final List<Transaction> txs;

    public ExpenseManager() { this.txs = new java.util.ArrayList<>(); }

    // ── دسترسی محدود: لیست تغییرپذیر را بیرون نمی‌دهیم ──
    public List<Transaction> all() { return List.copyOf(txs); }

    public void add(Transaction t) { txs.add(t); }

    public boolean remove(Transaction t) { return txs.remove(t); }

    public int size() { return txs.size(); }

    // ─────────── گزارش‌ها (همه با Stream) ───────────

    /** موجودی: درآمد منهای هزینه */
    public double balance() {
        return txs.stream().mapToDouble(Transaction::signedAmount).sum();
    }

    /** جمع به تفکیک دسته — groupingBy + summingDouble */
    public Map<String, Double> totalByCategory() {
        return txs.stream()
                .collect(Collectors.groupingBy(Transaction::category,
                        Collectors.summingDouble(Transaction::signedAmount)));
    }

    /** جمع به تفکیک ماه — کلید «2025-01» */
    public Map<String, Double> totalByMonth() {
        return txs.stream()
                .collect(Collectors.groupingBy(Transaction::monthKey,
                        Collectors.summingDouble(Transaction::signedAmount)));
    }

    /** همه‌ی تراکنش‌های یک ماه، مرتب بر اساس تاریخ */
    public List<Transaction> byMonth(String monthKey) {
        return txs.stream()
                .filter(t -> t.monthKey().equals(monthKey))
                .sorted(Comparator.comparing(Transaction::date))
                .toList();
    }

    /** بزرگ‌ترین هزینه (مطلق) */
    public Optional<Transaction> biggestExpense() {
        return txs.stream()
                .filter(t -> t.type() == TxType.EXPENSE)
                .max(Comparator.comparingDouble(Transaction::amount));
    }

    /** کوچک‌ترین هزینه */
    public Optional<Transaction> smallestExpense() {
        return txs.stream()
                .filter(t -> t.type() == TxType.EXPENSE)
                .min(Comparator.comparingDouble(Transaction::amount));
    }

    /** جستجو در دسته و توضیح (case-insensitive) */
    public List<Transaction> search(String query) {
        String q = query == null ? "" : query.toLowerCase();
        return txs.stream()
                .filter(t -> t.category().toLowerCase().contains(q)
                          || t.description().toLowerCase().contains(q))
                .sorted(Comparator.comparing(Transaction::date).reversed())
                .toList();
    }

    /** فیلتر بازه‌ی تاریخ */
    public List<Transaction> between(LocalDate from, LocalDate to) {
        return txs.stream()
                .filter(t -> !t.date().isBefore(from) && !t.date().isAfter(to))
                .sorted(Comparator.comparing(Transaction::date))
                .toList();
    }

    /** آمار سریع برای منو */
    public String summary() {
        long expenses = txs.stream().filter(t -> t.type() == TxType.EXPENSE).count();
        long incomes  = txs.stream().filter(t -> t.type() == TxType.INCOME).count();
        return "کل: %d تراکنش (%d هزینه، %d درآمد) — موجودی: %,.0f"
                .formatted(txs.size(), expenses, incomes, balance());
    }

    /** جدول متنی همه‌ی تراکنش‌ها (نمایش CLI) */
    public String renderTable(List<Transaction> list) {
        if (list.isEmpty()) return "  (خالی)";
        StringBuilder sb = new StringBuilder();
        sb.append("  %-10s %-6s %-12s %-28s %12s\n".formatted("تاریخ", "نوع", "دسته", "توضیح", "مبلغ"));
        sb.append("  ").append("-".repeat(76)).append("\n");
        for (Transaction t : list) {
            String desc = t.description().length() > 26
                    ? t.description().substring(0, 23) + "…" : t.description();
            sb.append("  %-10s %-6s %-12s %-28s %,12.0f\n"
                    .formatted(t.date(), t.type().label(), t.category(), desc, t.signedAmount()));
        }
        return sb.toString();
    }

    /** گزارش گروهی با عنوان (برای دسته/ماه) */
    public String renderGrouped(Map<String, Double> groups, String title) {
        StringBuilder sb = new StringBuilder("── " + title + " ──\n");
        groups.entrySet().stream()
                .sorted(Map.Entry.comparingByKey())
                .forEach(e -> sb.append("  %-18s %,14.0f\n".formatted(e.getKey(), e.getValue())));
        return sb.toString();
    }
}
