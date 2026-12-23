// Package exec — اجرای AST: expansion، glob، pipeline با pipe واقعی، builtins
package exec

import (
	"context"
	"errors"
	"fmt"
	"io"
	"os"
	"os/exec"
	"path/filepath"
	"strconv"
	"strings"
	"sync"

	"gosh/internal/lexer"
	"gosh/internal/parser"
)

// Shell وضعیت کل shell: متغیرها، alias ها، تاریخچه و directory
// هر فرمان با pointer به همین state اجرا می‌شود — مثل یک shell واقعی
type Shell struct {
	mu      sync.Mutex // دسترسی هم‌گام (سیگنال‌handler از goroutine دیگری می‌آید)
	Vars    map[string]string
	Aliases map[string]string
	History []string

	Cwd        string
	LastStatus int  // $?
	ShouldExit bool // بعد از exit

	// فرمان‌های خارجیِ در حال اجرا — برای forward کردن SIGINT به بچه‌ها
	running []*exec.Cmd

	Stdin  io.Reader
	Stdout io.Writer
	Stderr io.Writer
}

// New یک shell با به‌ارث‌بردن env والد و cwd فعلی می‌سازد
func New() *Shell {
	sh := &Shell{
		Vars:    make(map[string]string),
		Aliases: make(map[string]string),
		Stdin:   os.Stdin,
		Stdout:  os.Stdout,
		Stderr:  os.Stderr,
	}
	for _, kv := range os.Environ() {
		if i := strings.IndexByte(kv, '='); i > 0 {
			sh.Vars[kv[:i]] = kv[i+1:]
		}
	}
	if cwd, err := os.Getwd(); err == nil {
		sh.Cwd = cwd
	} else {
		sh.Cwd = "/"
	}
	return sh
}

// Run یک خط کامل را اجرا می‌کند: tokenize → parse → expand → run
// خطاهای syntax و اجرا به caller برمی‌گردند ولی exit status در LastStatus می‌ماند
func (sh *Shell) Run(ctx context.Context, line string) error {
	toks, err := lexer.Tokenize(line)
	if err != nil {
		return err
	}
	ast, err := parser.Parse(toks)
	if err != nil {
		return err
	}

	// Joiner روی statement «قبلی» ذخیره می‌شود و شرط اجرای «فعلی» را می‌سازد
	prevJoiner := ""
	for _, st := range ast.Statements {
		skip := prevJoiner == "&&" && sh.LastStatus != 0
		prevJoiner = st.Joiner
		if skip {
			continue // فرمان قبلی شکست خورد و «&&» بود
		}
		status, runErr := sh.runPipeline(ctx, st.Pipe)
		sh.mu.Lock()
		sh.LastStatus = status
		sh.mu.Unlock()
		// پیام خودِ فرمان‌ها (ls و…) به stderr شان رفته؛ ما فقط خطای استارت/context را می‌گوییم
		var ee *exec.ExitError
		if runErr != nil && !errors.Is(runErr, ErrQuietFalse) && !errors.As(runErr, &ee) {
			fmt.Fprintf(sh.Stderr, "gosh: %v\n", runErr)
		}
	}
	return nil
}

// ---- pipeline ---------------------------------------------------------------

// builtinFunc امضای یک‌دست فرمان داخلی — به shell دسترسی دارد (cd، export و…)
type builtinFunc func(sh *Shell, ctx context.Context, args []string, stdin io.Reader, stdout, stderr io.Writer) error

// runner یک فرمان آمادهٔ اجرا در pipeline (داخلی یا خارجی)
type runner struct {
	argv      []string
	redirects []parser.Redirect
	builtin   builtinFunc // nil = فرمان خارجی
}

