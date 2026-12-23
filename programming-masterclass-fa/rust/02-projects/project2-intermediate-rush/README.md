# پروژهٔ ۲ — «rush»: یک mini shell کامل 🦀

| | |
|---|---|
| سطح | متوسط (پس از فصل‌های ۱–۱۲ tutorial) |
| حجم کد | ~۱۷۰۰ خط (با تست‌های واحد و integration) |
| وابستگی | **فقط std** — بدون هیچ crate خارجی (حتی libc!) |
| مفاهیم تمرین‌شده | tokenizer، parser بازگشتی و AST، pipe و fork/exec، FFI کنترل‌شده، ownership در جریان داده |

## معرفی

«rush» یک شل واقعیِ کوچک است: REPL دارد، pipeline می‌سازد، redirect می‌فهمد، `&&`/`||`/`;` دارد، متغیرهای محیطی را بسط می‌دهد، quote و escape را درست هندل می‌کند، فرمان‌های داخلی (cd، echo، export، history) دارد و — مثل شل‌های واقعی — با Ctrl-C نمی‌میرد.

چالش اصلی این پروژه ساخت چیزهایی است که معمولاً از کتابخانه می‌گیریم: پارسر، tokenizer و مدیریت pipe — همه فقط با `std`.

## مفاهیم مرتبط (از tutorial)

- فصل ۳: enum بازگشتی `Node` (AST)
- فصل ۵: **ownership در جریان داده** — توکن‌ها به parser **move** می‌شوند، AST مالک همهٔ رشته‌هاست، هر `OwnedFd` فقط یک بار مصرف می‌شود
- فصل ۷: `impl` و associated functions در `Parser`
- فصل ۹: `Result` در همهٔ لایه‌ها (lexer → parser → executor)
- فصل ۱۱: مدیریت پروسه، signal، pipe — با FFI کوچک به libc (باید unsafe را «کنترل‌شده» استفاده کنیم)
- فصل ۱۲: iterator و closure در پارسر/بسط

## معماری

```
خط ورودی
   │
   ▼
lexer.rs ──▶ Vec<Token>              (quote/escape/$-expansion هندل می‌شود)
   │
   ▼
parser.rs ─▶ Node (AST)              (Pipe/And/Or/Simple + Redirect)
   │
   ▼
executor.rs ▶ اجرا
   ├── builtin?  → builtins.rs       (در همان پروسهٔ شل)
   └── خارجی?    → Command::spawn    (fork+exec با pipeهای std::io::pipe)
```

```
src/
├── main.rs      ← REPL: prompt → read → history → parse → execute
├── lib.rs       ← خطای یکپارچه + ماژول‌بندی
├── lexer.rs     ← tokenizer با سه context (plain / '...' / "...")
├── expand.rs    ← ShellContext: بسط $VAR و $? روی لایهٔ lexer
├── parser.rs    ← AST + parser بازگشتی (گرامر چپ‌گرا)
├── executor.rs  ← run بازگشتی با Option<OwnedFd> برای stdin/stdout
├── builtins.rs  ← cd / echo / export / history / pwd / exit / help / status
├── history.rs   ← تاریخچه با OnceLock/Mutex + فایل ~/.rush_history
└── signals.rs   ← SIGINT: در شل IGNORE، در فرزند SIG_DFL (با pre_exec)
tests/
└── integration.sh  ← ۲۲ تست black-box با pipe کردن ورودی
```

## گرامر پشتیبانی‌شده

```text
cmd1 | cmd2 | cmd3          pipeline (چندمرحله‌ای)
cmd > file   cmd >> file    redirect خروجی (بازنویسی/الحاق)
cmd < file                  redirect ورودی
cmd1 && cmd2                فقط اگر cmd1 موفق (کد ۰)
cmd1 || cmd2                فقط اگر cmd1 ناموفق
cmd1 ; cmd2 ; cmd3          اجرای پشت‌سرهم — کد خروج از آخرین
$VAR  ${VAR}  $?            بسط متغیر / کد خروج قبلی
'literal'    "expand $X"    quoteها
\ + کاراکتر                  escape
```

## نکات آموزشی کلیدی در کد

### ۱. ownership در AST (parser.rs)

پارسر `Vec<Token>` را **مصرف** می‌کند: `parse(tokens)` مالکیت کل vector را می‌گیرد و هر `String` بدون clone به داخل AST منتقل می‌شود. بعد از parse، دیگر توکنی وجود ندارد — کامپایلر این را تضمین می‌کند.

### ۲. ownership در pipe (executor.rs)

هر `OwnedFd` دقیقاً یک بار مصرف می‌شود: write-end به فرزند چپ، read-end به فرزند راست. `Option::take()` برای انتقال شرطی در `&&`/`||`/`;`. کامپایلر اجازهٔ استفادهٔ دوباره یا فراموشی fd نمی‌دهد (drop خودکار = بسته‌شدن).

### ۳. pipe واقعی با std (بدون crate!)

```rust
let (read_end, write_end) = std::io::pipe()?;   // Rust 1.74+
let read_fd: OwnedFd = read_end.into();
cmd.stdout(Stdio::from(write_fd));              // مالکیت fd → فرزند
```

### ۴. سیگنال بدون libc crate (signals.rs)

شل واقعی با Ctrl-C نمی‌میرد ولی فرزند می‌میرد. راه‌حل: در شل `SIG_IGN` و در فرزند (با `pre_exec` بین fork و exec) برگشت به `SIG_DFL`:

