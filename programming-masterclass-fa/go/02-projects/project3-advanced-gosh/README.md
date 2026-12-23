# پروژهٔ ۳ — gosh: یک shell کامل با Go

> پروژهٔ پیشرفتهٔ بسته: ساخت یک shell واقعی (مثل bash، در مقیاس آموزشی) فقط با standard library — `os/exec`، pipe های واقعی سیستم‌عامل و مدیریت سیگنال. موضوع دمو برای تثبیت همهٔ فصل‌ها: tokenizer، parser، AST، goroutine، سیگنال‌ها.

## معرفی

`gosh` یک REPL کامل با این امکانات است:

- **REPL** با prompt رنگی که مسیر جاری (با کوتاه‌سازی `~`) و نتیجهٔ فرمان آخر را نشان می‌دهد
- **tokenizer** با پشتیبانی کامل: کوتیشن تکی (`'literal'`)، دوتایی (`"با $VAR"`)، escape (`\x`) و کامنت (`#`)
- **parser** با AST: pipeline (`cmd1 | cmd2 | cmd3`)، redirect (`>`, `>>`, `<`)، زنجیرهٔ شرطی (`&&`) و ترتیبی (`;`)
- **executor** با `os/exec` و **pipe های واقعی** بین فرمان‌ها (نه شبیه‌سازی!)
- **متغیرها**: `export NAME=value`، جایگزینی `$NAME`، `${NAME}` و `$?` (کد خروج آخرین فرمان)
- **glob**: `*.go` با `filepath.Glob`
- **builtins**: `cd`، `echo`، `export`، `env`، `pwd`، `history`، `alias`/`unalias`، `exit`، `help`، `true`/`false`
- **history** با ماندگاری در `~/.gosh_history`
- **signal handling**: Ctrl-C فرمانِ در حال اجرا را می‌کُشد ولی **خودِ shell زنده می‌ماند**

## مفاهیم آموزشی مرتبط

| مفهوم | کجا در کد |
|---|---|
| tokenizer دست‌ساز (state machine با rune ها) | `internal/lexer` |
| parser بازگشتی و AST | `internal/parser` |
| `os/exec` + `cmd.Start/Wait` | `internal/exec` |
| `os.Pipe` برای اتصال فرمان‌ها | `exec.go` — `runPipeline` |
| goroutine + `sync.WaitGroup` برای اجرای موازی مراحل | `exec.go` |
| `signal.Notify` و forward کردن SIGINT | `cmd/gosh/main.go` + `Shell.Interrupt` |
| mutex برای state مشترک با signal-handler | `Shell.mu` |
| جدول registry از توابع (مثل mux) | `builtins` map |
| table-driven tests برای هر لایه | `*_test.go` ها |

## معماری

```
project3-advanced-gosh/
├── go.mod
├── cmd/gosh/main.go          ← REPL: prompt، history، signal
└── internal/
    ├── lexer/lexer.go        ← کاراکترها → Token (Word/Pipe/And/Redir*/Semi)
    ├── lexer/lexer_test.go
    ├── parser/parser.go      ← Token → AST (Line → Statement → Pipeline → SimpleCmd)
    ├── parser/parser_test.go
    ├── exec/exec.go          ← AST → اجرا (expansion، glob، pipe، redirect)
    ├── exec/builtins.go      ← فرمان‌های داخلی
    └── exec/exec_test.go
```

جریان پردازش هر خط (pipeline کلاسیک compiler):

```
خط ورودی
   │
   ▼
┌─────────┐   Token[]   ┌──────────┐   AST   ┌────────┐
│  lexer   │ ─────────► │  parser  │ ──────► │  exec  │ ──► فرایندها/pipe ها
└─────────┘            └──────────┘         └────────┘
 (کوتیشن/escape)     (گرامر/ترتیب)      ($VAR/glob/alias → os/exec)
```

نکات طراحی:

- **واژه‌ها خام نگه داشته می‌شوند** (`lexer.Token`) تا expansion (`$VAR` و `*`) در لایهٔ exec و با در نظر گرفتن کوتیشن‌گذاری انجام شود — `NoExpand` flag برای کوتیشن تکی.
- **builtins مثل handler های HTTP** در یک map از توابع با امضای یکسان ثبت می‌شوند؛ به همین دلیل `echo` داخل pipeline هم درست کار می‌کند (خروجی‌اش به pipe بعدی می‌رود).
- **pipe ها واقعی‌اند**: هر دو فرمانِ `a | b` هم‌زمان اجرا می‌شوند و با `os.Pipe` به هم وصل می‌شوند — درست مثل شِل واقعی، بدون بافر کردن خروجی.

## پیش‌نیاز

- Go ≥ 1.22
- لینوکس (سیگنال‌ها و رفتار pipe روی لینوکس تست شده)
- فرمان‌های خارجی (`ls`، `tr`، `cat`، …) که برای دمو لازم می‌شوند همه در coreutils هستند

## build و run (لینوکس)

```bash
cd 02-projects/project3-advanced-gosh

# build و اجرا
go build -o gosh ./cmd/gosh
./gosh
# یا مستقیم:
go run ./cmd/gosh

# تست‌ها
go test ./...            # همهٔ لایه‌ها
go test -race ./...      # با race detector (pipeline ها goroutine دارند)
go vet ./...
```