// runPipeline زنجیرهٔ `a | b | c` را با os.Pipe واقعی اجرا می‌کند
func (sh *Shell) runPipeline(ctx context.Context, pl *parser.Pipeline) (int, error) {
	if len(pl.Cmds) == 0 {
		return 0, nil
	}

	// ۱) expansion: $VAR و glob روی واژه‌های خام + جایگزینی alias
	runners := make([]*runner, 0, len(pl.Cmds))
	for _, c := range pl.Cmds {
		argv, err := sh.expandWords(c.Words)
		if err != nil {
			return 1, err
		}
		if len(argv) == 0 {
			continue
		}
		argv = sh.applyAlias(argv)
		r := &runner{argv: argv, redirects: c.Redirects}
		if fn, ok := builtins[argv[0]]; ok {
			r.builtin = fn
		}
		runners = append(runners, r)
	}
	if len(runners) == 0 {
		return 0, nil
	}

	// ۲) سیم‌کشی stdio ها
	var cleanups []io.Closer
	defer func() {
		for _, c := range cleanups {
			c.Close()
		}
		sh.clearRunning()
	}()

	var prevReader io.Reader
	wg := &sync.WaitGroup{}
	status := 0
	var statusMu sync.Mutex
	var firstErr error

	for i, r := range runners {
		isLast := i == len(runners)-1

		// stdin این مرحله: خروجی مرحلهٔ قبل، یا redirect، یا stdio خود shell
		var stdin io.Reader = sh.Stdin
		if prevReader != nil {
			stdin = prevReader
		} else if f, ok := sh.findRedirect(r.redirects, lexer.RedirIn); ok {
			fh, err := os.Open(sh.resolvePath(f.Path))
			if err != nil {
				return 1, fmt.Errorf("%s: %w", f.Path, err)
			}
			cleanups = append(cleanups, fh)
			stdin = fh
		}

		// stdout این مرحله: pipe به مرحلهٔ بعد، یا redirect، یا stdio خود shell
		var stdout io.Writer = sh.Stdout
		if !isLast {
			pr, pw, err := os.Pipe()
			if err != nil {
				return 1, err
			}
			cleanups = append(cleanups, pr)
			stdout = pw
			if r.builtin != nil {
				// builtin در goroutine می‌نویسد — بعد از پایان خودش pipe را می‌بندد
				cleanups = append(cleanups, pw)
			}
			prevReader = pr
		} else if f, ok := sh.findRedirect(r.redirects, lexer.RedirOut, lexer.RedirAppend); ok {
			flags := os.O_WRONLY | os.O_CREATE | os.O_TRUNC
			if f.Kind == lexer.RedirAppend {
				flags = os.O_WRONLY | os.O_CREATE | os.O_APPEND
			}
			fh, err := os.OpenFile(sh.resolvePath(f.Path), flags, 0o644)
			if err != nil {
				return 1, fmt.Errorf("%s: %w", f.Path, err)
			}
			cleanups = append(cleanups, fh)
			stdout = fh
		}

		// ۳) اجرا
		if r.builtin != nil {
			fn, argv := r.builtin, r.argv
			wg.Add(1)
			go func() {
				defer wg.Done()
				if err := fn(sh, ctx, argv[1:], stdin, stdout, sh.Stderr); err != nil {
					statusMu.Lock()
					if firstErr == nil {
						firstErr = err
					}
					status = 1
					statusMu.Unlock()
					if !errors.Is(err, ErrQuietFalse) { // false: ساکت، فقط کد خروج
						fmt.Fprintf(sh.Stderr, "gosh: %v\n", err)
					}
				}
				// اگر writer ما pipe بود، EOF برای مصرف‌کننده بفرست
				if pw, ok := stdout.(*os.File); ok && !isLast {
					pw.Close()
				}
			}()
			// اجرا داخلی در pipeline: ادامه بده
		} else {
			cmd := exec.CommandContext(ctx, r.argv[0], r.argv[1:]...)
			cmd.Dir = sh.Cwd
			cmd.Env = sh.environ()
			cmd.Stdin = stdin
			cmd.Stdout = stdout
			cmd.Stderr = sh.Stderr
			sh.mu.Lock()
			sh.running = append(sh.running, cmd)
			sh.mu.Unlock()
			if err := cmd.Start(); err != nil {
				return 127, fmt.Errorf("%s: %w", r.argv[0], err)
			}
			wg.Add(1)
			go func(c *exec.Cmd) {
				defer wg.Done()
				err := c.Wait()
				if err != nil {
					statusMu.Lock()
					if ee, ok := err.(*exec.ExitError); ok {
						status = ee.ExitCode()
					} else {
						status = 127
					}
					if firstErr == nil {
						firstErr = err
					}
					statusMu.Unlock()
				}
				if pw, ok := stdout.(*os.File); ok && !isLast {
					pw.Close()
				}
			}(cmd)
		}
	}

	wg.Wait()
	sh.clearRunning()
	if ctx.Err() != nil {
		return 130, nil // خروج با Ctrl-C
	}
	return status, firstErr
}

func (sh *Shell) clearRunning() {
	sh.mu.Lock()
	sh.running = nil
	sh.mu.Unlock()
}

// Interrupt سیگنال SIGINT را به فرمان‌های جاری فوروارد می‌کند — خودِ shell زنده می‌ماند
func (sh *Shell) Interrupt() {
	sh.mu.Lock()
	defer sh.mu.Unlock()
	for _, c := range sh.running {
		if c.Process != nil {
			_ = c.Process.Signal(os.Interrupt)
		}
	}
}

