// BudgetApp.java — نقطه‌ی شروع و منوی CLI
// javac -encoding UTF-8 *.java && java -Dfile.encoding=UTF-8 BudgetApp
import java.io.IOException;
import java.nio.file.Path;
import java.time.LocalDate;
import java.util.List;
import java.util.Scanner;

public class BudgetApp {

    private final ExpenseManager manager = new ExpenseManager();
    private final Scanner in = new Scanner(System.in);

    public static void main(String[] args) {
        BudgetApp app = new BudgetApp();
        // seed اختیاری: data/sample.csv
        try {
            List<Transaction> seeded = CsvStore.load(Path.of("data/sample.csv"));
            seeded.forEach(app.manager::add);
            System.out.println("(داده‌ی نمونه بارگذاری شد: " + seeded.size() + " تراکنش)");
        } catch (IOException e) {
            System.out.println("(شروع با دیتابیس خالی)");
        }
        app.menuLoop();
    }

    void menuLoop() {
        while (true) {
            printMenu();
            String choice = prompt("انتخاب شما").trim();
            try {
                if (!handle(choice)) return;
            } catch (IllegalArgumentException e) {
                System.out.println("خطای ورودی: " + e.getMessage());
            } catch (IOException e) {
                System.out.println("خطای فایل: " + e.getMessage());
            }
        }
    }

    void printMenu() {
        System.out.println();
        System.out.println(manager.summary());
        System.out.println("╔══════════════════════════════════╗");
        System.out.println("║  BudgetCLI — مدیر بودجه‌ی شما     ║");
        System.out.println("╚══════════════════════════════════╝");
        System.out.println("1) افزودن تراکنش        2) فهرست همه");
        System.out.println("3) گزارش ماهانه         4) گزارش دسته‌بندی");
        System.out.println("5) جستجو/فیلتر          6) آمار کلی");
        System.out.println("7) ذخیره CSV            8) ذخیره JSON");
        System.out.println("9) بارگذاری (CSV/JSON)  0) خروج");
    }

    /** @return false یعنی خروج */
    boolean handle(String choice) throws IOException {
        switch (choice) {
            case "0" -> {
                System.out.println("خداحافظ! 👋");
                return false;
            }
            case "1" -> addTransaction();
            case "2" -> System.out.println(manager.renderTable(manager.all()));
            case "3" -> reportMonth();
            case "4" -> System.out.println(manager.renderGrouped(manager.totalByCategory(), "جمع به تفکیک دسته"));
            case "5" -> search();
            case "6" -> stats();
            case "7" -> CsvStore.save(Path.of(prompt("مسیر فایل CSV (پیش‌فرض data/budget.csv)")), manager.all());
            case "8" -> JsonStore.save(Path.of(prompt("مسیر فایل JSON (پیش‌فرض data/budget.json)")), manager.all());
            case "9" -> loadFile();
            default -> System.out.println("گزینه‌ی نامعتبر: " + choice);
        }
        return true;
    }

    void addTransaction() {
        System.out.println("— تراکنش جدید —");
        String date = prompt("تاریخ (Enter = امروز، قالب 2025-01-31)");
        if (date.isBlank()) date = LocalDate.now().toString();
        String type = prompt("نوع (1=هزینه، 2=درآمد)");
        String category = prompt("دسته (مثلاً خوراک/حمل‌ونقل/حقوق)");
        String description = prompt("توضیح");
        String amount = prompt("مبلغ (مثبت، مثلاً 120000)");
        Transaction t = Transaction.of(date, type, category, description, amount);
        manager.add(t);
        System.out.println("✓ افزوده شد: " + t);
    }

    void reportMonth() {
        String month = prompt("ماه (قالب 2025-01 یا Enter برای همه‌ی ماه‌ها)");
        if (month.isBlank()) {
            System.out.println(manager.renderGrouped(manager.totalByMonth(), "جمع به تفکیک ماه"));
        } else {
            System.out.println(manager.renderTable(manager.byMonth(month.strip())));
        }
    }

    void search() {
        String q = prompt("عبارت جستجو در دسته/توضیح");
        System.out.println(manager.renderTable(manager.search(q)));
        String range = prompt("فیلتر تاریخ؟ (Enter = خیر، یا قالب از:تا مثل 2025-01-01:2025-01-31)");
        if (!range.isBlank()) {
            String[] parts = range.split(":", 2);
            if (parts.length == 2) {
                System.out.println(manager.renderTable(
                        manager.between(LocalDate.parse(parts[0].strip()), LocalDate.parse(parts[1].strip()))));
            } else {
                System.out.println("قالب بازه درست نیست؛ باید «از:تا» باشد.");
            }
        }
    }

    void stats() {
        System.out.println(manager.summary());
        manager.biggestExpense().ifPresent(t ->
                System.out.println("بزرگ‌ترین هزینه: " + t.description() + " (" + t.category() + ") — " + t.amount()));
        manager.smallestExpense().ifPresent(t ->
                System.out.println("کوچک‌ترین هزینه: " + t.description() + " (" + t.category() + ") — " + t.amount()));
        System.out.println(manager.renderGrouped(manager.totalByCategory(), "خلاصه‌ی دسته‌ها"));
    }

    void loadFile() throws IOException {
        String path = prompt("مسیر فایل (پسوند .csv یا .json تصمیم می‌گیرد)");
        List<Transaction> loaded = path.endsWith(".json")
                ? JsonStore.load(Path.of(path))
                : CsvStore.load(Path.of(path));
        loaded.forEach(manager::add);
        System.out.println("✓ " + loaded.size() + " تراکنش بارگذاری شد");
    }

    String prompt(String label) {
        System.out.print(label + " > ");
        return in.hasNextLine() ? in.nextLine() : "";
    }
}
