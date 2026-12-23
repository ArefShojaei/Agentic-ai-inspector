// Package lexer — tokenizer خط فرمان: کوتیشن‌ها، escape، عملگرها
// توکن‌ها: WORD | PIPE | AND(&&) | SEMI(;) | REDIR(< > >>) | EOI
package lexer

import (
	"fmt"
	"strings"
)

// Kind نوع توکن است
type Kind int

const (
	Word        Kind = iota // واژه (بعداً $VAR و glob رویش اجرا می‌شود)
	Pipe                    // |
	And                     // &&
	Semi                    // ;
	RedirIn                 // <
	RedirOut                // >
	RedirAppend             // >>
	EOI                     // پایان ورودی
)

// Token یک توکن کامل
type Token struct {
	Kind Kind
	Text string // متن واژه (بدون کوتیشن‌ها)
	// NoExpand=true یعنی واژه داخل کوتیشنِ تکی بود → $ و * معنای literal می‌گیرند
	NoExpand bool
}

// Tokenize کل خط را به توکن تبدیل می‌کند — خروجی همیشه با EOI تمام می‌شود
func Tokenize(line string) ([]Token, error) {
	var toks []Token
	rs := []rune(line)
	i := 0
	wordStart := true // آیا در ابتدای واژهٔ تازه هستیم؟ (برای تشخیص comment)

	for i < len(rs) {
		// فضای سفید
		if rs[i] == ' ' || rs[i] == '\t' {
			i++
			wordStart = true
			continue
		}

		// comment: از # تا آخر خط — فقط وقتی # ابتدای واژهٔ تازه باشد
		if rs[i] == '#' && wordStart {
			break
		}
		wordStart = false

		// عملگرهای تک/دو کاراکتری
		switch rs[i] {
		case '|':
			toks = append(toks, Token{Kind: Pipe})
			i++
			continue
		case ';':
			toks = append(toks, Token{Kind: Semi})
			i++
			continue
		case '<':
			toks = append(toks, Token{Kind: RedirIn})
			i++
			continue
		case '>':
			if i+1 < len(rs) && rs[i+1] == '>' {
				toks = append(toks, Token{Kind: RedirAppend})
				i += 2
			} else {
				toks = append(toks, Token{Kind: RedirOut})
				i++
			}
			continue
		case '&':
			if i+1 < len(rs) && rs[i+1] == '&' {
				toks = append(toks, Token{Kind: And})
				i += 2
				continue
			}
			return nil, fmt.Errorf("کاراکتر «&» تنها مجاز نیست (فقط «&&»)")
		}

		// واژه: تا فاصله/عملگر بعدی؛ کوتیشن و escape داخلش
		var sb strings.Builder
		noExpand := false
		for i < len(rs) && rs[i] != ' ' && rs[i] != '\t' &&
			rs[i] != '|' && rs[i] != ';' && rs[i] != '<' && rs[i] != '>' && rs[i] != '&' {
			switch rs[i] {
			case '\'': // کوتیشن تکی: کاملاً literal تا کوتیشن بعدی
				noExpand = true
				i++
				for i < len(rs) && rs[i] != '\'' {
					sb.WriteRune(rs[i])
					i++
				}
				if i >= len(rs) {
					return nil, fmt.Errorf("کوتیشن تکی بسته نشده")
				}
				i++ // کوتیشن پایانی
			case '"': // کوتیشن دوتایی: $ و escape فعال
				i++
				for i < len(rs) && rs[i] != '"' {
					if rs[i] == '\\' && i+1 < len(rs) && (rs[i+1] == '"' || rs[i+1] == '\\' || rs[i+1] == '$') {
						i++ // فقط این سه کاراکتر در دوتایی escape می‌شوند
					}
					sb.WriteRune(rs[i])
					i++
				}
				if i >= len(rs) {
					return nil, fmt.Errorf("کوتیشن دوتایی بسته نشده")
				}
				i++
			case '\\': // escape خام بیرون از کوتیشن: هر کاراکتر بعدی
				i++
				if i < len(rs) {
					if rs[i] == '$' {
						sb.WriteString(`\$`) // \$ را حفظ کن تا expandVars آن را literal ببیند
					} else {
						sb.WriteRune(rs[i])
					}
					i++
				}
			default:
				sb.WriteRune(rs[i])
				i++
			}
		}
		if sb.Len() == 0 && !noExpand {
			continue // واژهٔ خالی (مثلاً فقط escape گم‌شده) را نپذیر
		}
		toks = append(toks, Token{Kind: Word, Text: sb.String(), NoExpand: noExpand})
		wordStart = true
	}

	return append(toks, Token{Kind: EOI}), nil
}

func isOp(k Kind) bool {
	return k != Word
}