بعد از ورود به REPL، prompt را می‌بینید:

```
gosh:~/projects$ 
```

## مثال‌های استفاده

```
gosh:~$ help
gosh:~$ echo "سلام دنیا"
gosh:~$ echo one two three | wc -w            # → 3
gosh:~$ ls *.go | wc -l
gosh:~$ echo "زنجیرهٔ شرطی" && echo "دوم اجرا شد"
gosh:~$ false && echo "این هرگز چاپ نمی‌شود"
gosh:~$ false ; echo "این همیشه چاپ می‌شود"
gosh:~$ export NAME=گوفر
gosh:~$ echo "سلام $NAME"
gosh:~$ echo 'literal $NAME — بدون expansion'
gosh:~$ echo \$NAME                          # escape: → NAME
gosh:~$ cat < input.txt
gosh:~$ sort < names.txt > sorted.txt
gosh:~$ echo "اضافه" >> log.txt
gosh:~$ echo status=$?                        # کد خروج آخرین فرمان
gosh:~$ cd /var/log
gosh:~$ cd ~
gosh:~$ alias ll="ls -la"
gosh:~$ ll
gosh:~$ history
gosh:~$ history -c
gosh:~$ sleep 30                              # Ctrl-C بزنید: فقط sleep می‌میرد!
gosh:~$ exit
```

نمونهٔ جلسهٔ واقعی:

```
gosh:~$ export MSG="در حال یادگیری"
gosh:~$ echo $MSG | tr a-z A-Z
در حال یادگیری
gosh:~$ echo done > /tmp/out.txt && cat /tmp/out.txt
done
gosh:~$ echo کد=$?
کد=0
```

## توضیح کد — نقاط کلیدی

**۱) Lexer (کوتیشن‌ها).** واژه‌خوانِ `Tokenize` کاراکتر به کاراکتر جلو می‌رود؛ داخل کوتیشن تکی همه‌چیز literal است (حتی `|`)، داخل دوتایی فقط `\"`، `\\` و `\$` escape می‌شوند و `$` برای expansion باقی می‌ماند. کامنت فقط وقتی `#` در ابتدای واژه باشد شروع می‌شود.

**۲) Parser (AST).** گرامر:

```
line     := stmt ((';'|'&&') stmt)*
stmt     := cmd ('|' cmd)*
cmd      := WORD+ redirect*
redirect := ('<'|'>'|'>>') WORD
```

هر `Statement` یک `Joiner` دارد که «شرط اجرای statement بعدی» را مشخص می‌کند (`&&` = فقط بعد از موفقیت).

**۳) Executor (pipe های واقعی):** برای `a | b`:

```go
pr, pw, _ := os.Pipe()   // pipe واقعی سیستم‌عامل
cmdA.Stdout = pw         // فرمان اول می‌نویسد
cmdB.Stdin  = pr         // فرمان دوم می‌خواند
// هر دو Start()، سپس Wait()
```

builtin ها هم به همین بستر وصل می‌شوند: تابع داخلی در goroutine اجرا می‌شود و در `pw` می‌نویسد؛ بعد از پایان، pipe را می‌بندد تا مصرف‌کننده EOF ببیند.

**۴) expansion با احترام به کوتیشن:** `expandWords` برای واژه‌های `NoExpand` (کوتیشن تکی) هیچ کاری نمی‌کند؛ بقیه اول `$VAR` می‌گیرند و بعد اگر wildcard داشتند `globIf` اجرا می‌شود.

**۵) سیگنال‌ها:**

```go
signal.Notify(sigCh, os.Interrupt)  // خودِ shell دیگر نمی‌میرد
go func() { for range sigCh { sh.Interrupt() } }() // به فرمان جاری forward می‌شود
```

`Interrupt` با mutex روی لیست فرمان‌های running کار می‌کند چون از goroutine دیگری صدا زده می‌شود.

**۶) $? و exit code:** هر pipeline کد خروجش در `LastStatus` می‌نشیند؛ `errors.As(*exec.ExitError)` کد واقعی را می‌گیرد؛ Ctrl-C → ۱۳۰ (قرارداد رایج).

## تمرین‌ها (۵+)

1. **`||`**: operator «یا» — `a || b` یعنی اگر a شکست خورد b اجرا شود (lexer + parser + Run).
2. **redirect خطای استاندارد**: `2> file` و `2>&1` (توکن جدید + اتصال `cmd.Stderr`).
3. **history با `!N`**: اجرای دوبارهٔ فرمان شماره N (`!3`) و `!!` برای آخرین.
4. **completion با Tab**: نیاز به raw terminal دارد — با `stty raw` و خواندن بایت‌به‌بایت.
5. **متغیرهای چندکلمه‌ای**: `$*` و `$@`-مانند برای alias ها با آرگومان.
6. **subshell با `()`**: `(cd /tmp && ls)` در فرایند فرزند اجرا شود بدون تغییر cwd خود shell.
7. **کارتان**: `grep pattern` به‌صورت builtin با خواندن از stdin و رنگی کردن match.
8. **تست بیشتر**: table-driven test برای `applyAlias` و pipe سه‌مرحله‌ای (`echo | tr | wc`).
