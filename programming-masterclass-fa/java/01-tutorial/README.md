# آموزش جامع جاوا — نسخه‌ی مدرن (Java 21)

> این آموزش برای کسی نوشته شده که برنامه‌نویسی «متوسط» را می‌داند (یک زبان دیگر را بلد است) و می‌خواهد جاوای مدرن را از صفر تا سطح حرفه‌ای یاد بگیرد. تمرکز روی **Java 21 (LTS)** است: record ها، sealed class ها، switch expression ها، virtual thread ها و stream ها.

فهرست فصل‌ها:

1. [جاوا، JVM/JRE/JDK و اجرای اولین برنامه](#فصل-۱--جاوا-jvmjrejdk-و-اجرای-اولین-برنامه)
2. [انواع داده، `var` و رشته‌ها](#فصل-۲--انواع-داده-var-و-رشتهها)
3. [کنترل جریان و switch expression](#فصل-۳--کنترل-جریان-و-switch-expression)
4. [متدها، varargs و record ها](#فصل-۴--متدها-varargs-و-record-ها)
5. [شیءگرایی: وراثت، interface ها، sealed و enum](#فصل-۵--شیءگرایی)
6. [مدل حافظه‌ی JVM و Garbage Collection](#فصل-۶--مدل-حافظهی-jvm-و-garbage-collection)
7. [Collections و قرارداد equals/hashCode](#فصل-۷--collections-و-قرارداد-equalshashcode)
8. [Generics و type erasure](#فصل-۸--generics-و-type-erasure)
9. [Exception ها و Optional](#فصل-۹--exception-ها-و-optional)
10. [Stream ها و Lambda ها](#فصل-۱۰--stream-ها-و-lambda-ها)
11. [همزمانی: از Thread تا Virtual Thread](#فصل-۱۱--همزمانی-از-thread-تا-virtual-thread)
12. [ماژول‌ها، ابزارهای Build، تست و الگوهای طراحی](#فصل-۱۲--ماژولها-ابزارهای-build-تست-و-الگوهای-طراحی)

---

## فصل ۱ — جاوا، JVM/JRE/JDK و اجرای اولین برنامه

### جاوا چیست و چرا «یک‌بار بنویس، همه‌جا اجرا کن»؟

جاوا در سال ۱۹۹۵ توسط James Gosling در Sun Microsystems متولد شد و امروزه یکی از پرکاربردترین زبان‌های دنیا برای backend سازمانی، اندروید و سیستم‌های بزرگ‌مقیاس است. رمز موفقیت جاوا در معماری دو-مرحله‌ای آن است: شما کد را به «bytecode» کامپایل می‌کنید و JVM آن را روی هر سیستم‌عاملی اجرا می‌کند.

زنجیره‌ی ابزار جاوا سه لایه دارد:

- **JDK (Java Development Kit):** ابزار توسعه شامل کامپایلر `javac`، دیباگر، `jshell` و … . این همان چیزی است که شما نصب می‌کنید.
- **JRE (Java Runtime Environment):** فقط محیط اجرا؛ شامل JVM و کتابخانه‌های استاندارد. از Java 11 به بعد JRE مستقل حذف شد و JDK قابلیت اجرای مستقیم دارد.
- **JVM (Java Virtual Machine):** ماشین مجازی که bytecode را اجرا می‌کند. مسئولیت memory management، garbage collection، JIT compilation و امنیت sandbox را دارد.

### bytecode و JIT

وقتی `javac` را اجرا می‌کنید، خروجی شما فایل `.class` است؛ این فایل **bytecode** نام دارد — یک زبان میانی سطح پایین که JVM می‌فهمد. در زمان اجرا، JVM ابتدا bytecode را مفسراً (interpreted) اجرا می‌کند و هم‌زمان پروفایل‌گیری می‌کند: هر بخشی از کد که «داغ» شود (بارها اجرا شود)، توسط **JIT compiler** (Just-In-Time) به کد ماشین بومی CPU همان سیستم تبدیل می‌شود. به همین دلیل جاوا بعد از گرم‌شدن (warm-up) به سرعت نزدیک زبان‌های کامپایل‌شده مثل C++ می‌رسد.

### نصب JDK 21 روی لینوکس

دو راه رایج:

```bash
# روش ۱: sdkman (پیشنهادی — مدیریت چند نسخه)
curl -s "https://get.sdkman.io" | bash
sdk install java 21.0.3-tem

# روش ۲: apt (اوبونتو/دبیان)
sudo apt update && sudo apt install -y openjdk-21-jdk

# بررسی
java -version   # باید openjdk version "21..." نشان دهد
javac -version  # javac 21...
```

### سه ابزار کلیدی: javac و java و jshell

از Java 11 به بعد یک قابلیت عالی داریم: **اجرای مستقیم فایل تک‌فایلی** بدون مرحله‌ی کامپایل جداگانه:

```bash
java Hello.java        # کامپایل در حافظه + اجرا، فایل .class تولید نمی‌شود
javac Hello.java       # کامپایل معمولی → Hello.class
java Hello             # اجرای bytecode
```

و **jshell** — یک REPL تعاملی برای آزمایش سریع قطعات کد:

```
$ jshell
jshell> 2 + 3
$1 ==> 5
jshell> "abc".toUpperCase()
$2 ==> ABC
jshell> /exit
```

### تحلیل خط‌به‌خط اولین برنامه

```java
// Ch01Hello.java — اولین برنامه؛ کامپایل: javac Ch01Hello.java && java Ch01Hello
public class Ch01Hello {
    public static void main(String[] args) {
        System.out.println("سلام، دنیا! 🌍");
    }
}
```

- `public class Ch01Hello` — در جاوا هر کد اجراشدنی باید داخل کلاس باشد؛ نام فایل باید دقیقاً با نام public class یکی باشد.
- `public static void main(String[] args)` — نقطه‌ی شروع اجرا. `static` یعنی بدون ساخت شیء قابل فراخوانی است؛ `String[] args` آرگومان‌های خط فرمان را می‌گیرد.
- `System.out.println` — چاپ در stdout و رفتن به خط بعد.

### اجزای دیگر JDK که باید بشناسید

- `jar` — بسته‌بندی کلاس‌ها در فایل آرشیو `.jar`
- `javadoc` — تولید مستندات HTML از کامنت‌های `/** ... */`
- `jdb` — دیباگر خط فرمان
- `javap` — دیسمبل‌کردن bytecode (اجرای `javap -c Hello` را حتماً امتحان کنید تا bytecode واقعی را ببینید!)

> **مثال‌های این فصل:** `examples/Ch01Hello.java` و `examples/Ch01SingleFile.java`

---

## فصل ۲ — انواع داده، `var` و رشته‌ها

### انواع primitive (اولیه) — ۸ عدد

انواع primitive مستقیماً «مقدار» را نگه می‌دارند و روی **stack** زندگی می‌کنند:

| نوع | اندازه | محدوده | پیش‌فرض (فیلد) |
|---|---|---|---|
| `byte` | ۱ بایت | −۱۲۸ تا ۱۲۷ | 0 |
| `short` | ۲ بایت | −۳۲٬۷۶۸ تا ۳۲٬۷۶۷ | 0 |
| `int` | ۴ بایت | ±۲.۱ میلیارد | 0 |
| `long` | ۸ بایت | خیلی بزرگ | 0L |
| `float` | ۴ بایت | ~۷ رقم اعشار دقیق | 0.0f |
| `double` | ۸ بایت | ~۱۵ رقم اعشار دقیق | 0.0d |
| `char` | ۲ بایت | UTF-16 (حتی فارسی!) | '\u0000' |
| `boolean` | — | true/false | false |

نکته‌ی مهم برای فارسی‌زبان‌ها: `char` در جاوا UTF-16 است، پس `"سلام"` کاملاً بدون مشکل پشتیبانی می‌شود (۲ char چون هر حرف فارسی در BMP است؛ ایموجی‌های نادر ۲ char می‌گیرند).

### انواع reference

هر چیزی که با `new` یا literal رشته‌ای ساخته می‌شود یک **reference** است: `String`، آرایه‌ها، همه‌ی کلاس‌ها. متغیر reference «آدرس شیء در heap» را نگه می‌دارد، نه خود شیء را. این تمایز بعداً در بحث pass-by-value (فصل ۴) و GC (فصل ۶) حیاتی می‌شود.

### `var` — استنتاج نوع (Java 10+)

از Java 10 می‌توانید نوع محلی را از کامپایلر بخواهید استنتاج کند. `var` فقط برای متغیرهای **محلی** است — نه فیلد کلاس، نه پارامتر متد:

```java
var name = "علی";          // String
var scores = new int[]{3, 5}; // int[]
var list = new ArrayList<String>(); // ArrayList<String>
// var x;      // خطا! باید initializer داشته باشد
// var y = null; // خطا! نوع null قابل استنتاج نیست
```

### عملگرها

عملگرهای حسابی (`+ - * / %`)، مقایسه‌ای (`== != < >`)، منطقی (`&& || !`)، بیتی (`& | ^ ~ << >>`) و `>>>` (شیفت بدون علامت) — همه مانند C. نکات مهم:

- **سرریز int ساکت است:** `Integer.MAX_VALUE + 1` می‌شود `Integer.MIN_VALUE`. برای صحت ریاضی از `Math.addExact` استفاده کنید.
- تقسیم دو `int` نتیجه‌ی `int` می‌دهد: `5 / 2 == 2` اما `5.0 / 2 == 2.5`.
- `==` روی reference ها **آدرس** را مقایسه می‌کند نه محتوا؛ برای `String` همیشه `equals` بزنید.
- عملگرهای short-circuit (`&&` و `||`) عملوند دوم را در صورت امکان ارزیابی نمی‌کنند — این رفتار برای null-check حیاتی است.

### تبدیل نوع (casting)

تبدیل widening (`int → long → double`) خودکار و بدون خطر است؛ narrowing (`double → int`) صریح و ریسک‌دار:

```java
double d = 3.99;
int i = (int) d;        // 3 — فقط قطع می‌کند، گرد نمی‌کند
byte b = (byte) 130;    // -126 — سرریز!
Integer boxed = 42;     // autoboxing: int → Integer
int un = boxed;         // unboxing
```

**Autoboxing** (تبدیل خودکار primitive به wrapper مثل `Integer`) راحت است اما دو تله دارد: (۱) عملگر `==` روی دو `Integer` مقادیر خارج از بازه‌ی cache (−۱۲۸ تا ۱۲۷) آدرس مقایسه می‌کند؛ (۲) در حلقه‌های داغ performance را نصف می‌کند.

### String — تغییرناپذیری (immutability) و string pool

`String` در جاوا **immutable** است: هر «تغییر» در واقع یک شیء جدید می‌سازد. چرا؟ سه دلیل: thread-safety رایگان، امکان cache کردن hashCode، و اشتراک امن reference ها بدون ریسک تغییر ناخواسته.

**String pool:** همه‌ی literal های رشته‌ای یک‌بار در pool داخلی JVM ذخیره می‌شوند و literal های یکسان به همان شیء اشاره می‌کنند:

```java
String a = "java";
String b = "java";
String c = new String("java"); // شیء جدید خارج از pool
a == b;      // true — همان شیء pool
a == c;      // false — شیء جدید
a.equals(c); // true — محتوا برابر
c.intern() == a; // true — بازگرداندن به pool
```

هر بار که در حلقه `+` می‌زنید، شیءهای موقت بی‌شمار ساخته می‌شوند؛ به جای آن از `StringBuilder` (تک‌thread و سریع) یا `String.format`/text block استفاده کنید:

```java
// Text block (Java 15+): رشته‌ی چندخطی تمیز
var json = """
    {
      "name": "علی",
      "age": 30
    }
    """;
```

متدهای پرکاربرد: `length()`، `charAt(i)`، `substring`، `indexOf`، `split`، `strip()` (نسخه‌ی یونیکد-آگاه `trim`)، `repeat(n)`، `isBlank()`، `formatted(...)`.

> **مثال‌های این فصل:** `examples/Ch02Types.java` و `examples/Ch02Strings.java`

---

## فصل ۳ — کنترل جریان و switch expression

### if / else / while / do-while / for

ساختارها استاندارد C-مانند هستند؛ دو نکته‌ی جاوایی:

```java
// for کلاسیک
for (int i = 0; i < 10; i++) { /* ... */ }

// enhanced for — روی هر Iterable و آرایه
int[] nums = {1, 2, 3};
for (int n : nums) { /* ... */ }

// for-each روی Map
Map<String, Integer> ages = Map.of("علی", 30, "سارا", 25);
for (var e : ages.entrySet()) {
    System.out.println(e.getKey() + " → " + e.getValue());
}
```

### switch expression (Java 14+) — مدرن و قدرتمند

`switch` قدیمی statement بود (فلوک کنترل با `break` های فراموش‌شدنی). از Java 14، `switch` یک **expression** است: مقدار برمی‌گرداند، با `->` (arrow label) بدون fall-through کار می‌کند و کامپایلر exhaustiveness را چک می‌کند:

```java
int day = 3;
String نوع = switch (day) {
    case 6, 7 -> "آخر هفته";
    case 1, 2, 3, 4, 5 -> "روز کاری";
    default -> "نامعتبر";
};

// با yield وقتی بدنه‌ی چندخطی داریم
int قیمت = switch (نوع) {
    case "آخر هفته" -> 200;
    case "روز کاری" -> {
        int تخفیف = 20;
        yield 100 - تخفیف;
    }
    default -> 0;
};
```

استفاده‌ی رویایی switch expression با **pattern matching** (Java 21، `Object`): `case Integer i when i > 0 -> ...` — پیش‌نمایشی از آینده‌ی جاوا.

### Labeled break و continue

جاوا `goto` ندارد ولی برای حلقه‌های تودرتو label می‌دهد:

```java
outer:
for (int i = 0; i < 5; i++) {
    for (int j = 0; j < 5; j++) {
        if (i * j > 6) break outer;  // کل حلقه‌ی بیرونی را می‌شکند
        if (j == 2) continue outer;  // به تکرار بعدی حلقه‌ی بیرونی می‌رود
    }
}
```

استفاده‌ی زیاد از label بوی کد بد می‌دهد — معمولاً با extraction متد یا `return` حل می‌شود.

### سه‌تایی و عملگرهای ترکیبی

```java
int max = (a > b) ? a : b;
count += 5;  // معادل count = count + 5
```

> **مثال‌های این فصل:** `examples/Ch03ControlFlow.java` و `examples/Ch03SwitchExpr.java`

---

## فصل ۴ — متدها، varargs و record ها

### تعریف متد و overloading

Overload یعنی چند متد هم‌نام با امضای (signature) متفاوت — پارامترهای متفاوت. انتخاب overload در **compile-time** و بر اساس نوع‌های declared انجام می‌شود نه نوع runtime:

```java
static String greet(String name) { return "سلام " + name; }
static String greet(String name, String title) { return "سلام " + title + " " + name; }
// فقط نوع return متفاوت → خطای کامپایل؛ امضا = نام + انواع پارامتر
```

### varargs

`int...` یعنی «صفر یا چند int» که در بدنه به صورت آرایه در می‌آید:

```java
static int sum(int... numbers) {  // در بدنه: numbers از نوع int[]
    int total = 0;
    for (int n : numbers) total += n;
    return total;
}
sum();            // 0
sum(1, 2, 3);     // 6
sum(new int[]{4, 5}); // 9 — آرایه هم می‌شود
```

قاعده: varargs باید **آخرین** پارامتر باشد و هر متد حداکثر یک varargs دارد.

### Pass-by-value — حتی برای شیءها

جاوا **همیشه** pass-by-value است. برای primitive ها مقدار کپی می‌شود؛ برای reference ها «آدرس» کپی می‌شود. نتیجه: نمی‌توانید متغیر فراخوان‌کننده را reassign کنید، ولی می‌توانید **محتوای شیء** را تغییر دهید:

```java
static void mutate(StringBuilder sb) { sb.append("!"); } // تغییر محتوا دیده می‌شود
static void reassign(StringBuilder sb) { sb = new StringBuilder("جدید"); } // دیده نمی‌شود
```

### Recursion

هر فراخوانی متد یک **stack frame** می‌گیرد؛ عمق پیش‌فرض حدود چند هزار است و عبور از آن `StackOverflowError` می‌دهد. بازگشتی کلاسیک فیبوناچی نمونه‌ی آموزشی خوبی برای closure های پروژه‌ی پارسیک است:

```java
static long fib(int n) {
    return n < 2 ? n : fib(n - 1) + fib(n - 2);
}
// نسخه‌ی مؤثر با memoization یا tail-recursion دستی
```

### record (Java 16+) — حمل‌کننده‌ی داده‌ی تغییرناپذیر

`record` فشرده‌ترین ابزار جاوا برای مدل‌سازی «فقط داده» است. این یک خط:

```java
public record Transaction(String category, double amount, LocalDate date) {}
```

معادل کلاسی است که کامپایلر خودش می‌سازد:

- فیلدهای `private final` برای هر مؤلفه
- constructor «canonical» با همان پارامترها
- accessor های `category()`، `amount()`، `date()` (بدون `get`!)
- `equals`، `hashCode` و `toString` بر اساس **تمام** مؤلفه‌ها
- کلاس `final` (نمی‌تواند والد داشته باشد)

می‌توانید constructor فشرده (compact) برای اعتبارسنجی بنویسید:

```java
public record Money(long ریال) {
    public Money {                     // compact constructor — قبل از انتصاب اجرا می‌شود
        if (ریال < 0) throw new IllegalArgumentException("مقدار منفی: " + ریال);
    }
}
```

قواعد: record می‌تواند interface پیاده کند، static member داشته باشد، و مؤلفه‌اش `record` تو در تو باشد. نمی‌تواند `abstract` باشد یا extends کند. **چه زمانی record؟** وقتی مدل شما «داده‌ی خالص» است (DTO، کلید Map، مقدار بازگشتی). وقتی رفتار قابل‌تغییر و identity مهم است، کلاس معمولی بزنید.

> **مثال‌های این فصل:** `examples/Ch04Methods.java` و `examples/Ch04Records.java`

---

## فصل ۵ — شیءگرایی

### class و object

کلاس «نقشه» است، شیء «ساخته‌شده از نقشه». هر شیء **state** (فیلدها)، **behavior** (متدها) و **identity** (آدرس منحصربه‌فرد) دارد:

```java
public class Account {
    private final String owner;   // state
    private long balance;

    public Account(String owner, long opening) {  // constructor
        this.owner = owner;
        this.balance = opening;
    }
    public void deposit(long amount) { balance += amount; }
    public long getBalance() { return balance; }
}
```

### Encapsulation

فیلدها `private`، دسترسی از طریق متدهای public. سه سود: کنترل اعتبارسنجی در یک نقطه، آزادی تغییر representation داخلی بدون شکستن API، و thread-safety قابل‌مدیریت. برای فیلدهای immutable از `final` استفاده کنید — «final فیلد» یعنی «یک‌بار انتصاب، برای همیشه».

### وراثت (inheritance) و polyorphism

با `extends` یک کلاس فقط **یک** والد دارد (single inheritance). `super` برای دسترسی به والد، و `@Override` برای بازنویسی متدها. Polymorphism: نوع static (compile-time) تصمیم می‌گیرد «چه متدی مجاز است»، نوع dynamic (runtime) تصمیم می‌گیرد «کدام override اجرا شود»:

```java
class Animal { public String sound() { return "..."; } }
class Dog extends Animal { @Override public String sound() { return "هاپ هاپ"; } }
Animal a = new Dog();
a.sound(); // «هاپ هاپ» — dispatch پویا
```

قواعد: constructor والد قبل از بدنه‌ی فرزند اجرا می‌شود؛ متد `static` override نمی‌شود (فقط hide می‌شود)؛ فیلدها polymorphic نیستند.

### abstract class و interface

- **abstract class:** می‌تواند state (فیلد) و پیاده‌سازی داشته باشد؛ نمی‌توان از آن `new` گرفت؛ برای اشتراک کد بین خویشاوندان نزدیک.
- **interface:** قرارداد رفتاری؛ از Java 8 می‌تواند متد `default` (با بدنه)، `static` و از Java 9 متد `private` داشته باشد. یک کلاس می‌تواند **چند** interface را پیاده کند.

```java
interface Payment {
    void pay(long amount);
    default String currency() { return "IRR"; }   // پیاده‌سازی پیش‌فرض
    static Payment noop() { return amount -> {} } // static factory
}
```

### Sealed classes (Java 17+)

`sealed` سلسله‌مراتب وراثت را **قفل** می‌کند: فقط کلاس‌هایی که با `permits` نام برده شده‌اند می‌توانند ارث ببرند. ارزش اصلی در ترکیب با pattern matching در switch است — کامپایلر می‌داند «همه‌ی حالت‌ها» را پوشش داده‌اید:

```java
public sealed interface Shape permits Circle, Square, Triangle {}
public record Circle(double r) implements Shape {}
public record Square(double a) implements Shape {}
public record Triangle(double b, double h) implements Shape {}

double area(Shape s) {
    return switch (s) {           // بدون default! کامپایلر exhaustiveness را تضمین می‌کند
        case Circle c -> Math.PI * c.r() * c.r();
        case Square q -> q.a() * q.a();
        case Triangle t -> 0.5 * t.b() * t.h();
    };
}
```

زیرکلاس‌های sealed باید `final`، `sealed` یا `non-sealed` باشند. **record ها ذاتاً final هستند** و با sealed عالی بازی می‌کنند.

### record vs class — کدام و کی؟

| معیار | record | class |
|---|---|---|
| هدف | داده‌ی خالص | رفتار + state پیچیده |
| تغییرپذیری | همیشه immutable | هرچه بخواهید |
| equals/hashCode | بر اساس همه‌ی مؤلفه‌ها | خودتان می‌نویسید |
| وراثت | نمی‌تواند extends کند | بله |
| identity | نامرئی (ارزشی) | مهم (== آدرس) |

### enum — مفصل

`enum` نوع شمارشی type-safe است؛ در واقع کلاس نهایی است که تعداد ثابتی instance دارد:

```java
public enum Planet {
    MERCURY(3.3e23, 2.44e6),  // هر ثابت با constructor ساخته می‌شود
    EARTH(5.97e24, 6.37e6);

    private final double mass, radius;   // enum می‌تواند فیلد و متد داشته باشد
    Planet(double mass, double radius) { this.mass = mass; this.radius = radius; }

    public double surfaceGravity() { return 6.67e-11 * mass / (radius * radius); }
}

Planet p = Planet.EARTH;
double w = 70 * p.surfaceGravity();
```

قابلیت‌های پیشرفته: بدنه‌ی مخصوص هر ثابت (constant-specific body)، پیاده‌سازی interface، و `EnumSet`/`EnumMap` که به‌صورت آرایه‌/bitmask داخلی فوق‌سریع هستند. `switch` روی enum هم exhaustive-check می‌شود. enum در JDK همه‌جا هست: `TimeUnit`، `DayOfWeek`، `FileVisitResult`.

> **مثال‌های این فصل:** `examples/Ch05Oop.java` و `examples/Ch05SealedEnum.java`

---

## فصل ۶ — مدل حافظه‌ی JVM و Garbage Collection

این فصل «جادوی پشت پرده» را باز می‌کند — چیزی که جاوا را از C++ جدا می‌کند و دانستنش برای دیباگOutOfMemory و tuning ضروری است.

### نقشه‌ی حافظه‌ی فرآیند JVM

- **Stack (پشته):** هر thread یک stack خودش را دارد؛ هر فراخوانی متد یک **frame** (متغیرهای محلی + آدرس بازگشت). دسترسی فوق‌سریع، اندازه‌ی محدود (پیش‌فرض ~۱MB). خالی‌شدن آن = `StackOverflowError`.
- **Heap (کمانه):** حافظه‌ی اشتراکی همه‌ی thread ها؛ خانه‌ی همه‌ی شیءها و آرایه‌ها. مدیریتش با **GC**. پرشدنش = `OutOfMemoryError: Java heap space`.
- **Metaspace:** metadata کلاس‌ها (ساختار کلاس، روش‌ها) — از heap جدا، در حافظه‌ی native و رشد پویا. `OutOfMemoryError: Metaspace` معمولاً یعنی classloader leak.
- سایر: code cache (کد JIT-شده)، thread-local حافظه‌ها، direct memory (`ByteBuffer.allocateDirect`).

```
Stack (per-thread)          Heap (مشترک)
┌──────────────┐     ┌─────────────────────────┐
│ frame: main  │     │  young generation       │
│  ref: a ─────┼────>│   eden + survivors      │
│ frame: foo   │     │  old generation         │
│  ref: b ─────┼────>│   شیءهای عمرِبلند        │
└──────────────┘     └─────────────────────────┘
```

### Generational hypothesis و young/old

مشاهده‌ی تجربی: «اکثر شیءها زود می‌میرند». JVM بر این اساس heap را نسل‌بندی می‌کند:

- **Young generation:** هر شیء نو در **eden** متولد می‌شود. GC جوان (minor GC) مکرر، سریع و stop-the-world کوتاه است؛ بازمانده‌ها به **survivor space** ها منتقل و پس از چند نجات به old تبلیغ (promote) می‌شوند.
- **Old generation:** اشیای کهن‌تر؛ GC آن (major/full) نادرتر و سنگین‌تر است.

### الگوریتم‌های GC — کدام، کی؟

| GC | هدف | توقف (pause) | مناسب |
|---|---|---|---|
| **Serial** | تک‌core، heap کوچک | متوسط | CLI tool های کوچک، container با ۱ CPU |
| **Parallel** | throughput | طولانی اما کل work کم | batch processing |
| **G1** (پیش‌فرض از 9) | تعادل | قابل‌پیش‌بینی (goal قابل‌تنظیم `-XX:MaxGCPauseMillis`) | heap چند تا ده‌ها GB |
| **ZGC** | latency فوق‌کم | <۱ms حتی برای heap های TB | سرویس‌های حساس به تأخیر |

انتخاب با `-XX:+UseZGC` و رصد با `-Xlog:gc`:

```bash
java -Xms512m -Xmx2g -XX:+UseZGC -Xlog:gc:gc.log MyApp
```

### Reference های قوی و ضعیف

اگر هیچ reference ای به شیء نباشد، GC آن را پس می‌گیرد. اما انواع ضعیف‌تر از reference عادی هم داریم:

- `WeakReference<T>` — GC هر وقت بخواهد (حتی وسط heap پر نیست) شیء را پس می‌گیرد. کاربرد کلاسیک: cache های موقت مثل `WeakHashMap`.
- `SoftReference<T>` — فقط هنگام فشار حافظه پس گرفته می‌شود؛ cache حافظه‌محور.
- `PhantomReference` — برای cleanup بعد از مرگ (جایگزین مدرن finalize).

### چرا finalize() بد است؟

`Object.finalize()` قبل از reclaim شدن صدا زده می‌شد اما: زمان اجرایش نامعین است، شیء می‌تواند با «self-resurrection» زنده بماند، performance را افت می‌دهد و از Java 18 **deprecation for removal** خورده. جایگزین: `try-with-resources` (فصل ۹) و `Cleaner`.

### WeakReference در عمل

```java
var strong = new byte[10_000_000];
var ref = new WeakReference<>(strong);
System.out.println(ref.get() != null); // true
strong = null;                          // آخرین reference قوی حذف شد
System.gc();                            // درخواست (نه تضمین!) اجرای GC
System.out.println(ref.get());          // null — شیء مُرد
```

### OutOfMemoryError — خواندن و دیباگ

```
java.lang.OutOfMemoryError: Java heap space
```

یعنی heap پر است و GC نتوانست جا باز کند. علل رایج: cache بی‌سقف (fix: `WeakHashMap` یا size limit)، `static` collection که هرگز خالی نمی‌شود، listener های فراموش‌شده، substring قدیمیِ نگه‌داشته‌شده. ابزار: `-XX:+HeapDumpOnOutOfMemoryError` سپس تحلیل heap dump با **Eclipse MAT** یا `jmap`/`jcmd`. تله‌ی `-Xmx`: اگر container دارید، `MaxRAMPercentage` بهتر از عدد ثابت است.

> **مثال‌های این فصل:** `examples/Ch06Memory.java` (GC و WeakReference) و `examples/Ch06GcDemo.java`

---

## فصل ۷ — Collections و قرارداد equals/hashCode

### خانواده‌ی Collection Framework

```
Iterable
└── Collection
    ├── List (مرتب، تکراری): ArrayList, LinkedList, Vector(منسوخ)
    ├── Set (بدون تکرار): HashSet, LinkedHashSet, TreeSet
    └── Queue/Deque: ArrayDeque, PriorityQueue, LinkedList
Map (کلید→مقدار): HashMap, LinkedHashMap, TreeMap, ConcurrentHashMap
```

متدهای کارخانه‌ی غیرتغییرپذیر (immutable factory) — همیشه از این‌ها شروع کنید:

```java
List<String> names = List.of("علی", "سارا");        // immutable!
Map<String, Integer> m = Map.of("a", 1, "b", 2);
var mut = new ArrayList<>(names);                   // کپی تغییرپذیر
```

### ArrayList vs LinkedList — واقعیت عملی

`ArrayList` آرایه‌ی پویا است: دسترسی تصادفی O(1)، append آمورتایز O(1)، وسط‌درج O(n) **اما** با ثابت بسیار کوچک (System.arraycopy بومی). `LinkedList` لیست پیوندی دوطرفه است: دسترسی O(n)، حافظه‌ی بیشتر per element (node + دو pointer). **در عمل تقریباً همیشه ArrayList برنده است** حتی برای صف/پشته (از `ArrayDeque` استفاده کنید که از هر دو LinkedList و ArrayList برای آن کار سریع‌تر است).

### داخل HashMap چه می‌گذرد؟

`HashMap` آرایه‌ای از **bucket** ها است:

1. `hashCode()` کلید محاسبه و با mixing به index bucket نگاشت می‌شود.
2. برخورد (collision) → bucket به **لیست پیوندی** تبدیل می‌شود.
3. اگر طول لیست ≥ ۸ و آرایه ≥ ۶۴ باشد، **treeify**: لیست به **red-black tree** تبدیل می‌شود و بدترین حالت از O(n) به O(log n) بهبود می‌یابد (مهم برای attack های hash-collision).
4. load factor 0.75 — عبور از آن = resize و rehash همه‌ی entry ها. پس ظرفیت اولیه‌ی درست (`new HashMap<>(10_000)`) از resize های مکرر جلوگیری می‌کند.

از Java 9 entry ها به bucket های SHA-style مرتب شده‌اند و از Java 8 `Node` ها هم bucket هم tree می‌شوند.

### قرارداد equals/hashCode — مهم‌ترین قرارداد جاوا

اگر `a.equals(b) == true` آنگاه **الزاماً** `a.hashCode() == b.hashCode()`. تخلف از این قانون = گم‌شدن شیء در `HashSet`/`HashMap`:

```java
class BadKey {
    final int id;
    BadKey(int id) { this.id = id; }
    @Override public boolean equals(Object o) {
        return o instanceof BadKey k && k.id == id;
    }
    // hashCode override نشده! → دو شیءِ برابر در دو bucket جدا می‌افتند
}
```

قواعد کامل equals: reflexive، symmetric، transitive، consistent و `x.equals(null) == false`. راه مدرن: از **record** استفاده کنید که هر دو را درست تولید می‌کند!

### Comparable و Comparator

- `Comparable<T>` — «ترتیب طبیعی»: `a.compareTo(b)`؛ مثلاً `String` الفبایی، `Integer` عددی.
- `Comparator<T>` — ترتیب‌های جایگزین و ترکیبی:

```java
Comparator<Person> byAgeThenName =
    Comparator.comparingInt(Person::age)
              .thenComparing(Person::name)
              .reversed();
list.sort(byAgeThenName);
// یا در جریان: .sorted(byAgeThenName)
```

`Collections.binarySearch` فقط روی لیست **مرتب** درست کار می‌کند.

### Iterable و for-each

هر کلاسی که `Iterable<T>` را پیاده کند (`iterator()` برگرداند) در for-each قابل استفاده است:

```java
class Range implements Iterable<Integer> {
    private final int lo, hi;
    Range(int lo, int hi) { this.lo = lo; this.hi = hi; }
    public Iterator<Integer> iterator() {
        return new Iterator<>() {
            int cur = lo;
            public boolean hasNext() { return cur <= hi; }
            public Integer next() { return cur++; }
        };
    }
}
for (int i : new Range(1, 5)) System.out.println(i); // 1 2 3 4 5
```

> **مثال‌های این فصل:** `examples/Ch07Collections.java` و `examples/Ch07HashCode.java`

---

## فصل ۸ — Generics و type erasure

### چرا Generics؟

قبل از Java 5، collection ها `Object` نگه می‌داشتند و هر بار cast می‌کردید — خطاهای ClassCastException در runtime. Generics نوع را به **compile-time** می‌برد: `List<String>` یعنی کامپایلر تضمین می‌کند فقط String داخل است.

### Type erasure — حقیقت ناخوشایند

در runtime اطلاعات type parameter **پاک می‌شود**: `List<String>` و `List<Integer>` هر دو فقط `List` هستند. کامپایلر erase می‌کند، cast های امن در محل خروجی درج می‌کند و bridge method برای وراثت generic می‌سازد. عوارض:

```java
new ArrayList<String>() == new ArrayList<Integer>() // کلاس یکسان
// new T[10]        // خطا — نوع T در runtime نیست
// if (x instanceof List<String>) // خطا — فقط wildcard مجاز: List<?>
T t = (T) obj;      // unchecked warning — cast به Object در واقع
```

به همین دلیل varargs generic (`List<String>...`) heap pollution می‌سازد: آرایه covariant است اما generic نه.

### Wildcard ها — انعطاف API

- `? extends T` — «T یا فرزندش»؛ فقط **خواندن** (producer): `List<? extends Number>` می‌توانید `get` کنید `Number`، ولی `add` نمی‌توانید (جز null).
- `? super T` — «T یا والدش»؛ فقط **نوشتن** (consumer): `List<? super Integer>` می‌توانید `add(Integer)` کنید ولی `get` فقط `Object` می‌دهد.

قاعده‌ی طلایی **PECS**: **P**roducer `extends`، **C**onsumer `super` — همان چیزی که signature متد `copy` در JDK است:

```java
// src فقط خوانده می‌شود (producer) → extends
// dest فقط نوشته می‌شود (consumer) → super
static <T> void copy(List<? extends T> src, List<? super T> dest) {
    for (T t : src) dest.add(t);
}
```

### Bounded types

```java
static <T extends Comparable<T>> T max(List<T> list) { ... }
static <T extends Number & Comparable<T>> T pick(T a, T b) { ... } // چند bound
```

### Heap pollution و @SafeVarargs

وقتی متغیری با generic type به شیء از نوع دیگر اشاره می‌کند، `ClassCastException` در جایی دور از علت رخ می‌دهد. اگر API شما varargs generic دارد و مطمئنید امن است، `@SafeVarargs` هشدار را خاموش می‌کند (قانون: آرایه‌ی varargs را **به بیرون نشت ندهید**).

### Generics در طراحی API

```java
// بد: متد خروجی raw
Map groupBy(List raw);

// خوب: generic با wildcard دقیق
static <K, V> Map<K, List<V>> groupBy(List<V> items, Function<V, K> keyFn) {
    return items.stream().collect(Collectors.groupingBy(keyFn));
}
```

الگوی `<T extends ...>` در static factory، `<R>` برای «نوع خروجی را caller تعیین کند» (مثل `Optional.map`) و self-type ها (`<T extends Enum<T> & Comparable<T>`) از JDK را مطالعه کنید.

> **مثال‌های این فصل:** `examples/Ch08Generics.java` و `examples/Ch08Wildcards.java`

---

## فصل ۹ — Exception ها و Optional

### سلسله‌مراتب

```
Throwable
├── Error            → فاجعه JVM: OutOfMemoryError, StackOverflowError — catch نکنید!
└── Exception
    ├── RuntimeException (unchecked) → باگ برنامه: NPE, IllegalArgument, IndexOutOfBounds
    └── بقیه (checked) → شرایط بیرونی: IOException, SQLException
```

- **Checked:** کامپایلر می‌ forced کند یا `catch` کنید یا `throws` اعلام کنید. فلسفه: «شرایط قابل بازیابی که caller باید بداند». در جاوا مدرن کمتر استفاده می‌شود (اکثر کتابخانه‌های جدید فقط unchecked پرتاب می‌کنند).
- **Unchecked:** اشتباه برنامه‌نویسی؛ اصلاح باید در کد باشد نه در catch.

### try-with-resources — مدیریت منبع درست

هر `AutoCloseable` باید بسته شود؛ try-with-resources کامپایلر را مسئول می‌کند — حتی در صورت exception:

```java
// بدون فرمان close دستی، در صورت خطا resource نشت می‌کند
try (var in = new BufferedReader(new FileReader("data.txt"));
     var out = new PrintWriter(Files.newBufferedWriter(Path.of("out.txt")))) {
    String line;
    while ((line = in.readLine()) != null) out.println(line.toUpperCase());
}  // close خودکار به ترتیب معکوس اعلام، حتی هنگام exception
```

suppressed exception ها (exception های close) با `getSuppressed()` در دسترس‌اند — برخلاف finally دستی که یکی را می‌بلعد.

### Exception chaining — ردگیری علت

هرگز stack trace را نبلعید؛ علت را wrapper کنید:

```java
catch (SQLException e) {
    // cause را حفظ کن؛ stack trace کامل باقی می‌ماند
    throw new ServiceException("ذخیره‌ی سفارش ناموفق بود: " + orderId, e);
}
```

### Anti-pattern های رایج (و چرا بدند)

```java
// ۱. catch و بلعیدن ساکت — خطا محو می‌شود، دیباگ جهنم می‌شود
try { risky(); } catch (Exception e) {}

// ۲. Exception کلی در سطح API — caller نمی‌داند چه خطایی و چگونه واکنش نشان دهد
void process() throws Exception

// ۳. کنترل جریان با exception — exception ها fillInStackTrace گران‌اند؛ برای منطق عادی return کنید

// ۴. catch در سطح اشتباه — در جایی catch کنید که «بازیابی» ممکن است، نه هر جا

// ۵. Log and rethrow دوبل — همان خطا دوبار در لاگ؛ یکی کافی است
```

### خواندن stack trace

```
Exception in thread "main" java.lang.NullPointerException
    at com.shop.Order.total(Order.java:42)     ← محل واقعی خطا (بالای trace)
    at com.shop.Cart.checkout(Cart.java:88)    ← فراخواننده
    at com.shop.Main.main(Main.java:15)        ← نقطه‌ی شروع
Caused by: java.lang.IllegalStateException     ← علت زنجیره‌ای — این را هم بخوانید!
    at ...
```

از **بالا** شروع کنید؛ خط اول نوع، فریم اول محل. `Caused by` ها را به ترتیب به سمت علت ریشه بروید.

### Optional — ضد null (مفصل)

`null` مشکل ۱ میلیارد دلاری است: return null یعنی caller باید «یادش باشد» چک کند — و یادش نمی‌رود! `Optional<T>` نوع را مجبور می‌کند «نبودن» را در signature اعلام کند:

```java
Optional<User> findByName(String name);  // صریح: ممکن است نباشد

// مصرف درست
findByName("علی").map(User::email).orElse("نامشخص");

var name = find
    .filter(u -> u.active())
    .map(User::name)
    .orElseGet(() -> generateGuestName());

// اگر presence-check رایج است
if (find.isPresent()) { ... }

// throw اگر حتماً باید باشد
User u = find.orElseThrow(() -> new UserNotFound(name));
```

چیزهایی که **نباید** کنید: `Optional` به عنوان فیلد/پارامتر (سربار و ابهام)، `Optional.get()` بدون چک (بهتر: orElseThrow)، `Optional.of(nullable)` (NPE فوری — اشتباه رایج؛ `ofNullable` برای ورودی مشکوک)، `isPresent()+get()` زنجیره‌ای (به map/filter مهاجرت کنید). قانون: Optional فقط **نوع خروجی** متدهایی که ممکن است مقدار نداشته باشند.

> **مثال‌های این فصل:** `examples/Ch09Exceptions.java` و `examples/Ch09Optional.java`

---

## فصل ۱۰ — Stream ها و Lambda ها

### Lambda و functional interface

هر lambda به یک **functional interface** (دقیقاً یک متد abstract) نگاشت می‌شود: `Runnable`، `Comparator<T>`، `Function<T,R>`، `Predicate<T>`، `Supplier<T>`، `Consumer<T>`، `BiFunction<T,U,R>`. JDK صدها primitive-specialized هم دارد (`IntFunction`، `ToIntFunction`…).

```java
Function<String, Integer> len = String::length;   // method reference
BiFunction<Integer, Integer, Integer> add = (a, b) -> a + b;
Runnable nop = () -> {};
```

سه شکل method reference: `Type::staticMethod`، `obj::instanceMethod`، `Type::instanceMethod` (نمونه‌ی تابع اولِ پارامتر: `String::toUpperCase`).

### Pipeline ها و lazy evaluation

`source → operation های intermediate (lazy) → terminal (eager)`:

```java
List<String> top = orders.stream()
    .filter(o -> o.amount() > 100_000)   // intermediate — تا terminal اجرا نمی‌شود
    .map(Order::customer)                 // intermediate
    .distinct()                           // intermediate
    .limit(3)                             // intermediate — short-circuit
    .toList();                            // terminal — اینجا همه‌چیز اجرا می‌شود
```

**چرا lazy؟** ترکیب بهینه: `limit(3)` باعث می‌شود فقط ابتدای source پیمایش شود؛ اگر eager بود، کل لیست پردازش و بعد cut می‌شد. یک بار `peek` اضافه کنید و ببینید عناصر «تک‌به‌تک» کل pipeline را طی می‌کنند نه مرحله‌به‌مرحله.

### عملیات‌های کلیدی terminal

`forEach`، `toList`/`collect`، `count`، `anyMatch/allMatch/noneMatch` (short-circuit!)، `findFirst/findAny`، `reduce`، `min/max` (با Comparator)، `toArray`.

### جمع‌بندی داده: collect و groupingBy

```java
// گروه‌بندی بر اساس کلید
Map<String, List<Order>> byCustomer = orders.stream()
    .collect(Collectors.groupingBy(Order::customer));

// گروه‌بندی + جمع مبلغ هر گروه
Map<String, Long> totals = orders.stream()
    .collect(Collectors.groupingBy(Order::customer, Collectors.summingLong(Order::amount)));

// پارتیشن‌بندی دوتایی
Map<Boolean, List<Order>> split = orders.stream()
    .collect(Collectors.partitioningBy(o -> o.amount() > 1000));

// join رشته‌ای
String names = users.stream().map(User::name).collect(Collectors.joining(", "));

// ساخت Map با زوج‌سازی
Map<String, Integer> byName = users.stream()
    .collect(Collectors.toMap(User::name, User::age, (a, b) -> b));
```

### flatMap — پهن‌کردن

وقتی هر عنصر خودش چندین عنصر می‌سازد (split کلمه‌ها، sub-list ها):

```java
List<String> words = sentences.stream()
    .flatMap(s -> Arrays.stream(s.split(" ")))   // Stream<String> از هر String
    .map(String::toLowerCase)
    .distinct()
    .sorted()
    .toList();
```

### Primitive streams

`IntStream`/`LongStream`/`DoubleStream` برای اجتناب از boxing و دسترسی به `range`، `sum`، `average`، `summaryStatistics`:

```java
IntStream.rangeClosed(1, 100).filter(n -> n % 3 == 0).sum();
"java".chars().map(Character::toUpperCase).forEach(c -> System.out.print((char) c));
```

### Parallel streams — قدرت و خطر

`parallelStream()` داده را partition می‌کند و روی ForkJoinPool مشترک (تعداد core ها worker) اجرا می‌کند. **خطرات:**

1. **Stateful lambda و mutation مشترک:** `list.add(...)` از چند thread = داده‌خرابی. قانون: هر عناصر باید **مستقل** و **بدون side-effect** پردازش شوند.
2. منبع_split-friendly: `ArrayList`/آرایه/`IntStream.range` عالی؛ `LinkedList` و iterator ها ضعیف.
3. workload کوچک؟ overhead تقسیم غالب می‌شود و کد **کندتر** می‌شود.
4. محیط: در container با CPU محدود یا زیر load، ForkJoinPool مشترک می‌تواند گرسنگی بدهد.

قاعده: parallel فقط وقتی N بزرگ (≥۱۰هزار عنصر) و عملیات هر عنصر سنگین و مستقل است؛ در غیر این صورت sequential بنویسید و با benchmark (JMH) تأیید کنید.

### چرا mutation داخل stream بد است

```java
var results = new ArrayList<Integer>();
orders.stream().map(o -> { results.add(o.id()); return o; })... // بد!
```

سه دلیل: (۱) با parallel غیرقطعی و خراب می‌شود، (۲) قابلیت بهینه‌سازی lazy را می‌شکند، (۳) اخلاق functional را نقض می‌کند — «یک operation باید خروجی بسازد نه اثر جانبی». جمع‌کردن را به `collect` و `Collector` بسپارید؛ `forEach` فقط برای I/O (چاپ، نوشتن فایل).

> **مثال‌های این فصل:** `examples/Ch10Streams.java` و `examples/Ch10Parallel.java`

---

## فصل ۱۱ — همزمانی: از Thread تا Virtual Thread

### چرا Thread؟

CPU های مدرن چند core دارند و عملیات I/O (شبکه، دیسک، دیتابیس) thread را «منتظر» می‌کنند. اگر هر request یک thread داشته باشد، پشت I/O شما thread بلاک می‌شود و منابع سیستم هدر می‌رود. راه‌حل‌های جاوا در طول زمان: raw Thread → thread pool → async (CompletableFuture) → **virtual threads (21)**.

### Thread و Runnable/Callable

```java
Thread t = new Thread(() -> System.out.println("در thread: " + Thread.currentThread()));
t.start();   // هرگز run() را مستقیم صدا نزنید — thread جدید ساخته نمی‌شود
t.join();    // صبر تا پایان

// Callable نتیجه برمی‌گرداند و می‌تواند exception پرتاب کند
Callable<Integer> task = () -> { Thread.sleep(100); return 42; };
```

### synchronized و volatile — memory visibility

مدل حافظه‌ی جاوا (JMM) تضمین نمی‌کند تغییرات یک thread بدون همگام‌سازی برای thread دیگر «فوراً» دیده شود — CPU cache و compiler می‌توانند مقدار را register/cache نگه دارند:

- **volatile:** خواندن/نوشتن متغیر همیشه مستقیم به حافظه‌ی اصلی می‌رود؛ می‌چسباند barrier. برای پرچم یک‌متغیره عالی؛ اما «چند پرچم» یا check-then-act را امن نمی‌کند (race باقی می‌ماند).
- **synchronized:** mutex + visibility با هم؛ فقط یک thread داخل critical section.

```java
class Counter {
    private long count;                       // نه volatile کافی است نه atomic!
    public synchronized void inc() { count++; } // ++ سه عمل است: read/add/write
}
```

### ExecutorService و thread pool

thread های پلتفرمی (OS) گران‌اند (~۱MB stack + syscall). pool آن‌ها را بازیافت می‌کند:

```java
try (ExecutorService pool = Executors.newFixedThreadPool(8)) {  // نکته: از Java 19 auto-closeable
    List<Future<Integer>> futures = new ArrayList<>();
    for (int i = 0; i < 10; i++) {
        futures.add(pool.submit(() -> heavyWork(i)));
    }
    for (Future<Integer> f : futures) System.out.println(f.get());
}  // close → shutdown + awaitTermination

// انتخاب pool:
// newFixedThreadPool(n)  → load متعادل، کار CPU-bound
// newCachedThreadPool()  → رشد بی‌سقف؛ برای burst های کوتاه I/O
// newVirtualThreadPerTaskExecutor() → Java 21؛ برای کارهای I/O-block
// Executors.newWorkStealingPool() → ForkJoin
```

### CompletableFuture — ترکیب async

```java
CompletableFuture<Order> future = fetchUser(id)
    .thenCompose(u -> fetchOrders(u))          // زنجیره‌ی async (flatMap)
    .thenApply(this::first)
    .exceptionally(ex -> fallback());          // بازیابی خطا

var combined = cf1.thenCombine(cf2, (a, b) -> a + b);
var all = CompletableFuture.allOf(cf1, cf2, cf3);
```

دو قانون: (۱) در `thenApply` کار CPU سبک؛ CPU سنگین را با `supplyAsync(task, cpuPool)` به pool جدا بدهید. (۲) default executor `ForkJoinPool.commonPool()` است — در سرویس production آن را با pool خودتان override کنید.

### Virtual Threads (Java 21) — انقلاب

مشکل تاریخی: «thread per request» ساده است اما مقیاس‌پذیر نیست (۱۰هزار OS thread ممکن نیست). Virtual thread ها را JVM خودش schedule می‌کند؛ هنگام block شدن روی I/O، virtual thread از carrier thread «برداشته» می‌شود و carrier بلافاصله کار دیگری می‌گیرد:

```java
// راه مدرن: یک virtual thread برای هر task؛ pool نکنید!
try (var exec = Executors.newVirtualThreadPerTaskExecutor()) {
    for (int i = 0; i < 100_000; i++) {          // صدها هزار task!
        exec.submit(() -> {
            Thread.sleep(1000);                   // block ارزان
            return fetchFromApi();
        });
    }
}
Thread.startVirtualThread(() -> doWork());        // راه میان‌بر
Thread.ofVirtual().name("worker-", 0).start(r);   // نام‌گذاری برای دیباگ
```

قواعد طلایی: virtual thread ها برای **I/O-bound** عالی و برای **CPU-bound** بی‌فایده‌اند (همان تعداد core اجرا می‌شود). آن‌ها را **pool نکنید** (خودشان ارزان‌اند). با `synchronized` طولانی‌مدت هنوز carrier را قفل می‌کنند (Java 24 این را رفع می‌کند) — در بخش‌های بلاک‌کننده از `ReentrantLock` استفاده کنید. `ThreadLocal` سنگین با میلیون‌ها virtual thread حافظه می‌بلعد.

### ConcurrentHashMap

`HashMap` در concurrency خراب می‌شود (حتی حلقه‌ی بی‌نهایت در resize). `ConcurrentHashMap` با lock-ing ریزدانه (per-bucket در CAS) تقریباً همیشه درست است:

```java
ConcurrentMap<String, Integer> visits = new ConcurrentHashMap<>();
visits.merge("/api", 1, Integer::sum);              // atomic read-modify-write
visits.computeIfAbsent("key", k -> loadFromDb(k));   // atomic init
// البته: iteration ضعیف-سازگار (weakly consistent) — همزمان با update ممکن است عناصر جدید را نبیند
```

تله: «چند متد پشت‌سرهم» atomic نیست! `if (m.get(k) == null) m.put(k, v)` race دارد — به جای آن `putIfAbsent`/`compute` بزنید.

### Deadlock — مثال واقعی

دو thread، دو lock، ترتیب مخالف:

```java
Object lockA = new Object(), lockB = new Object();

new Thread(() -> {
    synchronized (lockA) {
        sleep(50);
        synchronized (lockB) { /* هرگز به اینجا نمی‌رسد */ }
    }
}).start();

new Thread(() -> {
    synchronized (lockB) {
        sleep(50);
        synchronized (lockA) { /* هیچ‌کدام رها نمی‌کنند */ }
    }
}).start();
```

تشخیص: `jstack <pid>` عبارت «Found one Java-level deadlock» را با زنجیره‌ی انتظار نشان می‌دهد. پیشگیری: **قانون ترتیب جهانی lock ها** (همیشه A قبل از B)، timeout با `tryLock`، یا حذف lock با ساختارهای lock-free (`ConcurrentHashMap`، `AtomicLong`).

> **مثال‌های این فصل:** `examples/Ch11Threads.java`، `examples/Ch11VirtualThreads.java` و `examples/Ch11Deadlock.java`

---

## فصل ۱۲ — ماژول‌ها، ابزارهای Build، تست و الگوهای طراحی

### JPMS (Java Platform Module System) — کوتاه

از Java 9، سیستم ماژول با `module-info.java`:

```java
// src/com.shop/com.shop.module-info... نه؛ ساختار: src/com.myapp/module-info.java
module com.myapp {
    requires java.net.http;        // وابستگی به ماژول JDK
    exports com.myapp.api;         // فقط این پکیج برای بیرون visible
    // com.myapp.internal مخفی می‌ماند — encapsulation سطح پکیج
}
```

مزیت: وابستگی‌های صریح + مخفی‌سازی داخلی + شروع سریع‌تر. در عمل پروژه‌های many کوچک آن را لازم ندارند؛ جایی که می‌درخشد اپ‌های بزرگ و خود JDK است (به همین دلیل `sun.misc.*` دیگر پیش‌فرض visible نیست). اجرا: `java --module-path ... -m com.myapp/com.myapp.Main`.

### Maven vs Gradle

| معیار | Maven | Gradle |
|---|---|---|
| فایل پیکربندی | `pom.xml` (XML اعلانی) | `build.gradle` (DSL کدا‌محور: Groovy/Kotlin) |
| فلسفه | convention-over-configuration سفت‌وسخت | انعطاف کامل، build به‌مثابه کد |
| سرعت | قابل‌قبول | daemon + cache → سریع‌تر |
| منحنی یادگیری | ملایم | تندتر |
| اکوسیستم | بزرگ‌ترین مخزن plugin | در حال رشد سریع (پیش‌فرض اندروید) |

هر دو: dependency declaration، lifecycle استاندارد (compile/test/package)، مخزن مرکزی Maven Central. برای شروع پیشنهاد ما: **Maven** به‌خاطر مستندات فراوان و انتقال‌پذیری ساختار.

### JUnit — مفهومی

تست واحد = «قطعه‌ای کوچک از رفتار + ادعای قابل‌راستی‌آزمایی»:

```java
@Test                                    // junit-jupiter (JUnit 5)
void depositIncreasesBalance() {
    var acc = new Account("علی", 100);
    acc.deposit(50);
    assertEquals(150, acc.getBalance());  // assert های fluent: Assertions.*
}
```

مفاهیم: `@BeforeAll/@BeforeEach` برای آماده‌سازی، `@Test` برای هر سناریو، assertion ها (`assertEquals`، `assertThrows`، `assertTrue`)، و تست‌های نام‌گذاری‌شده بر رفتار (`shouldX_whenY`). قانون AAA: **Arrange, Act, Assert**. Coverage ابزار سنجه است نه هدف — تستِ رفتار مهم است نه درصد خط.

### الگوهای طراحی پرکاربرد (با کد)

**Builder** — وقتی constructor با پارامترهای اختیاری زیاد زشت می‌شود:

```java
class HttpRequest {
    private final String url, method, body;
    private final int timeoutMs;

    private HttpRequest(Builder b) {
        this.url = b.url; this.method = b.method;
        this.body = b.body; this.timeoutMs = b.timeoutMs;
    }
    public static Builder builder(String url) { return new Builder(url); }

    public static final class Builder {
        private final String url;
        private String method = "GET", body = "";
        private int timeoutMs = 5_000;
        private Builder(String url) { this.url = url; }
        public Builder method(String m) { this.method = m; return this; }
        public Builder body(String b) { this.body = b; return this; }
        public Builder timeoutMs(int t) { this.timeoutMs = t; return this; }
        public HttpRequest build() { return new HttpRequest(this); }
    }
}
// استفاده: HttpRequest.builder("/orders").method("POST").body(json).build();
```

**Factory Method** — انتقال «چگونه بسازیم» به زیرکلاس/متد:

```java
interface Notification { void send(String msg); }
class NotificationFactory {
    public static Notification of(String channel) {
        return switch (channel) {
            case "sms" -> new SmsNotification();
            case "email" -> new EmailNotification();
            default -> throw new IllegalArgumentException("کانال ناشناخته: " + channel);
        };
    }
}
```

**Strategy** — الگوریتم قابل‌تعویض پشت interface:

```java
interface DiscountStrategy { double apply(double price); }
class NoDiscount implements DiscountStrategy {
    public double apply(double p) { return p; } }
class BlackFriday implements DiscountStrategy {
    public double apply(double p) { return p * 0.5; } }

double checkout(double price, DiscountStrategy strategy) { return strategy.apply(price); }
// انعطاف با lambda: DiscountStrategy half = p -> p * 0.5;
```

نکته‌ی مدرن: با lambda و record، بسیاری از الگوهای «کلاسیک» سبک‌تر می‌شوند — Strategy به یک functional interface فرو می‌ریزد، Builder با record + wither ها ترکیب می‌شود.

### جاوا در مقایسه

| معیار | Java 21 | Go | C# | Rust |
|---|---|---|---|---|
| runtime | JVM + JIT | بومی، GC سبک | .NET CLR + JIT | بومی، بدون GC |
| سرعت اجرا | بسیار بالا (پس از warm-up) | بالا | بسیار بالا | بالاترین (بدون GC pause) |
| حافظه | heap سنگین‌تر | کم | متوسط | کم‌ترین |
| همزمانی | virtual threads، mature | goroutine/channel، ساده | async/await، Task | async/await + ownership |
| verbosity | متوسط (رو به بهبود) | کم | کم | بالا |
| اکوسیستم | غنی‌ترین enterprise | cloud/infra | enterprise+game | سیستم/embedded |
| منحنی | ملایم | ملایم | ملایم | تند |

### نقشه‌ی راه ادامه مسیر

- **کتاب‌ها:** Effective Java (Bloch)، Java Concurrency in Practice
- **تاریخ‌های مهم:** virtual threads (21)، structured concurrency (پیش‌نمایش)، pattern matching (تکامل تا 25)، value types (Valhalla)
- **پروژه‌ی عملی:** سه پروژه‌ی همراه این بسته را بسازید — CLI، HTTP server و interpreter!

---

## جمع‌بندی

این ۱۲ فصل، بازتاب «Java مدرن» است: idiomatic، کم‌verbosity و ایمن. مسیر پیشنهادی مطالعه: فصل ۱–۵ به ترتیب؛ سپس ۶ (حافظه)؛ بعد ۷–۹ (کتابخانه‌ی هسته)؛ سپس ۱۰–۱۱ (امروزِ جاوا)؛ در پایان ۱۲ (اکوسیستم). مثال‌ها را **اجرا** کنید، بشکنید، و دوباره بسازید — یادگیری واقعی در فایل‌های `examples/` و `02-projects/` اتفاق می‌افتد.

«مفهوم را نفهمیدی تا ننوشتی؛ نوشتی تا اجرا نشد، نفهمیدی.»
