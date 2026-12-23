// parser_test.go — تست ساخت AST
package parser

import (
	"testing"

	"gosh/internal/lexer"
)

func mustTokens(t *testing.T, line string) []lexer.Token {
	t.Helper()
	toks, err := lexer.Tokenize(line)
	if err != nil {
		t.Fatalf("tokenize: %v", err)
	}
	return toks
}

func TestParseStructure(t *testing.T) {
	tests := []struct {
		name    string
		input   string
		stmts   int   // تعداد statement ها
		pipes   []int // تعداد فرمان در هر pipeline
		joiners []string
	}{
		{"single", "ls", 1, []int{1}, []string{""}},
		{"pipeline3", "a | b | c", 1, []int{3}, []string{""}},
		{"and", "a && b", 2, []int{1, 1}, []string{"&&", ""}},
		{"semi", "a ; b", 2, []int{1, 1}, []string{";", ""}},
		{"mixed", "a | b ; c && d", 3, []int{2, 1, 1}, []string{";", "&&", ""}},
	}
	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			ast, err := Parse(mustTokens(t, tt.input))
			if err != nil {
				t.Fatalf("parse: %v", err)
			}
			if len(ast.Statements) != tt.stmts {
				t.Fatalf("statements=%d; want %d", len(ast.Statements), tt.stmts)
			}
			for i, wantLen := range tt.pipes {
				if got := len(ast.Statements[i].Pipe.Cmds); got != wantLen {
					t.Errorf("stmt[%d] cmds=%d; want %d", i, got, wantLen)
				}
			}
			for i, wantJ := range tt.joiners {
				if ast.Statements[i].Joiner != wantJ {
					t.Errorf("stmt[%d].Joiner=%q; want %q", i, ast.Statements[i].Joiner, wantJ)
				}
			}
		})
	}
}

func TestParseRedirects(t *testing.T) {
	ast, err := Parse(mustTokens(t, `sort < in.txt > out.txt 2>> log.txt`))
	if err != nil {
		t.Fatal(err)
	}
	cmd := ast.Statements[0].Pipe.Cmds[0]
	if len(cmd.Redirects) != 3 {
		t.Fatalf("redirects=%d; want 3", len(cmd.Redirects))
	}
	if cmd.Redirects[0].Kind != lexer.RedirIn || cmd.Redirects[0].Path != "in.txt" {
		t.Errorf("r0=%+v", cmd.Redirects[0])
	}
	if cmd.Redirects[1].Kind != lexer.RedirOut || cmd.Redirects[1].Path != "out.txt" {
		t.Errorf("r1=%+v", cmd.Redirects[1])
	}
	if cmd.Redirects[2].Kind != lexer.RedirAppend || cmd.Redirects[2].Path != "log.txt" {
		t.Errorf("r2=%+v", cmd.Redirects[2])
	}
}

func TestParseErrors(t *testing.T) {
	for _, in := range []string{
		"a |",  // بعد از | چیزی نیست
		"a &&", // بعد از && چیزی نیست
		"a > ", // مسیر فایل بعد از > نیست
	} {
		if _, err := Parse(mustTokens(t, in)); err == nil {
			t.Errorf("Parse(%q) باید خطا بدهد", in)
		}
	}
}
