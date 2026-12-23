// exec_test.go — تست اجرا: expansion، glob، builtins، pipeline، redirect
package exec

import (
	"bytes"
	"context"
	"os"
	"path/filepath"
	"strings"
	"testing"
)

// run یک خط را در shell با cwd=tmp اجرا و خروجی stdout را برمی‌گرداند
func run(t *testing.T, sh *Shell, line string) (string, error) {
	t.Helper()
	var buf bytes.Buffer
	sh.Stdout = &buf
	sh.Stderr = &buf
	err := sh.Run(context.Background(), line)
	return buf.String(), err
}

func newShellIn(t *testing.T) *Shell {
	t.Helper()
	sh := New()
	sh.Cwd = t.TempDir()
	return sh
}

func TestExpandVars(t *testing.T) {
	sh := newShellIn(t)
	sh.Vars["NAME"] = "گوفر"
	sh.Vars["X"] = "42"
	sh.LastStatus = 7

	tests := []struct {
		in, want string
	}{
		{"hello $NAME", "hello گوفر"},
		{"${X}ab", "42ab"},
		{"code=$?", "code=7"},
		{"missing is '$MISSING' empty", "missing is '' empty"},
		{"$NAME$X", "گوفر42"},
		{"dollar alone $", "dollar alone $"},
		{"escaped \\$X", "escaped $X"}, // \\$ → دلار literal
	}
	for _, tt := range tests {
		if got := sh.expandVars(tt.in); got != tt.want {
			t.Errorf("expandVars(%q) = %q; want %q", tt.in, got, tt.want)
		}
	}
}

func TestGlob(t *testing.T) {
	sh := newShellIn(t)
	dir := sh.Cwd
	for _, f := range []string{"a.go", "b.go", "c.txt"} {
		os.WriteFile(filepath.Join(dir, f), []byte("x"), 0o644)
	}
	got := sh.globIf("*.go")
	if len(got) != 2 || !strings.Contains(strings.Join(got, " "), "a.go") {
		t.Errorf("glob(*.go) = %v", got)
	}
	if got := sh.globIf("*.xyz"); len(got) != 1 || got[0] != "*.xyz" {
		t.Errorf("بدون match باید خود الگو برگردد: %v", got)
	}
}

func TestBuiltins(t *testing.T) {
	sh := newShellIn(t)

	// echo
	out, _ := run(t, sh, `echo سلام دنیا`)
	if strings.TrimSpace(out) != "سلام دنیا" {
		t.Errorf("echo: %q", out)
	}

	// export + env
	run(t, sh, "export DEMO=123")
	if sh.Vars["DEMO"] != "123" {
		t.Error("export کار نکرد")
	}
	out, _ = run(t, sh, "env")
	if !strings.Contains(out, "DEMO=123") {
		t.Error("env باید DEMO را نشان بدهد")
	}

	// cd با ~
	out, err := run(t, sh, "cd /tmp")
	if err != nil || !strings.Contains(sh.Cwd, "tmp") {
		t.Errorf("cd: err=%v cwd=%s out=%s", err, sh.Cwd, out)
	}

	// pwd
	run(t, sh, "cd /")
	out, _ = run(t, sh, "pwd")
	if strings.TrimSpace(out) != "/" {
		t.Errorf("pwd: %q", out)
	}
}

