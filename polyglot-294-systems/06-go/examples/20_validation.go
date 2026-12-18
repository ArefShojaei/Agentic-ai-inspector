// درس ۲۰: Data Validation (#134) — قانون‌محور با پیام خطای فارسی
// اجرا: go run examples/20_validation.go
//
// اعتبارسنجی = جدول قوانین هر فیلد + اجرای آن‌ها + کیسه خطاها (errors bag).

package main

import (
	"fmt"
	"strings"
)

// FieldErrors: نام فیلد → پیام‌ها (errors bag)
type FieldErrors map[string][]string

func (fe FieldErrors) Add(field, msg string) { fe[field] = append(fe[field], msg) }
func (fe FieldErrors) Has(field string) bool { return len(fe[field]) > 0 }
func (fe FieldErrors) Any() bool             { return len(fe) > 0 }
func (fe FieldErrors) String() string {
	var b strings.Builder
	for f, msgs := range fe {
		fmt.Fprintf(&b, "  • %s: %s\n", f, strings.Join(msgs, "؛ "))
	}
	return b.String()
}

// Rule: یک قانون = نام فیلد + تابع بررسی که پیام خطا برمی‌گرداند
type Rule struct {
	Field string
	Check func(value string) (string, bool) // (پیام خطا، درست؟)
}

// Validator: قوانین را اجرا می‌کند
type Validator struct{ rules []Rule }

func (v *Validator) Add(field string, check func(string) (string, bool)) {
	v.rules = append(v.rules, Rule{field, check})
}

func (v *Validator) Validate(data map[string]string) FieldErrors {
	errs := FieldErrors{}
	for _, r := range v.rules {
		if msg, ok := r.Check(data[r.Field]); !ok {
			errs.Add(r.Field, msg)
		}
	}
	return errs
}

// --- قوانین آماده (composable) ---

func Required(msg string) func(string) (string, bool) {
	return func(v string) (string, bool) {
		if strings.TrimSpace(v) == "" {
			return msg, false
		}
		return "", true
	}
}

func MinLen(n int) func(string) (string, bool) {
	return func(v string) (string, bool) {
		if len(strings.TrimSpace(v)) < n {
			return fmt.Sprintf("حداقل %d نویسه لازم است", n), false
		}
		return "", true
	}
}

func Email() func(string) (string, bool) {
	return func(v string) (string, bool) {
		if !strings.Contains(v, "@") || len(v) < 5 {
			return "قالب ایمیل نامعتبر است", false
		}
		return "", true
	}
}

func main() {
	// ثبت‌نام: name الزامی؛ email الزامی و معتبر؛ password حداقل ۶ نویسه
	validator := &Validator{}
	validator.Add("name", Required("نام الزامی است"))
	validator.Add("email", Required("ایمیل الزامی است"))
	validator.Add("email", Email())
	validator.Add("password", Required("گذرواژه الزامی است"))
	validator.Add("password", MinLen(6))

	bad := map[string]string{
		"name":     "",
		"email":    "ab",
		"password": "12",
	}
	errs := validator.Validate(bad)
	fmt.Println("— داده نامعتبر → 422 —")
	fmt.Print(errs)

	good := map[string]string{
		"name":     "سارا",
		"email":    "sara@mini.dev",
		"password": "secret123",
	}
	if errs := validator.Validate(good); !errs.Any() {
		fmt.Println("— داده معتبر → 200 (ثبت‌نام انجام شد) —")
	} else {
		fmt.Print(errs)
	}
}
