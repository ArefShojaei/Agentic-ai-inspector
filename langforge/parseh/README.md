# ⚙️ زبان پارسه — زبان کامپایلری (پیاده‌سازی با Java)

> **پارسه** یک زبان کامپایلری کامل است که با Java پیاده‌سازی شده: کد شما به **بایت‌کد** کامپایل می‌شود و روی **ماشین مجازی پشته‌ای (VM)** اجرا می‌شود — دقیقاً همان مدل JVM و CPython و Lua. مثل Java و C# و (روی برخی لایه‌ها) PHP با HHVM.

## فهرست

1. [مفسری vs کامپایلری — تفاوت واقعی](#۱-مفسری-vs-کامپایلری--تفاوت-واقعی)
2. [معماری: کامپایلر + VM](#۲-معماری-کامپایلر--vm)
3. [بخش ۱: واژه‌کاو Java](#۳-بخش-۱-واژهکاو-java)
4. [بخش ۲: AST با record های sealed](#۴-بخش-۲-ast-با-record-های-sealed)
5. [بخش ۳: تحلیل‌گر نحوی](#۵-بخش-۳-تحلیلگر-نحوی)
6. [بخش ۴: بایت‌کد — قلب زبان](#۶-بخش-۴-بایتکد--قلب-زبان)
7. [بخش ۵: کامپایلر (کدساز)](#۷-بخش-۵-کامپایلر-کدساز)
8. [بخش ۶: ماشین مجازی (VM)](#۸-بخش-۶-ماشین-مجازی-vm)
9. [بخش ۷: Disassembler — ببینید چه ساخته شد!](#۹-بخش-۷-disassembler--ببینید-چه-ساخته-شد)
10. [الگوهای طراحی استفاده‌شده](#۱۰-الگوهای-طراحی-استفادهشده)
11. [دستور زبان کامل](#۱۱-دستور-زبان-کامل)
12. [پروژه: ماشین‌حساب علمی](#۱۲-پروژه-ماشینحساب-علمی)

---

## ۱. مفسری vs کامپایلری — تفاوت واقعی

هر دو زبان (مهر و پارسه) lexer/parser یکسانی دارند — تفاوت از **بعد از ساخت AST** شروع می‌شود:

```
مهر:    AST ─────────────► مفسر اجرا می‌کند (هر گره، هر بار تفسیر)
پارسه:  AST ─► کامپایلر ─► بایت‌کد ─► VM اجرا می‌کند (هر دستور فقط یک‌بار کدسازی شده)
```

**نتیجهٔ عملی:** در مهر، حلقهٔ `while` در هر تکرار AST را دوباره پیمایش می‌کند. در پارسه، حلقه به پرش‌های `JMP` روی بایت‌کد تبدیل شده و VM فقط به جلو و عقب می‌پرد — بهینه‌سازی‌های آینده (constant folding و ...) هم فقط روی بایت‌کد ممکن است.

این همان تفاوت **تفسیرِ درخت** و **اجرای نوار دستورها** است.

## ۲. معماری: کامپایلر + VM

فایل‌ها در `src/parseh/`:

| فایل | نقش |
|------|-----|
| `Lexer.java` | متن → توکن |
| `Ast.java` | گره‌های sealed + record |
| `Parser.java` | توکن → AST |
| `Bytecode.java` | آپ‌کدها + قالب برنامهٔ کامپایل‌شده + disassembler |
| `Compiler.java` | AST → بایت‌کد (با backpatching) |
| `VM.java` | اجرای بایت‌کد با پشته و فریم |
| `Main.java` | CLI: run / dis |

**جریان کامل:**
```
file.parseh → Lexer → Parser → AST → Compiler → Bytecode.Program → VM → خروجی
```

## ۳. بخش ۱: واژه‌کاو Java

همان منطق مهر اما با Java 21 (record, switch-expression):

```java
public record Tok(T type, Object value, int line) { ... }

// عدد: Long (صحیح) یا Double (اعشاری) — نوع حفظ می‌شود!
if (isFloat) add(T.FLOAT, Double.parseDouble(text));
else add(T.INT, Long.parseLong(text));
```

⚠️ **درس‌آموختهٔ واقعی از این پروژه:** اگر این دو شاخه را با ternary بنویسید (`isFloat ? Double : Long`), Java هر دو شاخه را به `double` ترویج می‌دهد و اعداد صحیح هم اعشاری می‌شوند! برای همین صریح با if/else نوشته شده. (این باگ را واقعاً در همین پروژه پیدا و رفع کردیم.)

## ۴. بخش ۲: AST با record های sealed

Java 21 ترکیب مدرنِ AST:

```java
public sealed interface Ast {
    record Binary(String op, Expr left, Expr right, int line) implements Expr {}
    record Num(Object value, int line) implements Expr {}
    ...
}
```

**sealed یعنی:** فقط این گره‌ها می‌توانند وجود داشته باشند — کامپایلر Java تضمین می‌کند switch ما exhaustive است (گره‌ای از قلم نیفتد). **record یعنی:** constructor/equals/getter خودکار. معادلِ dataclass پایتون در مهر.

## ۵. بخش ۳: تحلیل‌گر نحوی

همان recursive descent با همان زنجیرهٔ اولویت عملگرها (or → and → equality → comparison → term → factor → unary → primary). تفاوت‌های Java:

- `eat(type, what)` به‌جای expect — همان خطای فارسی: «انتظار ')' بود»
- گرامر پارسه `;` اجباری دارد (مهر با NEWLINE جدا می‌کند)

## ۶. بخش ۴: بایت‌کد — قلب زبان

**ایدهٔ کلیدی:** به‌جای درخت، یک «نوار دستور» خطی تولید می‌کنیم. هر دستور = آپ‌کد + عملوند:

```java
public static final int ICONST = 1;   // push عدد صحیح
public static final int STORE  = 8;   // pop → متغیر محلی
public static final int ADD    = 10;  // pop دو تا، push جمع
public static final int JMP    = 24;  // پرش به آدرس
public static final int CALL   = 27;  // فراخوانی تابع
public static final int RET    = 28;  // بازگشت
```

مثال: `var x = 2 + 3;` تبدیل می‌شود به:

```
ICONST 2      ← 2 را روی پشته بگذار
ICONST 3      ← 3 را روی پشته بگذار
ADD           ← دو تا را pop کن، جمع را push کن (5)
STORE 0       ← پشته را pop کن → slot محلی 0 (یعنی x)
```

**چرا پشته‌ای (Stack-based)؟** ساده‌ترین مدل: همهٔ عملیات از پشته می‌خوانند/می‌نویسند. (JVM هم همین است.) مدل رقیب «رجیستری» است (ARM/x86) که برای دست‌ساز آموزشی پیچیده‌تر است.

**معماری حافظه:**
- **پشتهٔ مقدار (operand stack):** محاسبات موقت
- **locals (slot های فریم):** متغیرهای تابع — نام → ایندکس عددی (اسم فقط در زمان کامپایل!)
- **constant pool:** رشته‌ها و نام توابع
- **جدول توابع:** نام → آدرس شروع در کد

## ۷. بخش ۵: کامپایلر (کدساز)

**مسئله:** AST → دنبالهٔ بایت‌کد. سه تکنیک مهم:

**۱) ترتیب تولید = ترتیب اجرا (post-order):**
برای `a + b * c`:
```java
exprCode(left);   // کدِ چپ
exprCode(right);  // کدِ راست
emit(ADD);        // عملگر آخر
```

**۲) Backpatching — حل مسئلهٔ پرش به جلو:**
وقتی `if` را کدسازی می‌کنیم، هنوز نمی‌دانیم بعد از else کجاست:

```java
int jElse = emitJump(JMP_IF_F);   // -1 بنویس (آدرس فعلاً نامعلوم)
compileStmt(then);                // بدنهٔ then
int jEnd  = emitJump(JMP);        // پرش به پایان
patchJump(jElse);                 // الان آدرس معلوم شد → بازنویسی
if (else != null) compileStmt(else);
patchJump(jEnd);                  // همین‌جا تمام if است
```

این دقیقاً همان چیزی است که کامپایلرهای واقعی (gcc, javac) «backpatching» می‌نامند.

**۳) کامپایل دو-گذری برای توابع:**
- گذر ۱: کد اصلی + HALT
- گذر ۲: بدنهٔ توابع (بعد از HALT تا اجرا به آن‌ها نفتیزد)
- سپس: فراخوانی‌های معلق patch می‌شوند — به همین دلیل فراخوانی «قبل از تعریف» کار می‌کند

**کاهش دوبارهٔ حلقهٔ for:**
```java
// for (i = 0, 5) { body }
i = 0;
loop: if (i < 5) goto exit;   ← JMP_IF_F
      body;
      i = i + 1;
      goto loop;              ← JMP
exit:
```
تمامِ کدسازی، ساخت این دنبالهٔ خطی است.

## ۸. بخش ۶: ماشین مجازی (VM)

**حلقهٔ اجرا — سه‌گانهٔ fetch/decode/execute:**

```java
while (true) {
    int op = (int) prog.code.get(ip);     // fetch
    switch (op) {                        // decode + execute
        case ICONST -> { push(code(ip+1)); ip += 2; }
        case ADD    -> { opNum("+"); ip++; }
        case JMP     -> { ip = (int)(long) code(ip+1); }
        case HALT   -> { return; }
        ...
    }
}
```

**فریم فراخوانی (Call Frame):**

```java
class Frame {
    List<Object> locals;   // slot های تابع
    int retIp;             // کجا برگردیم؟
}
```

فراخوانی `CALL`:
1. آرگومان‌ها را از پشته pop کن → locals فریم جدید
2. آدرس بازگشت ذخیره کن، `ip` را به آدرس تابع ببر
3. `RET`: مقدار برگشتی push، `ip` به آدرس بازگشت، فریم pop

این مدل **call stack** است — همان چیزی که در Stack Overflow واقعی می‌ترکد! (VM ما محدودیت عمق ندارد؛ JVM دارد: `StackOverflowError`.)

**مدل مقدارها:** `Long` (اعداد صحیح)، `Double` (اعشاری)، `String`، `Boolean`، `null`. تقسیم صحیح/اعشاری جدا (`7/2 = 3` ولی `7.0/2.0 = 3.5`).

## ۹. بخش ۷: Disassembler — ببینید چه ساخته شد!

ابزار `dis` بایت‌کد را خوانا چاپ می‌کند:

```bash
java -cp build parseh.Main dis tests/test_basic.parseh
```

خروجی نمونه (برای `fun add(x,y) { return x+y; } print(add(2,3));`):

```
توابع: {add=17}
آدرس   آپ‌کد      عملوند
0      ICONST     2
2      ICONST     3
4      CALL       17        ← پرش به آدرس تابع
6      CALLARG    2         ← دو آرگومان
8      PRINT
9      HALT                  ← کد اصلی تمام
...
17     LOAD       0         ← بدنهٔ add: x
19     LOAD       1         ← y
21     ADD
22     RET
```

همان کاری که `javap -c` برای جاوا می‌کند!

## ۱۰. الگوهای طراحی استفاده‌شده

| الگو | کجا |
|------|-----|
| **Interpreter** | VM حلقهٔ fetch-decode-execute |
| **Command** | هر آپ‌کد یک «دستور» مستقل |
| **Flyweight** | constant pool — اشتراک رشته‌ها/ثابت‌ها |
| **Memento (مثل داده)** | فریم‌های روی پشته — snapshot وضعیت اجرا |
| **Two-pass / Backpatching** | تکنیک کامپایلر (نه GoF اما الگوی کلاسیک کامپایلرها) |
| **sealed + record** | AST جاوا — القای «الفبای بستهٔ گره‌ها» |

## ۱۱. دستور زبان کامل

```parseh
// متغیرها (با ; اجباری)
var x = 10;
var price = 19.99;
var name = "Parseh";
var flag = true;
var nothing = null;

// کنترل جریان
if (x > 5) { ... } else if (x > 3) { ... } else { ... }
while (x > 0) { x = x - 1; }
for (j = 0, 5) { print(j); }     // از 0 تا 4

// توابع (همیشه float برمی‌گردانند در VM — ساده‌سازی آموزشی)
fun add(a, b) { return a + b; }
fun factorial(n) {
    if (n <= 1) { return 1; }
    return n * factorial(n - 1);
}

// عملیات
+ - * / % (تقسیم صحیح برای int)؛ == != < <= > >= ! -
"abc" + هرچیز = تلفیق

// خروجی
print(...);
```

## ۱۲. پروژه: ماشین‌حساب علمی

`projects/calculator/calculator.parseh` — روی VM اجرا می‌شود:

- توان و ریشهٔ دوم (نیوتن-رافسون!)
- فاکتوریل و ترکیب C(n,k)
- فیبوناچی تکرارشونده (fib(40) در چند میلی‌ثانیه — چون روی بایت‌کد اجرا می‌شود نه تفسیر درخت!)
- تبدیل واحد دما/طول/وزن

اجرا:
```bash
java -cp build parseh.Main run projects/calculator/calculator.parseh
```

خروجی نمونه:
```
2^16 = 65536
sqrt(2) = 1.414213562373095
fib(40) = 102334155
37°C = 98°F
```

---

## جمع‌بندی: چه یاد گرفتیم؟

- کامپایلر = AST → فرمتِ اجراییِ سطح‌پایین (بایت‌کد)
- VM = حلقهٔ ساده که نوار دستورها را اجرا می‌کند
- **پشته** ستون فقرات هر دو: هم محاسبه (operand stack) هم فراخوانی (call stack)
- backpatching راه‌حل کلاسیک پرش‌های رو-به-جلو است
- sealed+record ها AST مدرنِ Java را می‌سازند

**گام بعدی:** README سیمرغ — سومین مدل: ترنسپایل به C++ برای میکروکنترلر.