// findRedirect اولین redirect از kinds داده‌شده
func (sh *Shell) findRedirect(redirs []parser.Redirect, kinds ...lexer.Kind) (parser.Redirect, bool) {
	for _, d := range redirs {
		for _, k := range kinds {
			if d.Kind == k {
				return d, true
			}
		}
	}
	return parser.Redirect{}, false
}

// ---- expansion --------------------------------------------------------------

// expandWords واژه‌های خام را به argv نهایی می‌رساند: $VAR، $?، glob
func (sh *Shell) expandWords(words []lexer.Token) ([]string, error) {
	out := []string{}
	for _, w := range words {
		if w.NoExpand { // کوتیشن تکی: هیچ تغییری نه $ نه *
			out = append(out, w.Text)
			continue
		}
		expanded := sh.expandVars(w.Text)
		out = append(out, sh.globIf(expanded)...)
	}
	return out, nil
}

// expandVars جایگزینی $VAR، ${VAR} و $?
func (sh *Shell) expandVars(s string) string {
	var sb strings.Builder
	rs := []rune(s)
	for i := 0; i < len(rs); i++ {
		// escape دلخواه \$ → علامت دلار literal (بدون expansion)
		if rs[i] == '\\' && i+1 < len(rs) && rs[i+1] == '$' {
			sb.WriteRune('$')
			i++
			continue
		}
		if rs[i] != '$' || i+1 >= len(rs) {
			sb.WriteRune(rs[i])
			continue
		}
		rest := rs[i+1:]

		// $? — کد خروج آخرین فرمان
		if rest[0] == '?' {
			sb.WriteString(strconv.Itoa(sh.LastStatus))
			i++
			continue
		}

		var name string
		j := 0
		if rest[0] == '{' { // فرم ${NAME}
			for j = 1; j < len(rest) && rest[j] != '}'; j++ {
			}
			if j >= len(rest) { // بدون بستن } → literal
				sb.WriteRune('$')
				continue
			}
			name = string(rest[1:j])
			i += j + 1
		} else { // فرم $NAME تا آخرین نویسهٔ نام
			for j = 0; j < len(rest) && isNameRune(rest[j]); j++ {
			}
			if j == 0 { // $ تنها → literal
				sb.WriteRune('$')
				continue
			}
			name = string(rest[:j])
			i += j
		}
		// متغیر تعریف‌نشده → خالی (رفتار POSIX)
		if v, ok := sh.Vars[name]; ok {
			sb.WriteString(v)
		}
	}
	return sb.String()
}

func isNameRune(r rune) bool {
	return r == '_' || (r >= 'a' && r <= 'z') || (r >= 'A' && r <= 'Z') || (r >= '0' && r <= '9')
}

// globIf اگر واژه wildcard دارد و فایل منطبق هست، فهرست فایل‌ها را می‌دهد
// الگوی نسبی نسبت به cwdِ shell حل می‌شود (نه cwd فرایند تست!)
func (sh *Shell) globIf(s string) []string {
	if !strings.ContainsAny(s, "*?") || strings.HasPrefix(s, "-") {
		return []string{s}
	}
	pattern := s
	abs := false
	if !filepath.IsAbs(pattern) {
		pattern = filepath.Join(sh.Cwd, pattern)
		abs = false
	} else {
		abs = true
	}
	matches, err := filepath.Glob(pattern)
	if err != nil || len(matches) == 0 {
		return []string{s} // مثل bash: بدون match خودِ واژه می‌ماند
	}
	if abs {
		return matches
	}
	out := make([]string, len(matches))
	for i, m := range matches { // نام‌ها را دوباره نسبی کن تا argv تمیز بماند
		rel, err := filepath.Rel(sh.Cwd, m)
		if err != nil {
			rel = m
		}
		out[i] = rel
	}
	return out
}

// applyAlias جایگزینی alias در اولین واژه (یک سطح — بازگشتی نیست تا loop نسازیم)
func (sh *Shell) applyAlias(argv []string) []string {
	if len(argv) == 0 {
		return argv
	}
	repl, ok := sh.Aliases[argv[0]]
	if !ok {
		return argv
	}
	parts := strings.Fields(repl)
	return append(parts, argv[1:]...)
}

// resolvePath مسیر نسبی را نسبت به cwdِ shell کامل می‌کند؛ مطلق دست‌نخورده
func (sh *Shell) resolvePath(p string) string {
	if filepath.IsAbs(p) {
		return p
	}
	return filepath.Join(sh.Cwd, p)
}

// environ ساخت KEY=VALUE برای exec.Cmd.Env از متغیرهای shell
func (sh *Shell) environ() []string {
	env := make([]string, 0, len(sh.Vars))
	for k, v := range sh.Vars {
		env = append(env, k+"="+v)
	}
	return env
}
