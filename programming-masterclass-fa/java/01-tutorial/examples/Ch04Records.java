// Ch04Records.java — record (Java 16+): مدل داده‌ی تغییرناپذیر و فشرده
// javac Ch04Records.java && java Ch04Records
import java.time.LocalDate;
import java.util.List;
import java.util.Map;
import java.util.stream.Collectors;

public class Ch04Records {

    // ── record ساده: همه‌ی boilerplate توسط کامپایلر تولید می‌شود ──
    // فیلدهای final + constructor + accessor (بدون get!) + equals/hashCode + toString
    record Transaction(String category, double amount, LocalDate date) {}

    // ── compact constructor: اعتبارسنجی قبل از انتصاب فیلدها ──
    record Money(long rials) {
        Money {   // بدون پرانتز پارامتر — قبل از انتصاب اجرا می‌شود
            if (rials < 0)
                throw new IllegalArgumentException("مبلغ منفی: " + rials);
        }
        // متد اضافی روی record کاملاً مجاز است
        Money plus(Money other) { return new Money(rials + other.rials); }
    }

    // ── record تو در تو + متد instance ──
    record Book(String title, String author, int pages) {
        double pagesPerChapter(int chapters) { return (double) pages / chapters; }
    }

    // ── static member و پیاده‌سازی interface ──
    interface Labeled { String label(); }
    record Task(String name, int priority) implements Labeled {
        static Task urgent(String name) { return new Task(name, 10); }
        public String label() { return "[" + priority + "] " + name; }
    }

    public static void main(String[] args) {
        var t1 = new Transaction("خوراک", 890_000, LocalDate.of(2025, 1, 10));
        var t2 = new Transaction("خوراک", 890_000, LocalDate.of(2025, 1, 10));

        // toString خودکار و خوانا
        System.out.println("t1 = " + t1);

        // equals بر اساس «همه‌ی» مؤلفه‌ها — برخلاف کلاس معمولی که باید دستی می‌نوشتیم
        System.out.println("t1.equals(t2): " + t1.equals(t2));
        System.out.println("hashCode برابر: " + (t1.hashCode() == t2.hashCode()));

        // accessor بدون پیشوند get
        System.out.println("دسته: " + t1.category() + "  مبلغ: " + t1.amount());

        // مناسب به عنوان کلید Map — چون equals/hashCode درست است
        Map<Transaction, String> tags = Map.of(t1, "لازم");
        System.out.println("lookup در Map: " + tags.get(t2));

        // ── اعتبارسنجی compact constructor ──
        try {
            new Money(-5);
        } catch (IllegalArgumentException e) {
            System.out.println("خطای اعتبارسنجی: " + e.getMessage());
        }
        var total = new Money(100).plus(new Money(250));
        System.out.println("Money جمع: " + total);

        // ── ترکیب record با stream ها (این‌جا فقط چشیده) ──
        List<Transaction> txs = List.of(
                t1, t2,
                new Transaction("حمل‌ونقل", 60_000, LocalDate.of(2025, 1, 12)),
                new Transaction("سرگرمی", 120_000, LocalDate.of(2025, 2, 3)));
        Map<String, Double> byCategory = txs.stream()
                .collect(Collectors.groupingBy(Transaction::category,
                        Collectors.summingDouble(Transaction::amount)));
        System.out.println("جمع به تفکیک دسته: " + byCategory);

        System.out.println("متد روی record: " + new Book("ماتن", "عطا", 300).pagesPerChapter(10));
        System.out.println("static factory: " + Task.urgent("پایان‌دادن به فصل ۴").label());
    }
}
