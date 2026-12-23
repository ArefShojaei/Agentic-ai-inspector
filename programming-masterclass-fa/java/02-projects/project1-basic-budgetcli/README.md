# پروژه‌ی ۱ — BudgetCLI: مدیریت بودجه‌ی شخصی در خط فرمان

سطح: **پایه** | فناوری: Java 21 خالص (بدون هیچ وابستگی خارجی) | حجم کد: ~۵۰۰ خط

## معرفی

BudgetCLI یک اپلیکیشن مدیریت بودجه‌ی شخصی است که کاملاً در ترمینال کار می‌کند. با آن تراکنش‌ها (هزینه/درآمد) را ثبت می‌کنید، گزارش‌های ماهانه و دسته‌بندی‌شده می‌گیرید و داده‌ها را در قالب **CSV** و **JSON** ذخیره/بازیابی می‌کنید — همه‌ی این‌ها **بدون هیچ کتابخانه‌ی خارجی**: حتی JSON serializer/parser دستی نوشته شده تا یاد بگیرید این فرمت از داخل چگونه کار می‌کند.

```
╔══════════════════════════════════╗
║  BudgetCLI — مدیر بودجه‌ی شما     ║
╚══════════════════════════════════╝
1) افزودن تراکنش        2) فهرست همه
3) گزارش ماهانه         4) گزارش دسته‌بندی
5) جستجو/فیلتر          6) آمار کلی
7) ذخیره CSV            8) ذخیره JSON
9) بارگذاری             0) خروج
```

## مفاهیم آموزشی مرتبط

| مفهوم | کجا در این پروژه؟ |
|---|---|
| `record` (Java 16+) | مدل `Transaction` — داده‌ی خالص و immutable |
| Stream API | همه‌ی گزارش‌ها: `groupingBy`, `summingDouble`, `max/min`, `filter` |
| Enum | `TxType` (هزینه/درآمد) |
| Sealed/switch expression | منوی CLI و فرمت گزارش‌ها |
| Exception ها | اعتبارسنجی ورودی کاربر و خطاهای فایل |
| `try-with-resources` | خواندن/نوشتن فایل‌ها |
| String/format | خروجی جدولی مرتب فارسی |
| تست بدون فریم‌ورک | `BudgetTests` با assert های main-based |

## معماری

```
budgetcli/
├── Transaction.java    ← record مدل داده (+ اعتبارسنجی compact constructor)
├── TxType.java         ← enum نوع تراکنش
├── ExpenseManager.java ← منطق کسب‌وکار + گزارش‌های stream-محور
├── CsvStore.java       ← ذخیره/بارگذاری CSV دستی (با escaping)
├── JsonStore.java      ← serializer و parser دستیِ JSON (بدون کتابخانه!)
├── BudgetApp.java      ← منوی CLI و نقطه‌ی شروع
├── BudgetTests.java    ← تست‌های main-based (بدون JUnit)
└── data/sample.csv     ← داده‌ی نمونه
```

جریان داده: `CLI (BudgetApp)` → `ExpenseManager` (منطق) → `Transaction` (مدل) و `CsvStore`/`JsonStore` (پایدارسازی). لایه‌ها ساده ولی مسئولیت‌ها جدا هستند — همان Separation of Concerns در مقیاس کوچک.

## پیش‌نیاز

- JDK 21 روی PATH:
```bash
java -version   # باید 21.x باشد
```

## Build و Run (لینوکس)

```bash
cd 02-projects/project1-basic-budgetcli

# کامپایل همه‌ی فایل‌ها
javac -encoding UTF-8 *.java

# اجرای برنامه‌ی تعاملی
java -Dfile.encoding=UTF-8 BudgetApp

# اجرای تست‌ها
java -Dfile.encoding=UTF-8 BudgetTests

# اجرای سریع (فایل تک‌اجرای بدون javac — Java 11+):
# (برای این باید همه‌ی کلاس‌ها در یک فایل باشند؛ این پروژه عمداً چند-فایلی است)
```

راه‌اندازی سریع بدون تایپ: `data/sample.csv` را از منو گزینه‌ی ۹ بارگذاری کنید (مسیر را `data/sample.csv` بدهید).

## توضیح کد (نکات کلیدی)

### ۱) Transaction — record با اعتبارسنجی

```java
public record Transaction(LocalDate date, TxType type, String category,
                          String description, double amount) {
    public Transaction {                       // compact constructor
        if (amount <= 0) throw new IllegalArgumentException("مبلغ باید مثبت باشد");
        if (category == null || category.isBlank()) throw new IllegalArgumentException("دسته خالی است");
    }
}
```
با record، `equals/hashCode/toString` رایگان می‌آید — یعنی می‌توانیم تراکنش‌ها را در `Set`/`Map` بدون دغدغه نگه داریم.

### ۲) گزارش‌ها — همه با Stream

```java
public Map<String, Double> totalByCategory() {
    return txs.stream()
        .collect(Collectors.groupingBy(Transaction::category,
                 Collectors.summingDouble(Transaction::signedAmount)));
}
```
هیچ حلقه‌ی دستی وجود ندارد؛ هر گزارش یک pipeline خواناست: فیلتر → گروه‌بندی → تجمیع.

### ۳) CSV با escaping

اگر توضیح تراکنش شامل `,` یا `"` باشد، ستون‌ها به‌هم می‌ریزند. `CsvStore.escape` آن را مطابق استاندارد RFC 4180 با `""` ایمن می‌کند و حین خواندن برمی‌گرداند.

### ۴) JSON دستی

`JsonStore` دو نیمه دارد:
- `toJson(List<Transaction>)` → ساخت رشته‌ی JSON با `StringBuilder` + escaping درست (`\"`, `\\`, `\n`)
- `Parser` داخلی → recursive descent مینیمال روی آرایه/شیء/رشته/عدد (~۸۰ خط)

این تمرین بهترین راه فهم «چرا کتابخانه‌هایی مثل Jackson وجود دارند» است.

### ۵) تست بدون وابستگی

```java
static int passed = 0, failed = 0;
static void check(String name, boolean cond) {
    if (cond) { passed++; System.out.println("  ✓ " + name); }
    else      { failed++; System.out.println("  ✗ " + name); }
}
```
همان الگوی AAA (Arrange-Act-Assert) که در JUnit با `@Test` و `assertEquals` دارید — این‌جا دستی.

## تمرین‌ها (۵+)

1. **مرتب‌سازی:** به منو گزینه‌ی «نمایش مرتب‌شده بر اساس مبلغ/تاریخ» اضافه کنید (با `Comparator.comparing`).
2. **دسته‌های مجاز:** `Set<String>` از دسته‌های مجاز بسازید و ورودی خارج از آن را رد کنید.
3. **بودجه‌ی ماهانه:** سقف بودجه برای هر دسته تعریف کنید و گزارش « عبور از سقف» بدهید (`Collectors.toMap` + merge).
4. **فیلتر تاریخ:** ورودی `از تاریخ/تا تاریخ` بگیرید و با `stream().filter` بازه‌ی زمانی را نشان دهید.
5. **فرمت خروجی JSON را «فشرده» کنید:** یک آرگومان pretty بگیرید و فاصله‌گذاری‌ها را حذف/اضافه کنید.
6. **واحد پول:** مبالغ را به «تومان/ریال» با `record Money` (مثل فصل ۴) مدل کنید تا از double دور شوید.
7. **تست جدید:** تستی بنویسید که CSV با کاما در توضیح را roundtrip کند و یکسان بودن را assert کند.
