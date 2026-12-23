# پروژه‌ی ۳ — پارسیک: مفسر زبان اسکریپتی فارسی

سطح: **پیشرفته** | فناوری: Java 21 (pattern matching switch، record، sealed types) | حجم: ~۱۲۰۰ خط

## معرفی

«پارسیک» یک زبان اسکریپتی کوچک با ساختار C-مانند است که **کاملاً از صفر** پیاده شده: Lexer → Parser (Pratt) → AST → Tree-walking Interpreter. زبان از فایل `.parsik` اجرا می‌شود و REPL تعاملی با history دارد.

ویژگی‌های زبان:
- **متغیرها و closure ها** — توابع first-class با lexical scoping کامل
- **کلاس‌ها، متدها، `init`، `this`، وراثت و `super`**
- **آرایه‌ها** `[1, 2, 3]` و **نگاشت‌ها** `{"کلید": مقدار}`
- کنترل جریان: `if/else`، `while`، `for` کلاسیک و **`foreach`** (`for (x in seq)`)
- **توابع بی‌نام**: `fun(x) { return x * 2; }`
- توابع native: `print`، `len`، `clock`، `type`، `push`، `keys`، `str`
- **نام‌گذاری فارسی شناسه‌ها** (حتی با نیم‌فاصله!): `var قیمت‌ها = {};`
- خطاها با **شماره خط/ستون** فارسی

```parsik
class سگ < حیوان {
    init(نام) { super.init(نام); }
    صدا() { return "هاپ هاپ"; }
}
print(سگ("راکی").معرفی());
```

## معماری (چهار مرحله)

```
متن خام ──► Lexer ──► توکن‌ها ──► Parser (Pratt) ──► AST ──► Interpreter ──► خروجی
            (واژه‌ای)              (اولویت عملگرها)   (sealed)   (tree-walking)
```

| فایل | نقش | نکته‌ی آموزشی |
|---|---|---|
| `Lexer.java` | متن → توکن | خط/ستون، رشته با escape، شناسه‌ی یونیکد/فارسی، کامنت `#` و `//` |
| `Ast.java` | تعریف AST | **sealed interface + record** — سلسله‌مراتب بسته برای pattern matching |
| `Parser.java` | توکن → AST | **Pratt parser**: جدول اولویت، چپ‌گرایی، postfix زنجیره‌ای |
| `Environment.java` | scope ها | زنجیره‌ی والد — **closure همین است** |
| `Interpreter.java` | ارزیابی | **switch pattern matching روی sealed AST**، کلاس‌های runtime |
| `ParsikMain.java` | CLI/REPL | اجرای فایل + REPL با history |

## مفاهیم آموزشی مرتبط

| مفهوم | کجا؟ |
|---|---|
| sealed types + records + pattern matching | کل AST و ارزیابی‌ها (جاوا ۲۱) |
| exception به‌عنوان سیگنال | `ReturnSignal` بدون stack trace برای return |
| recursive descent + Pratt precedence | `Parser` |
| Lexical vs dynamic scoping | `ParsikFunction.call` — محیط «تعریف» نه «فراخوانی» |
| یونیکد و UTF-8 | شناسه‌های فارسی و ZWNJ در `Lexer` |
| طراحی زبان | grammar، arity-check، runtime typing |

## پیش‌نیاز

- JDK 21 (برای record/sealed/pattern-matching switch الزامی است)

## Build و Run (لینوکس)

```bash
cd 02-projects/project3-advanced-parsik

# کامپایل
javac -encoding UTF-8 *.java

# اجرای فایل اسکریپت
java -Dfile.encoding=UTF-8 ParsikMain examples/hello.parsik
java -Dfile.encoding=UTF-8 ParsikMain examples/fib.parsik
java -Dfile.encoding=UTF-8 ParsikMain examples/classes.parsik
java -Dfile.encoding=UTF-8 ParsikMain examples/bank.parsik

# REPL تعاملی (با :history و :quit)
java -Dfile.encoding=UTF-8 ParsikMain
```

> `‑Dfile.encoding=UTF-8` برای خروجی/ورودی فارسی درست ضروری است (Java 18+ پیش‌فرض UTF-8 است ولی صریح‌بودن امن‌تر است).

## توضیح کد (نکات کلیدی)

### ۱) Pratt parsing — قلب Parser

