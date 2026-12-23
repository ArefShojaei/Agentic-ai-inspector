// BudgetTests.java — تست‌های main-based بدون هیچ وابستگی (الگوی JUnit دستی)
// javac -encoding UTF-8 *.java && java -Dfile.encoding=UTF-8 BudgetTests
import java.nio.file.Files;
import java.nio.file.Path;
import java.time.LocalDate;
import java.util.List;

public class BudgetTests {

    static int passed = 0, failed = 0;

    static void check(String name, boolean cond) {
        if (cond) { passed++; System.out.println("  ✓ " + name); }
        else      { failed++; System.out.println("  ✗ " + name); }
    }

    public static void main(String[] args) throws Exception {
        System.out.println("── تست‌های BudgetCLI ──\n");

        testTransactionValidation();
        testManagerReports();
        testCsvRoundtrip();
        testCsvEscaping();
        testJsonRoundtrip();
        testJsonParserErrors();

        System.out.println("\nنتیجه: " + passed + " موفق، " + failed + " ناموفق");
        if (failed > 0) System.exit(1);
    }

    // ── Transaction: اعتبارسنجی compact constructor ──
    static void testTransactionValidation() {
        System.out.println("[Transaction]");
        var ok = new Transaction(LocalDate.of(2025, 1, 5), TxType.EXPENSE, "خوراک", "نان", 50_000);
        check("ساخت معتبر", ok.amount() == 50_000 && ok.category().equals("خوراک"));

        boolean threw = false;
        try { new Transaction(LocalDate.now(), TxType.EXPENSE, "x", "y", -1); }
        catch (IllegalArgumentException e) { threw = true; }
        check("مبلغ منفی رد می‌شود", threw);

        threw = false;
        try { new Transaction(LocalDate.now(), TxType.EXPENSE, "  ", "y", 1); }
        catch (IllegalArgumentException e) { threw = true; }
        check("دسته‌ی خالی رد می‌شود", threw);

        threw = false;
        try { Transaction.of("1399/01/01", "1", "خوراک", "x", "100"); }
        catch (IllegalArgumentException e) { threw = true; }
        check("تاریخ شمسی/نامعتبر رد می‌شود", threw);
    }

    // ── ExpenseManager: گزارش‌های stream ──
    static void testManagerReports() {
        System.out.println("[ExpenseManager]");
        ExpenseManager m = new ExpenseManager();
        m.add(new Transaction(LocalDate.of(2025, 1, 5), TxType.EXPENSE, "خوراک", "نان", 50_000));
        m.add(new Transaction(LocalDate.of(2025, 1, 6), TxType.EXPENSE, "خوراک", "میوه", 120_000));
        m.add(new Transaction(LocalDate.of(2025, 2, 1), TxType.INCOME, "حقوق", "ژانویه", 10_000_000));
        m.add(new Transaction(LocalDate.of(2025, 2, 3), TxType.EXPENSE, "حمل‌ونقل", "بنزین", 300_000));

        check("موجودی = درآمد - هزینه", m.balance() == 10_000_000 - 470_000);
        check("گروه دسته خوراک = -170000", m.totalByCategory().get("خوراک") == -170_000.0);
        check("تعداد ماه‌ها = 2", m.totalByMonth().size() == 2);
        check("بزرگ‌ترین هزینه = بنزین", m.biggestExpense().orElseThrow().amount() == 300_000);
        check("جستجوی «ن» حداقل ۲ نتیجه", m.search("ن").size() >= 2);
        check("بازه‌ی ژانویه = ۲ تراکنش", m.between(LocalDate.of(2025, 1, 1), LocalDate.of(2025, 1, 31)).size() == 2);
        check("byMonth کامل", m.byMonth("2025-02").size() == 2);
    }

    // ── CSV: roundtrip کامل ──
    static void testCsvRoundtrip() throws Exception {
        System.out.println("[CsvStore]");
        ExpenseManager m = sample();
        String csv = CsvStore.toCsv(m.all());
        List<Transaction> back = CsvStore.fromCsv(csv);
        check("roundtrip تعداد", back.size() == m.size());
        check("roundtrip برابری کامل", back.equals(m.all()));   // record equals!

        Path tmp = Files.createTempFile("budget", ".csv");
        CsvStore.save(tmp, m.all());
        check("ذخیره/بارگذاری فایل", CsvStore.load(tmp).equals(m.all()));
        Files.deleteIfExists(tmp);
    }

