# ☕ آموزش کامل Java — از صفر تا معماری سیستم‌ها

> این بسته، زبان Java را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در هر فصل، الگوهای فایل زمینه (Router، Middleware، Container، Event و...) را با مثال واقعی پیاده می‌کند و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Database-like, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
java examples/01_hello.java
java examples/02_variables.java
# ... تا آخر
```

> نکته: از **JDK 11 به بعد** فایل‌های `.java` را می‌توان مستقیم با `java file.java` اجرا کرد (single-file execution) — بدون مرحله‌ی جداگانه‌ی `javac`. این بسته با **JDK 21** ساخته و تست شده است.

**پروژه پایانی:** `project/README.md` را بخوانید؛ کامپایل با `javac` و اجرا با `java minifw.Main`.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: جاوا، JDK و اولین برنامه | `01` |
| ۲ | متغیرها و انواع اولیه (Primitive Types) | `02` |
| ۳ | رشته‌ها (String) و متدهای آن | `03` |
| ۴ | عملگرها | `04` |
| ۵ | کنترل جریان: شرط، switch و حلقه‌ها | `05` |
| ۶ | آرایه‌ها | `06` |
| ۷ | متدها، Overload و Varargs | `07` |
| ۸ | کلاس و شیء (OOP) | `08` |
| ۹ | وراثت و abstract | `09` |
| ۱۰ | Interface و Polymorphism | `10` |
| ۱۱ | Record و Sealed (مدرن‌های JDK 21) | `11` |
| ۱۲ | Enum | `12` |
| ۱۳ | Generics | `13` |
| ۱۴ | Exception و try-with-resources | `14` |
| ۱۵ | Collections: List، Set، Map، Queue | `15` |
| ۱۶ | Stream API | `16` |
| ۱۷ | Optional | `17` |
| ۱۸ | Lambda و Functional Interface | `18` |
| ۱۹ | الگوهای فایل زمینه در Java | `19` تا `25` |
| ۲۰ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

جاوا زبانی **تایپ‌ایستا** (statically-typed)، شی‌گرا و مبتنی بر JVM است که یک‌بار نوشته می‌شود و همه‌جا اجرا می‌شود. برای برنامه‌نویسی باید **JDK** (نه فقط JRE) نصب باشد؛ این بسته با JDK 21 (LTS) کار می‌کند.

```java
public class Hello {
    public static void main(String[] args) {
        System.out.println("سلام دنیا!");
    }
}
```

- هر فایل `.java` حداکثر یک `public class` هم‌نامِ خودِ فایل دارد.
- اجرای برنامه از متد `main` شروع می‌شود: `public static void main(String[] args)`.
- از JDK 11+ می‌توانید فایل تک‌فایلی را مستقیم اجرا کنید: `java 01_hello.java` (کامپایل در حافظه انجام می‌شود).
- `System.out.println` برای خروجی استاندارد و `System.err.println` برای خطا (stderr) است.

📁 مثال: `examples/01_hello.java`

## فصل ۲ — متغیرها و انواع اولیه

جاوا **هشت نوع اولیه** (primitive) دارد که مستقیم روی استک ذخیره می‌شوند:

```java
int age = 25;          // عدد صحیح ۳۲ بیتی
long big = 9_000_000_000L;  // ۶۴ بیتی — پسوند L
double price = 19.99;  // اعشاری ۶۴ بیتی
float f = 1.5f;        // اعشاری ۳۲ بیتی — پسوند f
boolean active = true; // درست/غلط
char letter = 'ج';     // یک کاراکتر یونیکد
byte b = 120; short s = 30000;  // اعداد کوچک‌تر
```

- `var` (Java 10+): نوع از عبارت سمت راست استنباط می‌شود — `var list = new ArrayList<String>();`
- `final`: مقدار ثابت و تغییرناپذیر.
- برخلاف JavaScript، نوع متغیر **هرگز عوض نمی‌شود**؛ تبدیل نوع (casting) صریح لازم است: `int x = (int) 19.99;`

📁 مثال: `examples/02_variables.java`

## فصل ۳ — رشته‌ها (String)

`String` در جاوا **تغییرناپذیر (immutable)** است؛ هر عملیات یک شیء جدید می‌سازد:

```java
String name = "سارا";
String msg = "سلام " + name;                    // الحاق
String fmt = String.format("%s عزیز، %d سال", name, 25);

