// builtins.go — فرمان‌های داخلی: cd، echo، export، env، pwd، history، alias، exit، help
package exec

import (
	"bufio"
	"context"
	"fmt"
	"io"
	"os"
	"path/filepath"
	"sort"
	"strconv"
	"strings"
)

// builtins جدول registry فرمان‌های داخلی — مثل mux های HTTP
var builtins = map[string]builtinFunc{
	"cd":      biCD,
	"echo":    biEcho,
	"export":  biExport,
	"env":     biEnv,
	"pwd":     biPwd,
	"history": biHistory,
	"alias":   biAlias,
	"unalias": biUnalias,
	"exit":    biExit,
	"help":    biHelp,
	"true":    biTrue,
	"false":   biFalse,
}

// IsBuiltin برای تست و help
func IsBuiltin(name string) bool { _, ok := builtins[name]; return ok }

// ---- cd ---------------------------------------------------------------------

func biCD(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	target := sh.Vars["HOME"]
	if len(args) > 0 {
		target = args[0]
		if target == "~" {
			target = sh.Vars["HOME"]
		} else if strings.HasPrefix(target, "~/") {
			target = filepath.Join(sh.Vars["HOME"], target[2:])
		}
	}
	if target == "" {
		target = "/"
	}
	// مسیر نسبی نسبت به cwd فعلیِ shell
	if !filepath.IsAbs(target) {
		target = filepath.Join(sh.Cwd, target)
	}
	if err := os.Chdir(target); err != nil {
		return err
	}
	sh.Cwd = target // دستور خارجی با cmd.Dir هم همین را می‌بیند
	return nil
}

// ---- echo --------------------------------------------------------------------

func biEcho(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	newline := true
	if len(args) > 0 && args[0] == "-n" {
		newline = false
		args = args[1:]
	}
	if newline {
		fmt.Fprintln(stdout, strings.Join(args, " "))
	} else {
		fmt.Fprint(stdout, strings.Join(args, " "))
	}
	return nil
}

// ---- export -------------------------------------------------------------------

func biExport(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	if len(args) == 0 { // بدون آرگومان: لیست export ها
		keys := make([]string, 0, len(sh.Vars))
		for k := range sh.Vars {
			keys = append(keys, k)
		}
		sort.Strings(keys)
		for _, k := range keys {
			fmt.Fprintf(stdout, "export %s=%q\n", k, sh.Vars[k])
		}
		return nil
	}
	for _, a := range args {
		i := strings.IndexByte(a, '=')
		if i <= 0 {
			return fmt.Errorf("export: %q باید به شکل NAME=VALUE باشد", a)
		}
		sh.Vars[a[:i]] = a[i+1:]
	}
	return nil
}

// ---- env -----------------------------------------------------------------------

func biEnv(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	if len(args) > 1 && args[0] == "--cmd" { // امکان env --cmd X=1 prog
		// تمرینی برای خواننده؛ نسخهٔ ساده فقط چاپ می‌کند
	}
	keys := make([]string, 0, len(sh.Vars))
	for k := range sh.Vars {
		keys = append(keys, k)
	}
	sort.Strings(keys)
	for _, k := range keys {
		fmt.Fprintf(stdout, "%s=%s\n", k, sh.Vars[k])
	}
	return nil
}

// ---- pwd ------------------------------------------------------------------------

func biPwd(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	fmt.Fprintln(stdout, sh.Cwd)
	return nil
}

// ---- history ---------------------------------------------------------------------

// AddHistory یک خط به تاریخچه (که جدا از شماره‌گذاری POSIX از ۱ شروع می‌شود)
func (sh *Shell) AddHistory(line string) {
	line = strings.TrimSpace(line)
	if line == "" {
		return
	}
	sh.History = append(sh.History, line)
}

// SaveHistory ذخیره در فایل — هر خط یک فرمان
func (sh *Shell) SaveHistory(path string) error {
	var sb strings.Builder
	for _, h := range sh.History {
		sb.WriteString(h + "\n")
	}
	return os.WriteFile(path, []byte(sb.String()), 0o644)
}