func TestPipelineAndRedirect(t *testing.T) {
	sh := newShellIn(t)
	dir := sh.Cwd

	// pipeline: echo داخلی | tr خارجی
	out, err := run(t, sh, `echo hello | tr a-z A-Z`)
	if err != nil {
		t.Fatalf("pipeline: %v", err)
	}
	if !strings.Contains(out, "HELLO") {
		t.Errorf("pipeline out: %q", out)
	}

	// redirect خروجی
	if _, err := run(t, sh, `echo محتوا > f.txt`); err != nil {
		t.Fatalf("redirect: %v", err)
	}
	b, err := os.ReadFile(filepath.Join(dir, "f.txt"))
	if err != nil || !strings.Contains(string(b), "محتوا") {
		t.Fatalf("فایل redirect: %v %q", err, b)
	}

	// append
	run(t, sh, `echo خط۲ >> f.txt`)
	b, _ = os.ReadFile(filepath.Join(dir, "f.txt"))
	if strings.Count(string(b), "\n") != 2 {
		t.Errorf("append باید ۲ خط بسازد: %q", b)
	}

	// redirect ورودی
	out, err = run(t, sh, `cat < f.txt`)
	if err != nil || !strings.Contains(out, "خط۲") {
		t.Errorf("stdin redirect: %v %q", err, out)
	}
}

func TestChaining(t *testing.T) {
	sh := newShellIn(t)

	// true && echo
	out, _ := run(t, sh, `true && echo گرفتیم`)
	if !strings.Contains(out, "گرفتیم") {
		t.Errorf("true&&: %q", out)
	}

	// false && echo → نباید اجرا شود
	out, _ = run(t, sh, `false && echo نباید`)
	if strings.Contains(out, "نباید") {
		t.Errorf("false&& نباید اجرا شود: %q", out)
	}

	// ; همیشه اجرا می‌شود
	out, _ = run(t, sh, `false ; echo بعدی`)
	if !strings.Contains(out, "بعدی") {
		t.Errorf("semi: %q", out)
	}

	// exit code در $?
	sh.LastStatus = 0
	run(t, sh, "false")
	out, _ = run(t, sh, "echo code=$?")
	if !strings.Contains(out, "code=1") {
		t.Errorf("$?: %q", out)
	}
}

func TestAlias(t *testing.T) {
	sh := newShellIn(t)
	if _, err := run(t, sh, `alias salam="echo درود"`); err != nil {
		t.Fatalf("alias: %v", err)
	}
	if sh.Aliases["salam"] != "echo درود" {
		t.Fatalf("ذخیرهٔ alias: %v", sh.Aliases)
	}
	out, _ := run(t, sh, "salam جهان")
	if !strings.Contains(out, "درود جهان") {
		t.Errorf("اجرای alias: %q", out)
	}
	run(t, sh, "unalias salam")
	if _, ok := sh.Aliases["salam"]; ok {
		t.Error("unalias کار نکرد")
	}
}

func TestHistory(t *testing.T) {
	sh := newShellIn(t)
	sh.AddHistory("یک")
	sh.AddHistory("دو")
	out, _ := run(t, sh, "history")
	if !strings.Contains(out, "1  یک") || !strings.Contains(out, "2  دو") {
		t.Errorf("history: %q", out)
	}
	run(t, sh, "history -c")
	if len(sh.History) != 0 {
		t.Error("history -c باید خالی کند")
	}
}

func TestUnknownCommand(t *testing.T) {
	sh := newShellIn(t)
	// خطای اجرا داخل Run چاپ و ثبت می‌شود ولی shell زنده می‌ماند (مثل shell واقعی)
	out, _ := run(t, sh, "definitely-not-a-command-xyz --foo")
	if !strings.Contains(out, "definitely-not-a-command-xyz") {
		t.Errorf("پیام خطا باید نام فرمان را داشته باشد: %q", out)
	}
	if sh.LastStatus != 127 {
		t.Errorf("status=%d; want 127", sh.LastStatus)
	}
}

func TestCommentAndQuoting(t *testing.T) {
	sh := newShellIn(t)
	out, _ := run(t, sh, `echo 'هیچ $VAR ای' # و این کامنت است`)
	if strings.TrimSpace(out) != "هیچ $VAR ای" {
		t.Errorf("کوتیشن تکی: %q", out)
	}
	sh.Vars["V"] = "val"
	out, _ = run(t, sh, `echo "مقدار: $V"`)
	if strings.TrimSpace(out) != "مقدار: val" {
		t.Errorf("کوتیشن دوتایی با متغیر: %q", out)
	}
}
