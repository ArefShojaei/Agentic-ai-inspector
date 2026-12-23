<div dir="rtl">

# پروژهٔ ۳ — toycc: کامپایلر و ماشین مجازی زبان Toy

پروژهٔ **پیشرفته** بستهٔ آموزشی — نوشتن یک کامپایلر کامل + VM به زبان ++C مدرن. این پروژه همهٔ ۱۲ فصل آموزش را هم‌زمان به کار می‌گیرد: وراثت و Visitor (AST)، `std::unique_ptr` (مالکیت AST و heap اشیاء)، `std::variant`-مانند Value، `string_view` در lexer، exception-safety در GC و … حدود **۳۰۰۰ خط کد ++C**.

## معرفی

`toycc` زبان **Toy** را کامپایل و اجرا می‌کند — زبانی با سینتکس شبیه Lox/JS:

```
var x = 10;
fun fact(n) { if (n <= 1) return 1; return n * fact(n - 1); }
print fact(10);

class Animal {
    init(name) { this.name = name; }
    speak() { return this.name + " makes a sound"; }
}
class Dog < Animal {          // وراثت
    speak() { return super.speak() + " (woof)"; }
}
print Dog("rex").speak();
```

ویژگی‌های زبان: متغیر و block scope، closure کامل (upvalue)، `if/else`، `while`، `for`، تابع (first-class، بازگشتی)، کلاس + متد + فیلد پویا + وراثت + `super`، `and/or/!` با short-circuit، `print`، literalهای string/number/bool/nil.

## معماری — پایپ‌لاین پنج‌مرحله‌ای

```
source (.toy)
   │
   ▼
 Lexer (lexer.*)          متن → tokenها (کلمات کلیدی، literal، عملگر)
   │
   ▼
 Parser (parser.*)        recursive descent + Precedence Climbing → AST
   │                        (for → desugar به while، obj.field → Get/SetExpr)
   ▼
 Resolver (resolver.*)    تحلیل معنایی: scope، تعریف تکراری،
   │                        استفاده از متغیر در مقداردهیِ خودش
   ▼
 Compiler (compiler.*)    AST → bytecode استک‌محور (Op codes + Chunk + ثابت‌ها)
   │
   ▼
 VM (vm.* + object.*)     interpret loop بزرگ + closures + mark-sweep GC
                            + REPL + --dump (disassembler)
```

| فایل | نقش | ~خط |
|---|---|---|
| `common.hpp` | `ExitCode` (65/70 مطابق sysexits) + `ErrorReporter` | ۴۰ |
| `lexer.hpp/cpp` | scanner با `string_view`، جدول کلمات کلیدی، شمارهٔ خط | ۲۳۰ |
| `ast.hpp/cpp` | ~۲۰ گرهٔ Expr/Stmt + الگوی **Visitor** | ۲۰۰ |
| `parser.hpp/cpp` | recursive descent برای statementها، **precedence climbing** برای expressionها | ۵۹۰ |
| `resolver.hpp/cpp` | scope analysis (declare/define/resolveLocal) | ۲۴۰ |
| `compiler.hpp/cpp` | `NodeVisitor` → emit bytecode، jump patching، closure capture | ۵۲۰ |
| `object.hpp/cpp` | `Value` tagged-union، `Obj` (String/Function/Closure/Upvalue/Class/Instance/BoundMethod)، `Chunk`، enum `Op` | ۲۷۰ |
| `vm.hpp/cpp` | interpret loop، call frames، heap + **GC mark-sweep** | ۸۰۰ |
| `main.cpp` | CLI: اجرای فایل / REPL / `--dump` | ۱۲۰ |

### نمونهٔ bytecode (خروجی `--dump`)

```
== <script> ==
0000 CLASS            0
0002 CLOSURE          fn=1 upvalues=0
0005 METHOD           2
...
0025 CALL             2
0027 DEFINE_GLOBAL    10
0035 PRINT
```

### GC — mark & sweep

- همهٔ اشیاء runtime (string، function، closure، class، instance، upvalue، bound method) روی intrusive linked-listِ VM زندگی می‌کنند و `objectCount_` شمارش می‌شود.
- وقتی `objectCount_ >= gcThreshold_` (شروع: ۱۰۲۴) → `collectGarbage()`:
  1. **Mark**: از rootها (پشتهٔ مقدارها، فریم‌های فعال، globals، upvalueهای باز، init stack) همهٔ شیءهای قابل‌دسترس را علامت می‌زنیم — بازگشتی روی فیلدها و upvalueها.
  2. **Sweep**: هر شیء علامت‌نخورده unlink و `delete` می‌شود؛ در پایان `gcThreshold_ = max(2×باقی‌مانده, 1024)`.
- در فاز کامپایل GC موقتاً خاموش است (`gcDisabled_`) چون ثابت‌های تازه هنوز از هیچ rootی قابل‌دسترس نیستند — نکتهٔ ظریف مالکیت در GC-managed runtime.
- تست `08_gc_stress.toy` دو موج garbage می‌سازد و صحت referenceهای زنده را بعد از GC بررسی می‌کند.

