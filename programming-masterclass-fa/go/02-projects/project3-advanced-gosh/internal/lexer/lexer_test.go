// lexer_test.go — تست tokenizer با table-driven cases
package lexer

import (
	"reflect"
	"testing"
)

// kinds برای مقایسهٔ کوتاه‌تر در تست
func kinds(toks []Token) []Kind {
	out := make([]Kind, len(toks))
	for i, t := range toks {
		out[i] = t.Kind
	}
	return out
}

func texts(toks []Token) []string {
	out := make([]string, 0, len(toks))
	for _, t := range toks {
		if t.Kind == Word {
			out = append(out, t.Text)
		}
	}
	return out
}

func TestTokenize(t *testing.T) {
	tests := []struct {
		name    string
		input   string
		wantK   []Kind
		wantW   []string
		wantErr bool
	}{
		{"simple", `ls -la`, []Kind{Word, Word, EOI}, []string{"ls", "-la"}, false},
		{"pipeline", `a | b`, []Kind{Word, Pipe, Word, EOI}, []string{"a", "b"}, false},
		{"chain", `a && b`, []Kind{Word, And, Word, EOI}, []string{"a", "b"}, false},
		{"semi", `a ; b`, []Kind{Word, Semi, Word, EOI}, []string{"a", "b"}, false},
		{"redirs", `out > f.txt err >> l.txt in < d`,
			[]Kind{Word, RedirOut, Word, Word, RedirAppend, Word, Word, RedirIn, Word, EOI},
			[]string{"out", "f.txt", "err", "l.txt", "in", "d"}, false},
		{"single quotes", `echo 'two words'`, []Kind{Word, Word, EOI}, []string{"echo", "two words"}, false},
		{"double quotes", `echo "a b"`, []Kind{Word, Word, EOI}, []string{"echo", "a b"}, false},
		{"mixed quotes", `echo "a 'b' c"`, []Kind{Word, Word, EOI}, []string{"echo", "a 'b' c"}, false},
		{"var in dquotes", `echo "$HOME/x"`, []Kind{Word, Word, EOI}, []string{"echo", "$HOME/x"}, false},
		{"var literal in squotes", `echo '$HOME'`, []Kind{Word, Word, EOI}, []string{"echo", "$HOME"}, false},
		{"escape", `echo a\ b`, []Kind{Word, Word, EOI}, []string{"echo", "a b"}, false},
		{"escape quote", `echo \"x\"`, []Kind{Word, Word, EOI}, []string{"echo", `"x"`}, false},
		{"braced var", `cat ${HOME}/f`, []Kind{Word, Word, EOI}, []string{"cat", "${HOME}/f"}, false},
		{"comment", `ls # این کامنت است`, []Kind{Word, EOI}, []string{"ls"}, false},
		{"empty", ``, []Kind{EOI}, nil, false},
		{"spaces only", `   `, []Kind{EOI}, nil, false},
		{"unterminated single", `echo 'abc`, nil, nil, true},
		{"unterminated double", `echo "abc`, nil, nil, true},
		{"lone amp", `a & b`, nil, nil, true},
		{"append operator", `x >>y`, []Kind{Word, RedirAppend, Word, EOI}, []string{"x", "y"}, false},
	}
	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			toks, err := Tokenize(tt.input)
			if tt.wantErr {
				if err == nil {
					t.Fatalf("Tokenize(%q) خطا می‌خواست؛ توکن‌ها: %+v", tt.input, toks)
				}
				return
			}
			if err != nil {
				t.Fatalf("Tokenize(%q): %v", tt.input, err)
			}
			if !reflect.DeepEqual(kinds(toks), tt.wantK) {
				t.Errorf("kinds = %v; want %v", kinds(toks), tt.wantK)
			}
			if len(tt.wantW) > 0 && !reflect.DeepEqual(texts(toks), tt.wantW) {
				t.Errorf("words = %q; want %q", texts(toks), tt.wantW)
			}
		})
	}
}

// TestNoExpandFlag کوتیشن تکی باید NoExpand بگذارد
func TestNoExpandFlag(t *testing.T) {
	toks, err := Tokenize(`echo '$x' "$y" plain`)
	if err != nil {
		t.Fatal(err)
	}
	wantFlags := []bool{false, true, false, false}
	for i, want := range wantFlags {
		if toks[i].NoExpand != want {
			t.Errorf("tok[%d].NoExpand = %v; want %v", i, toks[i].NoExpand, want)
		}
	}
}
