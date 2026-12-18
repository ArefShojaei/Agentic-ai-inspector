// Validator (#134): اعتبارسنجی قانون‌محور با errors bag فارسی.
package core

import (
	"fmt"
	"strings"
)

// FieldErrors: کیسه‌ی خطاها — نام فیلد → پیام‌ها
type FieldErrors map[string][]string

func (fe FieldErrors) Add(field, msg string) { fe[field] = append(fe[field], msg) }
func (fe FieldErrors) Any() bool             { return len(fe) > 0 }
func (fe FieldErrors) String() string {
	var b strings.Builder
	for f, msgs := range fe {
		fmt.Fprintf(&b, "  • %s: %s\n", f, strings.Join(msgs, "؛ "))
	}
	return b.String()
}

// Rule: قانون = فیلد + بررسی
type Rule struct {
	Field string
	Check func(value string) (string, bool)
}

// Validator: اجرای قوانین روی بدنه‌ی درخواست
type Validator struct{ rules []Rule }

func NewValidator() *Validator { return &Validator{} }

func (v *Validator) Rule(field string, check func(string) (string, bool)) {
	v.rules = append(v.rules, Rule{field, check})
}

// Validate: بدنه را بررسی می‌کند؛ خطاها برمی‌گردد (خالی = معتبر)
func (v *Validator) Validate(body map[string]any) FieldErrors {
	errs := FieldErrors{}
	for _, r := range v.rules {
		raw, _ := body[r.Field].(string)
		if msg, ok := r.Check(raw); !ok {
			errs.Add(r.Field, msg)
		}
	}
	return errs
}

// --- قوانین سازگار (composable) ---

func Required(msg string) func(string) (string, bool) {
	return func(val string) (string, bool) {
		if strings.TrimSpace(val) == "" {
			return msg, false
		}
		return "", true
	}
}

func MinLen(n int) func(string) (string, bool) {
	return func(val string) (string, bool) {
		if len([]rune(strings.TrimSpace(val))) < n {
			return fmt.Sprintf("حداقل %d نویسه لازم است", n), false
		}
		return "", true
	}
}

func MaxLen(n int) func(string) (string, bool) {
	return func(val string) (string, bool) {
		if len([]rune(val)) > n {
			return fmt.Sprintf("حداکثر %d نویسه مجاز است", n), false
		}
		return "", true
	}
}

func IsEmail() func(string) (string, bool) {
	return func(val string) (string, bool) {
		if !strings.Contains(val, "@") || len(val) < 5 || strings.HasPrefix(val, "@") || strings.HasSuffix(val, "@") {
			return "قالب ایمیل نامعتبر است", false
		}
		return "", true
	}
}