## مفاهیم آموزشی برجسته

- **Visitor pattern** برای AST (وراثت + virtual dispatch در جای درستش)
- **`std::unique_ptr` برای تمام مالکیت‌ها** — Rule of Zero همه‌جا
- **Precedence climbing**: یک جدول اولویت به‌جای ده تابع parseBinop جدا
- **Jump patching**: `emitJump`/`patchJump` برای if/loop
- **Closure با upvalue**: capture محلی → heap، `CloseUpvalue` هنگام خروج از scope
- **Tagged-union Value** بدون STL-variant برای VM سبک (ببینید: فصل ۱۱ آموزش)

## پیش‌نیاز

- g++ ≥ ۱۲ (تست‌شده با 14.2) و GNU make.

## ساخت و اجرا (لینوکس)

```bash
cd 02-projects/project3-advanced-toycc
make                 # ساخت toycc
./toycc tests/04_functions.toy   # اجرای یک فایل
make test            # اجرای همهٔ تست‌ها (۸ فایل .toy + REPL + --dump + خطای کامپایل)
make asan            # بیلد با -fsanitize=address,undefined
./toycc_asan tests/08_gc_stress.toy   # اجرای تست GC زیر sanitizer
./toycc              # REPL تعاملی (خروج: :quit)
./toycc --dump tests/06_classes.toy   # دیدن bytecode
make clean
```

## تست‌ها (پوشش زبان)

| فایل | پوشش |
|---|---|
| `01_hello.toy` | print + هر ۵ نوع literal |
| `02_vars_arith.toy` | متغیر، عملگرها، تقدم، block scope |
| `03_control_flow.toy` | if/else، while، for، تودرتو، short-circuit |
| `04_functions.toy` | فراخوانی، بازگشت، first-class، تابع محلی |
| `05_closures.toy` | counter مستقل، state مشترک بین دو closure، تودرتوی عمیق |
| `06_classes.toy` | init، this، فیلد پویا، bound method |
| `07_inheritance.toy` | override، ارث متد، `super.init`، `super.method()` |
| `08_gc_stress.toy` | ۸۰۰۰+ شیء موقت، زنده‌ماندن referenceها بعد از GC |

هر تست `.expected` کنارش دارد؛ `run_tests.sh` خروجی واقعی را diff می‌کند + چک exit code خطا + نشست REPL.

## توضیح نکات کلیدی کد

- **Value و Obj جدا هستند**: `Value` (روی stack ماشین) یک tag + payload است؛ `Obj` (روی heapِ GC) با `type` و `next` intrusive-list. به‌جای inheritance با vtable برای Obj، از `enum Type` + `static_cast` استفاده شده — الگوی رایج در VMها برای اجتناب از vptr اضافه روی هر شیءِ GC.
- **slot 0 هر فریم = `this`** (یا callee): تماس متد با تعویض callee با instance انجام می‌شود — همان ترفند Lox.
- **for با desugar** به `{ var i = init; while (cond) { body; incr; } }` — یک opcode کمتر، یک گرهٔ AST کمتر.
- **`Inherit` در runtime** متدهای superclass را کپی می‌کند (که subclass override نکرده) — ساده و قابل‌فهم؛ وراثت با کپی متد، نه walking در زنجیره.
- خطاها **جمع‌شونده** هستند (`ErrorReporter`) نه exception — تا آخرین خط خطاها را می‌بینید، بعد exit 65.

## تمرین‌ها (۵+)

1. **`break`/`continue`:** با دو opcode جدید (`Jump` به انتهای loop) پیاده کنید؛ parser هم `break ;` بگیرد.
2. **آرایه:** `var a = [1, 2, 3]; a[0]` با bytecode جدید (`Index`, `StoreIndex`) و `Obj Instance`-مانندِ `ObjArray` + GC marking.
3. **`else if` زنجیره‌ای و `!` unary روی string خطای بهتر:** resolver متنی شمارهٔ خط دقیق بدهد.
4. **بهینه‌سازی ثابت‌ها (constant folding):** در compiler، `1 + 2 * 3` را قبل از emit محاسبه کنید.
5. **string methods:** `s.len()` و `s.sub(a,b)` با built-in method روی ObjString.
6. **GC با generational:** شیءهایی که دو GC پشت‌سرِ‌هم زنده‌اند را به generation قدیمی منتقل کنید و sweep آن را کمتر اجرا کنید.
7. **کامپایل به فایل:** `toycc --compile f.toy -o f.tbc` که bytecode را serialize کند و `toycc f.tbc` مستقیم اجرا کند (بدون lexer/parser).
8. **مقایسه:** با `--dump` خروجی یک برنامه را قبل و بعد از constant folding مقایسه کنید و تعداد opcodeها را بشمارید.

</div>