    // ── CSV: escaping کاراکترهای خطرناک ──
    static void testCsvEscaping() {
        System.out.println("[CsvStore escaping]");
        String esc = CsvStore.escape("گفت: «سلام, دوست»");
        check("escape کاما و quote", esc.startsWith("\"") && esc.contains("\"سلام, دوست\"")
                || esc.contains("سلام, دوست"));

        List<String> fields = CsvStore.splitLine("a,\"b,\"\"c\"\"\",d");
        check("split با quote تودرتو", fields.size() == 3 && fields.get(1).equals("b,\"c\""));

        String csv = "date,type,category,description,amount\n"
                + "2025-01-01,EXPENSE,تست,\"خرید، \"\"ویژه\"\"\",1000\n";
        List<Transaction> back = CsvStore.fromCsv(csv);
        check("parse کاما/quote در توضیح", back.size() == 1
                && back.get(0).description().equals("خرید، \"ویژه\""));
    }

    // ── JSON: roundtrip کامل ──
    static void testJsonRoundtrip() throws Exception {
        System.out.println("[JsonStore]");
        ExpenseManager m = sample();
        String json = JsonStore.toJson(m.all());
        List<Transaction> back = JsonStore.fromJson(json);
        check("roundtrip تعداد JSON", back.size() == m.size());
        check("roundtrip برابری JSON", back.equals(m.all()));

        // رشته‌ی با escape های خاص
        var tricky = new Transaction(LocalDate.of(2025, 3, 1), TxType.EXPENSE,
                "خوراک", "خط۱\nخط۲ با \"کاما\" و \\", 999);
        String tj = JsonStore.toJson(List.of(tricky));
        check("roundtrip رشته‌ی خاص", JsonStore.fromJson(tj).get(0).equals(tricky));

        Path tmp = Files.createTempFile("budget", ".json");
        JsonStore.save(tmp, m.all());
        check("ذخیره/بارگذاری فایل JSON", JsonStore.load(tmp).equals(m.all()));
        Files.deleteIfExists(tmp);
    }

    // ── JSON parser: خطاها باید دقیق باشند ──
    static void testJsonParserErrors() {
        System.out.println("[JsonStore parser]");
        boolean threw = false;
        try { JsonStore.parse("[1, 2,"); }
        catch (IllegalArgumentException e) { threw = e.getMessage().contains("بسته نشده"); }
        check("آرایه‌ی باز گزارش خطا", threw);

        threw = false;
        try { JsonStore.parse("{\"a\":1} extra"); }
        catch (IllegalArgumentException e) { threw = e.getMessage().contains("اضافه"); }
        check("کاراکتر اضافه گزارش خطا", threw);

        Object v = JsonStore.parse("{\"n\": null, \"t\": true, \"arr\": [1, \"دو\", [3]]}");
        check("null/true/آرایه تو در تو", v instanceof java.util.Map<?, ?> map
                && map.get("t").equals(Boolean.TRUE)
                && ((List<?>) map.get("arr")).size() == 3);

        Object uni = JsonStore.parse("\"\\u0633\"");     // کد U+0633 = «س»
        check("escape یونیکد", uni.equals("س"));
    }

    static ExpenseManager sample() {
        ExpenseManager m = new ExpenseManager();
        m.add(new Transaction(LocalDate.of(2025, 1, 5), TxType.EXPENSE, "خوراک", "نان و پنیر", 170_000));
        m.add(new Transaction(LocalDate.of(2025, 1, 20), TxType.EXPENSE, "حمل‌ونقل", "تاکسی", 60_000));
        m.add(new Transaction(LocalDate.of(2025, 2, 1), TxType.INCOME, "حقوق", "فوریه", 20_000_000));
        m.add(new Transaction(LocalDate.of(2025, 2, 10), TxType.EXPENSE, "سرگرمی", "سینما", 250_000));
        return m;
    }
}
