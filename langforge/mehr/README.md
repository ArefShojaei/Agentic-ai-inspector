# 🌸 زبان مهر — زبان مفسری (پیاده‌سازی با Python)

> **مهر** یک زبان اسکریپتی کامل است که با Python پیاده‌سازی شده و به‌صورت **مفسری (Interpreted)** اجرا می‌شود: کد شما مستقیماً از روی درخت نحوی اجرا می‌شود — بدون مرحلهٔ کامپایل جداگانه، بدون بایت‌کد. مثل Python و Ruby و JavaScript (به‌طور سنتی) و PHP.

## فهرست

1. [چه چیزی می‌سازیم؟](#۱-چه-چیزی-می‌سازیم)
2. [معماری کلی](#۲-معماری-کلی)
3. [بخش ۱: واژه‌کاو (Lexer)](#۳-بخش-۱-واژهکاو-lexer)
4. [بخش ۲: درخت نحوی (AST)](#۴-بخش-۲-درخت-نحوی-ast)
5. [بخش ۳: تحلیل‌گر نحوی (Parser)](#۵-بخش-۳-تحلیلگر-نحوی-parser)
6. [بخش ۴: مفسر (Interpreter)](#۶-بخش-۴-مفسر-interpreter)
7. [بخش ۵: توابع و Closure](#۷-بخش-۵-توابع-و-closure)
8. [بخش ۶: REPL](#۸-بخش-۶-repl)
9. [بخش ۷: کتابخانه داخلی](#۹-بخش-۷-کتابخانه-داخلی)
10. [بخش ۸: مدیریت خطا](#۱۰-بخش-۸-مدیریت-خطا)
11. [الگوهای طراحی استفاده‌شده](#۱۱-الگوهای-طراحی-استفادهشده)
12. [دستور زبان کامل](#۱۲-دستور-زبان-کامل)
13. [پروژه: مدیریت کتابخانه](#۱۳-پروژه-مدیریت-کتابخانه)

---

## ۱. چه چیزی می‌سازیم؟

یک زبان با این امکانات:

```mehr
var name = "دنیا"
fun greet(who) {
    return "سلام " + who
}
print(greet(name))

for (x in [1, 2, 3]) {
    print(x * 2)
}
```

**جریان اجرای مهر:**

```
کد منبع ──► واژه‌کاو ──► توکن‌ها ──► تحلیل‌گر ──► AST ──► مفسر ──► نتیجه
(فایل .mehr)  (Lexer)              (Parser)          (Interpreter)
```

## ۲. معماری کلی

فایل‌ها در `src/mehr/`:

| فایل | نقش | خطوط تقریبی |
|------|-----|-------------|
| `lexer.py` | متن → توکن | ~200 |
| `ast_nodes.py` | تعریف گره‌های درخت | ~150 |
| `parser.py` | توکن → AST | ~350 |
| `interpreter.py` | اجرای AST | ~500 |
| `repl.py` | حالت تعاملی | ~100 |
| `__main__.py` | CLI | ~50 |

**چرا این معماری؟** جداسازی مراحل هر کدام را قابل تست و قابل فهم می‌کند. هر مرحله یک مسئولیت دارد (اصل Single Responsibility).

## ۳. بخش ۱: واژه‌کاو (Lexer)

**مسئله:** متن خام را به «توکن» تبدیل کند. توکن = کوچک‌ترین واحد معنایی (عدد، نام، عملگر).

```python
# src/mehr/lexer.py (ساده‌شده)
def tokenize(self):
    while self.pos < len(self.src):
        ch = self.peek()
        if ch.isdigit():
            self.lex_number()      # 123 → INT
        elif ch == '"':
            self.lex_string()      # "abc" → STRING
        elif ch.isalpha():
            self.lex_name()        # var → KEYWORD, x → IDENT
        elif ch == '#':            # کامنت تا آخر خط
            ...
```

**مفاهیم کلیدی این بخش:**

- **نوع توکن (TokenType):** enum از همهٔ انواع: عدد صحیح، رشته، شناسه، عملگرها...
- **موقعیت (line):** هر توکن شمارهٔ خط را نگه می‌دارد تا خطاها دقیق گزارش شوند
- **کلیدواژه‌ها:** `KEYWORDS = {"var", "fun", "if", ...}` — شناسه‌های رزروشده
- **Whitespace و کامنت:** دور ریخته می‌شوند (lexer فقط توکن‌های معنادار تولید می‌کند)

**تست ذهنی:** برای `var x = 5` این توکن‌ها تولید می‌شوند:
```
KEYWORD(var)  IDENT(x)  EQ(=)  INT(5)  EOF
```

## ۴. بخش ۲: درخت نحوی (AST)

**مسئله:** ساختار تودرتوی برنامه را نشان دهیم. عبارت `1 + 2 * 3` به‌صورت متن مبهم است؛ به‌صورت درخت روشن است:

```
        +
       / \
      1   *
         / \
        2   3
```

هر گره یک `dataclass` است:

```python
@dataclass
class BinaryOp(Node):
    op: str        # "+" یا "-" یا ...
    left: Node     # زیرگره چپ
    right: Node    # زیرگره راست
    line: int      # برای پیام خطا
```

**چرا dataclass؟** کد را کوتاه و خوانا می‌کند؛ معادلِ نوشتن constructor های تکراری در Java.

## ۵. بخش ۳: تحلیل‌گر نحوی (Parser)

**مسئله:** توکن‌ها → AST. الگوریتم: **بازگشتی نزولی (Recursive Descent)** — محبوب‌ترین الگوریتم پارسینگ دست‌ساز (LL(1)).

قانون طلایی: هر قاعدهٔ گرامر = یک متد پایتونی:

```python
def parse_statement(self):
    if self.check_kw("var"): return self.parse_var_decl()
    if self.check_kw("if"):  return self.parse_if()
    ...

def parse_if(self):
    self.advance()                    # 'if'
    self.expect(LPAREN, "'('")        # باید ( بیاید
    cond = self.parse_expression()    # شرط
    ...
```

**اولویت عملگرها (Precedence) — مهم‌ترین مفهوم پارسینگ:**

چرا `1 + 2 * 3` = 7 و نه 9؟ چون هر سطح اولویت یک متد است و اولویت‌های بالاتر عمیق‌تر در درخت قرار می‌گیرند:

```
parse_expression → parse_or      (کمترین اولویت: ||)
                → parse_and      (&&)
                → parse_equality (== !=)
                → parse_comparison (< <= > >=)
                → parse_term    (+ -)
                → parse_factor  (* / %)
                → parse_unary   (! -)
                → parse_primary (عدد، نام، فراخوانی)
```

هر متد فقط با «سطح خود» و «یک سطح پایین‌تر» کار می‌کند — این دقیقاً گرامر بدون‌ابهام (unambiguous) می‌سازد.

**ابزارهای کوچک اما مهم:**
- `peek()` — نگاه بدون مصرف
- `advance()` — مصرف توکن
- `expect(type, msg)` — اگر نبود خطای فارسی: «انتظار ')' بود»
- `match()` — اگر بود مصرفش کن و true برگردان (اختیاری بودن)

## ۶. بخش ۴: مفسر (Interpreter)

**مسئله:** درخت AST را پیمایش و اجرا کن. الگوی طراحی: **Visitor** — برای هر نوع گره یک متد `visit_XXX`:

```python
def visit_BinaryOp(self, node, env):
    left = self.evaluate(node.left, env)
    right = self.evaluate(node.right, env)
    if node.op == "+":
        return left + right   # با بررسی نوع
    ...
```

**محیط (Environment) — قلب مدل متغیرها:**

```python
class Environment:
    def __init__(self, parent=None):
        self.parent = parent    # زنجیره به محیط بیرونی
        self.vars = {}          # نام → مقدار
```

وقتی متغیری پیدا نمی‌شود، مفسر به `parent` می‌رود — این همان **زنجیرهٔ محیط (scope chain)** است که JS و Python هم دارند. به این کار **Resolution** می‌گویند.

**حلقه، break/continue با Exception:** چطور از عمق درخت به حلقه پیام بدهیم؟ با پرتاب استثنا:

```python
class BreakSignal(Exception): pass

def visit_While(self, node, env):
    while truthy(self.evaluate(node.condition, env)):
        try:
            self.execute(node.body, env)
        except BreakSignal:
            break           # از هر عمقی که باشد
        except ContinueSignal:
            continue
```

این ترفند در پایتون (و JVM!) واقعاً استفاده می‌شود: `return` هم با `ReturnSignal` پیاده شده است.

**truthiness:** چه چیزهایی falsy هستند؟ `null`, `false`, `0`, `""`, `[]` — مثل JS/Python.

## ۷. بخش ۵: توابع و Closure

تابع مهر = شیء `MehrFunction` که **محیط تعریفش را همراه دارد**:

```python
class MehrFunction:
    def __init__(self, name, params, body, closure):
        self.closure = closure    # ← این همان closure است!
```

مثال کلاسیک شمارنده:

```mehr
fun make_counter() {
    var count = 0
    fun increment() {
        count = count + 1
        return count
    }
    return increment
}
var c = make_counter()
print(c())   # 1
print(c())   # 2  ← count زنده است! محیط پدر هنوز در حافظه است
```

**چرا کار می‌کند؟** چون `increment` وقتی برگردانده شد، ارجاعش به محیطِ `make_counter` (که `count` در آن است) زنده می‌ماند. به این **بستار (Closure)** می‌گویند — پایهٔ برنامه‌نویسی تابعی.

## ۸. بخش ۶: REPL

```
$ python -m mehr
مهر> var x = 5
مهر> x + 2
7
مهر> fun double(n) { return n * 2 }
مهر> double(21)
42
```

REPL همان lexer/parser/interpreter را با یک **محیط مشترک** صدا می‌زند (متغیرها بین خطوط می‌مانند). دستورات ویژه: `:help`, `:env`, `:exit`.

## ۹. بخش ۷: کتابخانه داخلی

توابع آماده (builtins):

| تابع | کار | مثل |
|------|-----|------|
| `len(x)` | طول | `len([1,2])` → 2 |
| `push(list, v)` | افزودن | `push(a, 3)` |
| `pop(list)` | حذف آخر | |
| `keys(d)` / `values(d)` | کلیدها/مقادیر دیکشنری | |
| `range(a, b)` | لیست بازه | `range(0, 3)` → [0,1,2] |
| `int/float/str` | تبدیل نوع | `int("42")` |
| `min/max/abs/sqrt/pow` | ریاضی | |

متدهای رشته: `.upper() .lower() .trim() .split(sep) .contains(s) .reverse() .starts(s) .ends(s)`
متدهای لیست: `.len() .push(v) .pop() .reverse() .contains(v) .slice(a, b)`

## ۱۰. بخش ۸: مدیریت خطا

هر مرحله خطای خودش را با پیام فارسی و شماره خط می‌دهد:

```
[مهر: واژه‌کاو] خط 3: رشته بدون بسته‌شدن
[مهر: تحلیل‌گر] خط 5: انتظار ')' بود (در '{')
متغیر 'x' تعریف نشده است (خط 8)
تقسیم بر صفر (خط 12)
```

مقدمات سه‌گانه: **واژه‌ای → نحوی → اجرایی** — مثل کامپایلرهای واقعی.

## ۱۱. الگوهای طراحی استفاده‌شده

| الگو | کجا |
|------|-----|
| **Visitor** | `visit_XXX` در interpreter — پیمایش درخت بدون تغییر گره‌ها |
| **Chain of Responsibility** | `Environment.parent` — جستجوی متغیر در زنجیره |
| **Factory Method** | ساخت Literal/Variable/... بر اساس توکن |
| **State** | موقعیت parser (pos/peek/advance) |
| **Interpreter pattern** | کل طراحی! (الگوی GoF به همین نام) |

## ۱۲. دستور زبان کامل

```mehr
# متغیرها
var x = 10
var pi = 3.14
var s = "متن"
var b = true
var nothing = null
var list = [1, 2, 3]
var dict = { "name": "Ali", "age": 30 }

# کنترل جریان
if (x > 5) { ... } else if (x > 2) { ... } else { ... }
while (x > 0) { x = x - 1 }
for (item in list) { print(item) }
break / continue

# توابع
fun add(a, b) { return a + b }
fun no_return() { }

# عملیات
+ - * / % (برای عدد)؛ + (تلفیق رشته/لیست)
== != < <= > >= && || !
list[0]  dict["key"]  obj.method(args)

# خروجی
print(هر چیزی)
```

## ۱۳. پروژه: مدیریت کتابخانه

`projects/library/library.mehr` — مدل داده با دیکشنری‌های تودرتو:

- افزودن/حذف/جست‌وجوی کتاب
- فیلتر بر اساس سال
- گزارش پرفروش‌ترین
- مجموع فروش

اجرا:
```bash
cd mehr/src
python -m mehr ../projects/library/library.mehr
```

خروجی نمونه:
```
======== گزارش کتابخانه ========
تعداد کل کتاب‌ها: 5
مجموع فروش: 810
پرفروش‌ترین: چهل سال تنهایی با 300 نسخه
```

---

## چرا مهر «مفسری» است؟

- **هیچ کد ماشین تولید نمی‌شود** — AST مستقیم اجرا می‌شود
- **مزیت:** ساده، قابل دیباگ، قابل REPL، eval در زمان اجرا
- **عیب:** کندتر از بایت‌کد/کد ماشین (هر گره هر بار تفسیر می‌شود)
- **جای در دنیای واقعی:** Python (CPython بایت‌کد دارد ولی مفسرِ بایت‌کد است)، Ruby MRI، Bash

**گام بعدی:** README پارسه را بخوانید تا ببینید همین ایده‌ها چطور در یک کامپایلر واقعی (با بایت‌کد و VM) متفاوت پیاده می‌شوند.