"  Java  ".trim();                // حذف فاصله‌ها
"java".equalsIgnoreCase("Java");  // true
"/articles/42".split("/");        // برش به آرایه
"a".repeat(3);                    // "aaa"
```

- مقایسه‌ی محتوایی رشته‌ها **همیشه با `equals`** انجام می‌شود، نه `==` (که آدرس حافظه را مقایسه می‌کند).
- **Text Block** (Java 15+): رشته‌ی چندخطی با `"""`.
- برای ساخت رشته در حلقه از `StringBuilder` استفاده کنید تا از ایجاد هزاران شیء میانه‌راه جلوگیری شود.

📁 مثال: `examples/03_strings.java`

## فصل ۴ — عملگرها

```java
17 / 5;    // 3 — تقسیم صحیح برش می‌خورد!
17 % 5;    // 2 — باقیمانده
17 / 5.0;  // 3.4 — اگر یک طرف اعشاری باشد

score += 5;  x++;  ++x;            // انتساب و افزایش
age >= 18 ? "بزرگسال" : "نوجوان";  // عملگر سه‌تایی
isAdmin && isOwner;  isAdmin || isOwner;  !isAdmin;  // منطقی با short-circuit
if (obj instanceof String s) { ... }  // pattern matching (Java 16+)
```

نکته‌ی مهم: `&&` و `||` اتصال‌کوتاه (short-circuit) دارند؛ اگر عبارت اول جواب را تعیین کند، دومی اجرا نمی‌شود — همین رفتار پایه‌ی گاردهای امنیتی مثل `map != null && !map.isEmpty()` است.

📁 مثال: `examples/04_operators.java`

## فصل ۵ — کنترل جریان

```java
if (score >= 90) { ... } else if (score >= 70) { ... } else { ... }

// switch جدید (Java 14+) — بدون break و با مقدار برگشتی:
String day = switch (n) {
    case 1, 7 -> "تعطیل";
    default   -> "کاری";
};

for (int i = 0; i < 5; i++) { ... }     // کلاسیک
for (String s : array) { ... }          // for-each
while (cond) { ... }  do { ... } while (cond);
break;  continue;                        // کنترل داخل حلقه
```

در switch جدید جاوا، `case`ها با `->` نوشته می‌شوند و `yield` مقدار را از بلوک چندخطی برمی‌گرداند — اگر `switch` روی یک `enum` یا `sealed` بی‌نقص (exhaustive) نباشد، خودِ کامپایلر خطا می‌دهد.

📁 مثال: `examples/05_conditionals_loops.java`

## فصل ۶ — آرایه‌ها

آرایه در جاوا **طول ثابت** دارد و همه‌ی المان‌ها هم‌نوع‌اند:

```java
int[] nums = new int[5];            // [0,0,0,0,0]
String[] langs = {"Java", "Go"};    // مقداردهی اولیه
nums[0] = 10;                       // اندیس از صفر
nums.length;                        // فیلد است نه متد

Arrays.toString(nums);              // چاپ خوانا
Arrays.sort(scores);               // مرتب‌سازی درجا
Arrays.stream(nums).sum();          // مجموع — پل به Stream
int[][] grid = {{1,2},{3,4}};       // دوبعدی
```

دسترسی به اندیس خارج از محدوده `ArrayIndexOutOfBoundsException` می‌دهد — یکی از رایج‌ترین خطاهای روزهای اول کار با جاوا.

📁 مثال: `examples/06_arrays.java`

## فصل ۷ — متدها، Overload و Varargs

```java
static int add(int a, int b) { return a + b; }

static double add(double a, double b) { return a + b; }   // Overload: همان نام، پارامتر متفاوت

static int sum(String label, int... nums) {                // Varargs: تعداد دلخواه
    int total = 0;
    for (int n : nums) total += n;
    return total;
}
```

- جاوا **Overload** (تصمیم در زمان کامپایل) را با **Override** (تصمیم در زمان اجرا) اشتباه نگیرید؛ دومی در فصل وراثت می‌آید.
- Varargs در بدنه‌ی متد یک آرایه‌ی واقعی است: `sum("x", 1, 2, 3)` یا `sum("x", new int[]{1,2})`.
- پارامترها **به مقدار** پاس می‌شوند؛ اما برای اشیا، «مقدارِ» پاس‌شده خودِ مرجعِ شیء است، پس تغییر محتوای شیء می‌ماند.

📁 مثال: `examples/07_methods.java`

## فصل ۸ — کلاس و شیء

```java
class User {
    private String name;                    // encapsulation: فیلد خصوصی
    private static int counter = 0;        // متعلق به کلاس

    User(String name) {                     // constructor
        this.name = name;
        counter++;
    }

    String introduce() { return "من " + name + " هستم"; }
    public String getName() { return name; }  // getter
    static int created() { return counter; }   // متد static
}

User u = new User("علی", 30);
```

- فیلدها را `private` کنید و با getter/setter دسترسی بدهید (encapsulation).
- `this` به نمونه‌ی جاری اشاره دارد؛ `static` یعنی عضوِ کلاس نه نمونه.
- **record** (Java 16+) برای کلاس‌های داده‌محور: `record Point(int x, int y) {}` — constructor و getter و `equals` و `hashCode` و `toString` همگی خودکار ساخته می‌شوند و براساسِ «مقدار» مقایسه می‌کنند.

📁 مثال: `examples/08_classes.java`

## فصل ۹ — وراثت و abstract

```java
class Animal {
    protected String name;                    // در فرزندان دیده می‌شود
    Animal(String name) { this.name = name; }
    String speak() { return name + " صدایی می‌کند"; }
    final String describe() { return "حیوان: " + name; }  // final: غیرقابل بازنویسی
}

class Dog extends Animal {
    Dog(String name) { super(name); }         // super() = سازنده‌ی والد
    @Override String speak() { return name + " هاپ هاپ"; }  // بازنویسی
}

abstract class Shape {                        // نمی‌شود new Shape() زد
    abstract double area();                   // فرزند باید کاملش کند
}
```

- `extends` وراثتِ تک‌والدی است؛ `@Override` نشان می‌دهد متدی از والد بازنویسی شده.
- کلاس `abstract` «نیمه‌تمام» است: قرارداد + پیاده‌سازی مشترک برای فرزندان.
- Polymorphism: `Animal a = new Dog("رکس"); a.speak();` — متدِ **نوع واقعی شیء** اجرا می‌شود.

📁 مثال: `examples/09_inheritance.java`

## فصل ۱۰ — Interface و Polymorphism

```java
interface PaymentGateway {
    String pay(double amount);                       // متد abstract

    default String refund(double amount) {           // پیاده‌سازی پیش‌فرض (Java 8+)
        return "بازگشت " + amount;
    }
}

class Checkout {
    private final PaymentGateway gateway;
    Checkout(PaymentGateway gateway) { this.gateway = gateway; }  // تزریق وابستگی!
    String checkout(double amount) { return gateway.pay(amount); }
}
```

- یک کلاس می‌تواند **چند interface** را `implements` کند (وراثتِ چندگانه‌ی رفتاری).
- `default method` بدون شکستنِ پیاده‌سازی‌های موجود، به interface قابلیت اضافه می‌کند.
- استفاده از interface به‌عنوان **نوعِ پارامتر** همان جایی است که DI و تست‌پذیری از آن بیرون می‌آید: `Checkout` با هر درگاهی کار می‌کند چون فقط «قرارداد» را می‌شناسد.
- **Anonymous class** (`new PaymentGateway() { ... }`) پیاده‌سازی درجاست — جدِ lambdaها.

📁 مثال: `examples/10_interfaces.java`

## فصل ۱۱ — Record و Sealed (ویژگی‌های مدرن)

```java
record Article(long id, String title, String slug, String status) {
    Article {                                        // compact constructor — اعتبارسنجی
        if (title == null) throw new IllegalArgumentException("عنوان خالی");
        slug = slug == null ? slugify(title) : slug;
    }
    boolean isPublished() { return "published".equals(status); }
}

sealed interface Result permits Success, Failure, Pending { }   // وراثت محدود!
record Success(String message) implements Result { }

// pattern matching کامل روی sealed — بدون default:
String render(Result r) {
    return switch (r) {
        case Success(String m) -> "✓ " + m;
        case Failure(String e) -> "✗ " + e;
        case Pending(String n) -> "… " + n;
    };
}
```

- record = مدل داده‌ی **تغییرناپذیر**؛ accessorها `title()` هستند نه `getTitle()`.
- `sealed` (Java 17+) می‌گوید فقط کدام کلاس‌ها/رکوردها اجازه‌ی پیاده‌سازی دارند — نتیجه: کامپایلر تمام حالت‌های switch را **اجباری** چک می‌کند و اگر مدل جدیدی اضافه شود همه‌ی جای لازم خطای کامپایل می‌دهد.

📁 مثال: `examples/11_records_sealed.java`

## فصل ۱۲ — Enum

```java
enum Status {
    DRAFT("پیش‌نویس", false),
    PUBLISHED("منتشرشده", true);       // ثابت‌ها با فیلد و سازنده

    private final String label;
    private final boolean visible;
    Status(String label, boolean visible) { this.label = label; this.visible = visible; }
    boolean isVisible() { return visible; }
}

Role r = Role.ADMIN;
if (r == Role.ADMIN) { ... }            // مقایسه با == امن است
```

enum در پروژه‌های واقعی نقش **Role#35**، **Permission#36** و وضعیت‌های محتوا (Moderation#66) را می‌سازد؛ چون مجموعه‌ی مقادیر در کامپایل معلوم است، switch روی آن «بی‌نقص» قابل اثبات است و enum می‌تواند interface هم پیاده کند و برای هر ثابت رفتار جدا داشته باشد.

📁 مثال: `examples/12_enums.java`

## فصل ۱۳ — Generics

```java
class Box<T> {                       // پارامتر نوع
    private T item;
    void put(T item) { this.item = item; }
    T get() { return item; }
}

static <E extends Entity> E findById(List<E> list, long id) { ... }   // bounded

List<? extends Entity> all;          // wildcard: هر زیرکلاسی
```

- Generics یعنی یک بار نوشتن و استفاده‌ی امن با هر نوع — خطاهای نوع در **کامپایل** گرفته می‌شوند نه در اجرا.
- `<E extends Entity>` نوع را به زیرکلاس‌های مشخص محدود می‌کند — پایه‌ی Repository Generic پروژه.
- `? extends T` فقط خواندن و `? super T` فقط نوشتن (PECS: Producer Extends, Consumer Super).

📁 مثال: `examples/13_generics.java`

## فصل ۱۴ — Exception و try-with-resources

```java
class ValidationError extends RuntimeException {
    ValidationError(String message) { super(message); }
}

try {
    validateEmail("bad");
} catch (ValidationError e) {
    System.out.println(e.getMessage());
} catch (ArrayIndexOutOfBoundsException | NullPointerException e) {  // multi-catch
    ...
} finally {
    // همیشه اجرا می‌شود
}

try (var writer = new StringWriter()) {   // try-with-resources: بستن خودکار
    writer.write("data");
}                                        // writer.close() خودکار صدا زده می‌شود
```

- **Unchecked** (فرزندان `RuntimeException`) اجباری به مدیریت ندارند؛ **Checked** (مثل `IOException`) یا باید `catch` شوند یا با `throws` بالا رود.
- ترتیب catch از خاص به عام است؛ `finally` برای پاک‌سازی.
- try-with-resources هر شیء `AutoCloseable` را در پایان بلاک خودکار می‌بندد.

📁 مثال: `examples/14_exceptions.java`

## فصل ۱۵ — Collections

```java
List<String> list = new ArrayList<>();        // مرتب، تکراری‌پذیر، آرایه‌ی پویا
Set<String> set = new HashSet<>();            // بدون تکرار
Map<String, Integer> map = new HashMap<>();   // کلید → مقدار — قلب Container
Queue<String> queue = new ArrayDeque<>();     // صف — قلب Queue System

map.put("علی", 30);
map.getOrDefault("رضا", -1);
map.computeIfAbsent("رضا", k -> 28);          // اگر نبود بساز

List.of(1, 2, 3);                             // لیست تغییرناپذیر
new TreeMap<>(map);                            // Map با کلید مرتب
```

- `ArrayList` برای دسترسی تصادفی، `LinkedList` برای درج/حذف زیاد در میانه.
- `LinkedHashMap` ترتیب درج را نگه می‌دارد (برای cache) و `TreeMap` کلیدها را مرتب می‌کند.
- `PriorityQueue` با `Comparator` همان **Job Priority** (#176) فایل زمینه است.

📁 مثال: `examples/15_collections.java`

## فصل ۱۶ — Stream API

```java
articles.stream()
    .filter(a -> a.status().equals("published"))   // فیلتر
    .sorted(Comparator.comparingInt(Article::views).reversed())
    .limit(2)                                       // صفحه‌بندی — Pagination#138
    .map(Article::title)                            // تبدیل
    .collect(Collectors.toList());                  // جمع‌آوری

int total = articles.stream().mapToInt(Article::views).sum();

Map<String, List<Article>> byAuthor =
    articles.stream().collect(Collectors.groupingBy(Article::author));
```

- Stream یک **خط لوله‌ی lazy** است: تا عملیات پایانی (`collect`، `forEach`، `sum`) صدا نشود، چیزی اجرا نمی‌شود.
- `map/filter/sorted/limit/skip` عملیات میانی و `collect/forEach/sum/count` پایانی‌اند.
- هر Stream **یک‌بار مصرف** است؛ برای بار دوم باید از منبع بسازید.
- `parallelStream()` همان خط لوله را موازی اجرا می‌کند — با احتیاط در داده‌های کوچک.

📁 مثال: `examples/16_streams.java`

## فصل ۱۷ — Optional

```java
Optional<String> findTitle(long id);           // به‌جای برگرداندن null

findTitle(2).orElse("پیدا نشد");
findTitle(2).orElseThrow(() -> new NotFound("404"));
findTitle(1).map(String::toUpperCase).ifPresent(System.out::println);
findTitle(2).ifPresentOrElse(v -> ..., () -> ...);
```

- `Optional` نوعِ خروجی را «صادقانه» می‌کند: ممکن است مقدار نباشد — فراخواننده مجبور است موضع بگیرد.
- هرگز `get()` بدون چک نزنید؛ از `orElse/orElseGet/orElseThrow` استفاده کنید.
- `map` روی Optional خالی اجرا نمی‌شود — زنجیره‌ی امن بدون if های تو در تو.

📁 مثال: `examples/17_optional.java`

## فصل ۱۸ — Lambda و Functional Interface

```java
Function<String, Integer> len = String::length;        // T → R
Predicate<Integer> isEven = n -> n % 2 == 0;           // T → boolean
Consumer<String> print = System.out::println;         // مصرف‌کننده
Supplier<Double> rand = () -> Math.random();          // تولیدکننده

Function<String, String> both = trim.andThen(upper);  // composition!

Runnable listener = () -> System.out.println("رویداد رسید");
```

- Lambda = تابع بی‌نام؛ فقط می‌تواند به متغیرهای «مؤثراً final» بیرونی دسترسی داشته باشد (closure).
- هر lambda دقیقاً یک **Functional Interface** (اینترفیس با یک متد abstract) می‌خواهد؛ `@FunctionalInterface` آن را تضمین می‌کند.
- `andThen` و `compose` توابع را ترکیب می‌کنند — **دقیقاً همان ترکیب Middleware در فصل بعد**.
- مرجع متد: `String::length`، `obj::method`، `ArrayList::new`.

📁 مثال: `examples/18_lambda.java`

## فصل ۱۹ — الگوهای فایل زمینه در Java

در این فصل، سیستم‌های کلیدی فایل زمینه را با جاوای خالص پیاده می‌کنیم (نسخه‌ی ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `19_router.java` | Routing + Request/Response + پارامتر مسیر | 1, 3, 4 |
| `20_container.java` | Service Container + DI (bind/singleton/resolve) | 7, 8 |
| `21_middleware.java` | Middleware با Function composition | 5 |
| `22_validation.java` | Validation + errors bag (→ 422) | 134 |
| `23_auth_roles.java` | Auth + Role/Permission/Policy/Gate + Token | 21, 23, 28, 35, 36, 37 |
| `24_repository.java` | Generic Repository + Soft Delete + Restore | 128, 145, 147 |
| `25_events_queue.java` | Event/Observer + Queue/Job/Retry | 11-13, 169, 170, 174 |

نکات جاوا در این پیاده‌سازی‌ها:

- **Router**: پارامتر مسیر با regex گروهی (`{id}` → `([^/]+)`) و dispatch با pattern matching.
- **Container**: `Map<Class<?>, Supplier<?>>` — کلید، خودِ شیء `Class` است؛ `singleton` با کش نمونه.
- **Middleware**: هر لایه یک `Function<Req,Res>` دورِ endpoint بعدی می‌پیچد (`andThen`) — الگوی پیاز.
- **Auth**: هش رمز با `MessageDigest` (SHA-256)، توکن با `UUID`، نقش‌ها با enum.
- **Repository**: `InMemoryRepository<E extends Entity<E>>` — generics محدودشده + حذف نرم.
- **Event/Queue**: شنونده‌ها `Consumer<Event>` در Map؛ صف با `ArrayDeque<Job>` و تلاش مجدد.

هر فایل را اجرا کنید و خروجی را ببینید؛ بعد از خواندن این فصل، وارد پروژه شوید.

## فصل ۲۰ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/` قرار دارد (پکیج `minifw`، کامپایل با `javac`) و شامل:

- **Routing System** (#1) — GET/POST/PUT/PATCH/DELETE + پارامتر مسیر (`/articles/{id}`)
- **Request/Response** (#3/#4) — مدل HTTP با body و status
- **Middleware Pipeline** (#5) — Logger، RateLimiter، Auth
- **Service Container + DI** (#7/#8) — bind/singleton/resolve
- **Config + Env** (#9/#10) — خواندن `env.txt`
- **Event Dispatcher + Observer** (#11-#13) — رویدادهای ثبت‌نام/انتشار/مدیریت
- **Exception Handler** (#15) — خطاها به پاسخ 401/403/404/422/429 تبدیل می‌شوند
- **Auth + Role/Permission/Policy** (#21-#25, #35-#37) — register/login/token + Gate
- **Rate Limiter** (#39) — محدودسازی درخواست
- **Validation** (#134) — قواعد + errors bag → پاسخ 422
- **Generic Repository + Pagination + Soft Delete** (#128, #138, #147)
- **CMS** (#56) — Article (#57) + Slug (#72) + Comment (#60) + Like (#61) + Moderation (#66) + Draft/Publish (#69/#70)
- **Queue + Job + Retry** (#169, #170, #174) — کارهای پس‌زمینه با تلاش مجدد
- **Audit Trail / Logger** (#49) — ثبت همه‌ی رویدادهای حساس

📄 مستندات کامل معماری، اجرا و تست در `project/README.md`.

---

## تمرین‌های پایانی

1. یک Middleware بنویسید که اگر هدر `x-api-key` وجود نداشت، پاسخ 401 برگرداند (مثال ۲۱ را توسعه دهید).
2. متد `PATCH /comments/{id}/moderate` را به Router مثال ۱۹ اضافه کنید (فقط برای ادمین).
3. یک Event به نام `article.liked` بسازید که هنگام لایک، یک job به صف اضافه کند (مثال ۲۵).
4. سیستم Rate Limiter ساده بنویسید: بیش از ۵ درخواست در ۱۰ ثانیه از یک IP = 429 (به‌جای IP ثابت در مثال ۲۱).
5. یک Validator سفارسی `strongPassword` اضافه کنید: حداقل ۸ کاراکتر شامل حرف و عدد (مثال ۲۲).
6. یک record جدید `Tag` بسازید و Repository آن را — بدون کپی‌کردن کد — با `InMemoryRepository<Tag>` راه بیندازید (مثال ۲۴).

> 💡 پاسخ تمرین ۱ و ۳ عملاً در کد پروژه وجود دارد (فایل‌های middleware و events را ببینید)؛ بقیه را خودتان انجام دهید و خروجی را با مثال‌ها مقایسه کنید.

موفق باشید! 🚀