// LoadHistory بازیابی (خطوط تکراری پشت‌سرهم حذف می‌شوند)
func (sh *Shell) LoadHistory(path string) error {
	f, err := os.Open(path)
	if err != nil {
		if os.IsNotExist(err) {
			return nil
		}
		return err
	}
	defer f.Close()
	sc := bufio.NewScanner(f)
	prev := ""
	for sc.Scan() {
		l := strings.TrimSpace(sc.Text())
		if l != "" && l != prev {
			sh.History = append(sh.History, l)
			prev = l
		}
	}
	return sc.Err()
}

func biHistory(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	for _, a := range args {
		if a == "-c" { // پاک‌کردن تاریخچه
			sh.History = nil
			return nil
		}
		return fmt.Errorf("history: گزینهٔ ناشناخته %q (فقط -c)", a)
	}
	for i, h := range sh.History {
		fmt.Fprintf(stdout, "%4d  %s\n", i+1, h)
	}
	return nil
}

// ---- alias ---------------------------------------------------------------------

func biAlias(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	if len(args) == 0 { // بدون آرگومان: لیست
		keys := make([]string, 0, len(sh.Aliases))
		for k := range sh.Aliases {
			keys = append(keys, k)
		}
		sort.Strings(keys)
		for _, k := range keys {
			fmt.Fprintf(stdout, "alias %s=%s\n", k, strconv.Quote(sh.Aliases[k]))
		}
		return nil
	}
	for _, a := range args {
		i := strings.IndexByte(a, '=')
		if i <= 0 {
			// alias NAME → نمایش تعریف فعلی
			if v, ok := sh.Aliases[a]; ok {
				fmt.Fprintf(stdout, "alias %s=%s\n", a, strconv.Quote(v))
			} else {
				return fmt.Errorf("alias: %q تعریف نشده است", a)
			}
			continue
		}
		name, value := a[:i], a[i+1:]
		value = strings.Trim(value, `"'`)      // کوتیشن اطراف مقدار اختیاری است
		if strings.Contains(value, name+" ") { // محافظ ساده از خود-ارجاعی
			return fmt.Errorf("alias: تعریف بازگشتی مجاز نیست")
		}
		sh.Aliases[name] = value
	}
	return nil
}

func biUnalias(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	if len(args) == 0 {
		return fmt.Errorf("unalias: نام لازم است")
	}
	for _, a := range args {
		if _, ok := sh.Aliases[a]; !ok {
			return fmt.Errorf("unalias: %q تعریف نشده است", a)
		}
		delete(sh.Aliases, a)
	}
	return nil
}

// ---- exit / help -----------------------------------------------------------------

func biExit(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	code := 0
	if len(args) > 0 {
		if n, err := strconv.Atoi(args[0]); err == nil {
			code = n
		}
	}
	sh.ShouldExit = true
	sh.LastStatus = code
	return nil
}

func biTrue(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	return nil
}

func biFalse(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	return ErrQuietFalse // خطای بی‌صدا — فقط exit code ۱
}

// ErrQuietFalse خطایی که پیام چاپ نمی‌کند (رفتار استاندارد فرمان false)
var ErrQuietFalse = fmt.Errorf("(false)")

func biHelp(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error {
	fmt.Fprint(stdout, `gosh — shell آموزشی نوشته‌شده با Go

فرمان‌های داخلی:
  cd [مسیر]        تغییر دایرکتوری (~/ هم پشتیبانی می‌شود)
  echo [-n] متن    چاپ (داخل pipeline هم کار می‌کند)
  export NAME=V    تعریف متغیر محیطی
  env              فهرست متغیرها
  pwd              مسیر جاری
  history [-c]     تاریخچهٔ فرمان‌ها
  alias [n=v]      تعریف/نمایش alias
  unalias نام      حذف alias
  exit [کد]         خروج
  help             همین راهنما

امکانات:
  pipeline:        cmd1 | cmd2 | cmd3
  redirect:        > file   >> file   < file
  زنجیره:          cmd1 && cmd2   یا   cmd1 ; cmd2
  متغیرها:         $NAME  ${NAME}  $?
  glob:            *.go  ?abc
  کوتیشن:          'literal'  "با $VAR"  \ escape
`)
	return nil
}