```rust
extern "C" { fn signal(signum: i32, handler: usize) -> usize; }  // FFI به libcِ لینک‌شده
unsafe { signal(SIGINT, SIG_IGN); }       // در شل
cmd.pre_exec(|| { unsafe { signal(SIGINT, SIG_DFL); } Ok(()) })  // در فرزند
```

نمونهٔ خوبِ «unsafe کنترل‌شده» — با SAFETY کامنت و دلیل.

### ۵. تزریق وابستگی برای تست (lexer.rs)

`tokenize_with(line, lookup)` متغیرها را از closure می‌گیرد نه از `std::env` مستقیم؛ نتیجه: تست‌های tokenizer بدون آلودگی محیطِ سراسری.

## پیش‌نیاز

- Rust 1.74+ (برای `std::io::pipe`)
- لینوکس (سیگنال و pipe یونیکس‌اند)
- برای تست‌ها: coreutils معمولی (cat، wc، sleep، true، false)

## build و run (لینوکس)

```bash
cd project2-intermediate-rush

cargo build                   # بیلد debug
cargo test                    # ۵۰ تست واحد
bash tests/integration.sh     # ۲۲ تست integration (سیاه‌جعبه)

cargo run                     # ورود به REPL تعاملی
```

داخل REPL:

```
rush> echo سلام دنیا
rush> ls | wc -l
rush> cat src/main.rs | grep fn
rush> export MSG="به شل من خوش آمدید"
rush> echo $MSG
rush> false && echo نه | cat
rush> echo خروجی > out.txt && cat < out.txt
rush> echo $?        ← کد خروج قبلی
rush> history
rush> help
rush> exit 0
```

ورودی غیرتعاملی (pipe) هم پشتیبانی می‌شود — برای تست:

```bash
printf 'echo یک | cat\ntrue && echo دو\n' | ./target/debug/rush
```

- فایل تاریخچه: `~/.rush_history` (یا مسیر دلخواه با `RUSH_HISTORY=...`)
- کد خروج شل = کد خروج آخرین فرمان (مثل bash)
- `127` = فرمان پیدا نشد (قرارداد POSIX)

## محدودیت‌های عمدی (ساده‌سازی‌ها)

- بدون job control (`&`، bg/fg، Ctrl-Z) — برای سادگی
- بدون command substitution `$(...)` — تمرین ۳ همین است!
- `2>` (redirect خطا) پشتیبانی نمی‌شود؛ فقط stdout
- بسط `~` (home) و globbing (`*`) وجود ندارد
- تاریخچه فقط در فایل ذخیره می‌شود و دکمه‌های ↑/↓ کار نمی‌کنند (needs raw-mode terminal)

## توضیح جریان اجرا (یک مثال)

دستور `cat data.txt | grep error | wc -l`:

1. **lexer**: `["cat","data.txt","|","grep","error","|","wc","-l"]`
2. **parser**: `Pipe(Pipe(Simple(cat), Simple(grep)), Simple(wc))` — چپ‌گرا
3. **executor**: 
   - `run(pipe1)` → `std::io::pipe()` می‌سازد → فرزند `cat` با stdout=write₁ → فرزند `grep` با stdin=read₁
   - `grep` خودش `run(pipe2)` بازگشتی: pipe دوم برای `wc`
   - هر فرزند `wait` می‌شود؛ کد خروج آخرین عنصر (wc) برگردانده می‌شود
4. REPL کد را در `$?` می‌گذارد و prompt بعدی چاپ می‌شود

## تمرین‌ها (۵+)

1. **globbing**: بسط `*` در argv — با `std::fs::read_dir` فایل‌های پوشهٔ جاری را جای `*` بگذارید. (راهنمایی: بعد از tokenize، اگر argv بی‌quote و شامل `*` است)
2. **`~` بسط**: در ابتدای کلمه‌ای که `~` دارد به `$HOME` تبدیل کنید.
3. **command substitution**: `$(cmd)` — خروجی فرمان در جای خودش قرار گیرد. (راهنمایی: یک pass قبل از tokenize، زیررشته‌های `$(...)` را پیدا، با `run_line` اجرا، خروجی capture کنید — نیاز به `Stdio::piped()` دارید)
4. **فرمان `source script.rush`**: فایل را خط‌به‌خط در همان شل اجرا کند — این یعنی حلقهٔ REPL را به تابع تبدیل کنید و دوباره استفاده کنید!
5. **`2>` و `2>>`**: redirect خطای استاندارد — enum `RedirKind` گزینهٔ `ErrOut` بگیرد و `cmd.stderr(...)` ست شود.
6. **variable for `set`/`unset`**: فرمان‌های داخلی برای تنظیم/حذف متغیر.
7. **(چالش) raw-mode readline**: با FFI به `tcgetattr`/`tcsetattr` حالت raw ترمینال را بگیرید و ↑/↓ برای تاریخچه + ←/→ برای ویرایش خط پیاده کنید (مثل کاری که crate `rustyline` می‌کند).
8. **(چالش) job control**: `&` در parser (پایان فرمان)، جدول jobs، فرمان `jobs`/`fg` — نیازمند `setpgid` و signalهای گروه پروسه.

## ساختار تست

- **واحد** (در همان فایل‌ها): ۵۰ تست — lexer (۱۵)، parser (۱۳)، executor (۷)، builtins (۷)، history (۳)، expand (۲)، signals (۱)
- **integration** (`tests/integration.sh`): ۲۲ تست سیاه‌جعبه — شل با ورودی pipe تغذیه می‌شود و خروجی/کد خروج بررسی می‌شود

```bash
cargo test && bash tests/integration.sh
```