```java
private Ast.Expr parseExpr(int minPrec) {
    Ast.Expr left = unary();
    while (precedence(peek().type()) >= minPrec) {
        Token op = advance();
        Ast.Expr right = parseExpr(prec + 1);   // ← چپ‌گرایی با +1
        left = new AstExpr.Binary(...);
    }
    return left;
}
```
هر عملگر یک «قدرت binding» دارد؛ `parseExpr(5)` یعنی «عملگرهای محکم‌تر از ۵ را بپذیر». برای `2 + 3 * 4` وقتی به `*` می‌رسیم `parseExpr(6)` صدا می‌شود، پس `3 * 4` ابتدا ساخته و بعد به `+` می‌چسبد. postfix ها (`()`, `[]`, `.`) در حلقه‌ی `postfix()` بی‌نهایت زنجیر می‌شوند: `obj.list[0].run(1).x`.

### ۲) Closure — Environment در اسارت

```parsik
fun بساز_شمارنده(شروع) {
    var شمارش = شروع;
    fun شمارنده() { شمارش = شمارش + 1; return شمارش; }
    return شمارنده;
}
```
`ParsikFunction` فقط دو چیز نگه می‌دارد: `decl` و `closure` (محیطِ لحظه‌ی تعریف). وقتی `بساز_شمارنده` تمام می‌شود، فریمش از استک می‌رود ولی Environment زنده می‌ماند چون `شمارنده` به آن اشاره دارد — «اسارت متغیر».

### ۳) return با exception بدون stack trace

`return` باید از عمق AST تا فریم تابع «بپرد». راه استاندارد: exception سبک:
```java
throw new ReturnSignal(value);   // constructor با (null,null,false,false) → بدون stack trace
```

### ۴) کلاس‌ها در runtime

`ParsikClass` (فراخوانی‌پذیر — `new` همان call است)، `ParsikInstance` (فیلدها)، `bind()` که `this` و «کلاس‌والد» را برای super به محیط متد تزریق می‌کند. `findMethod` زنجیره‌ی وراثت را بالا می‌رود.

### ۵) نیم‌فاصله (ZWNJ) در شناسه‌ها

`\u200C` در `isIdentPart` پذیرفته می‌شود — به همین دلیل `قیمت‌ها` و `حساب‌های_من` شناسه‌ی معتبرند؛ همان چیزی که فارسی‌نویسی واقعی لازم دارد.

## خطاها — فارسی و دقیق

```
[script.parsik] خطای واژه‌ای: کاراکتر ناشناخته: «@» (خط 3، ستون 9)
[script.parsik] خطای نحوی: خط 5: «)» بعد از شرط لازم است اما «{» پیدا شد
[script.parsik] خطای زمان اجرا: خط 2: تقسیم بر صفر!
```
exit code ها: 65 (lex/parse)، 70 (runtime)، 66 (فایل) — مطابق قرارداد کلاسیک sysexits.

## تمرین‌ها (۵+)

1. **عملگرهای `+=` `-=` `*=`:** به Lexer توکن جدید اضافه و در Parser به `x = x + v` desugar کنید.
2. **`elif`:** کلیدواژه‌ی جدید + گره AST یا transform به `else { if ... }`.
3. **شیء-گرایی پیشرفته:** `fields` (فیلد خصوصی) یا static method با جدول جدا در `ParsikClass`.
4. **بافر REPL چندخطی:** اگر خط با `{` باز تمام شد، ادامه‌ی خط‌ها را جمع کنید تا `}` (state machine کوچک).
5. **بهبود خطاها:** در `ParsikRuntimeError` ستون هم ذخیره کنید و زیرخط (`~~~^`) زیر محل خطا چاپ کنید.
6. **تابع native جدید:** `read()` (خواندن ورودی کاربر)، `abs`، `round`، `join(آرایه, جداکننده)`.
7. **بهینه‌سازی:** رزولوشن استاتیک متغیرها (به‌جای lookup زنجیره‌ای در `Environment`) — مرحله‌ی Resolver مثل Lox.
8. **بنچمارک:** `fib(28)` را با پارسیک و جاوا مقایسه کنید؛ سپس AST → closure-compilation آزمایشی.

## فایل‌های مثال (examples/)

| فایل | موضوع |
|---|---|
| `hello.parsik` | سلام دنیا، رشته، عدد، nil، شناسه‌ی فارسی |
| `fib.parsik` | بازگشت، حلقه‌ها، while، foreach |
| `closures.parsik` | closure، توابع first-class، composition، factory |
| `classes.parsik` | کلاس، وراثت، super، متد، حساب بانکی |
| `arrays.parsik` | آرایه، اندیس منفی، push/len، مرتب‌سازی حبابی |
| `maps.parsik` | نگاشت، keys، foreach زوجی، فراوانی‌شماری |
| `functions.parsik` | توابع بی‌نام، map/filter دستی، memoization |
| `bank.parsik` | برنامه‌ی جامع: بانک با تاریخچه‌ی تراکنش و سود |
