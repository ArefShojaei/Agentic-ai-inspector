// درس ۱۲: مدیریت خطا — error، %w، errors.Is/As (Exception Handler #15)
// اجرا: go run examples/12_errors.go
//
// در Go خطاها «مقدار» هستند نه استثنا: هر تابع خطای خود را
// به‌عنوان آخرین مقدار برگشتی برمی‌گرداند. nil یعنی موفقیت.

package main

import (
	"errors"
	"fmt"
)

// خطای واقعی با ساختار — برای errors.As
type ValidationError struct {
	Field string
	Msg   string
}

func (e *ValidationError) Error() string {
	return fmt.Sprintf("اعتبارسنجی فیلد «%s»: %s", e.Field, e.Msg)
}

// خطاهای گزاره‌ای (sentinel) — برای errors.Is
var ErrNotFound = errors.New("مورد یافت نشد")

// لایه پایین: خطای validation می‌سازد
func validateEmail(email string) error {
	if email == "" {
		return &ValidationError{Field: "email", Msg: "الزامی است"}
	}
	if len(email) < 5 || !contains(email, '@') {
		return &ValidationError{Field: "email", Msg: "قالب نامعتبر است"}
	}
	return nil
}

func contains(s string, ch byte) bool {
	for i := 0; i < len(s); i++ {
		if s[i] == ch {
			return true
		}
	}
	return false
}

// لایه بالا: خطا را با %w «می‌پیچد» (wrap) تا زنجیره حفظ شود
func register(email string) error {
	if err := validateEmail(email); err != nil {
		return fmt.Errorf("ثبت‌نام ناموفق: %w", err)
	}
	if email == "duplicate@mini.dev" {
		return fmt.Errorf("ثبت‌نام ناموفق: %w", ErrNotFound)
	}
	return nil
}

func main() {
	// ۱) بررسی ساده nil
	if err := register("sara@mini.dev"); err == nil {
		fmt.Println("✅ ثبت‌نام موفق: sara@mini.dev")
	}

	// ۲) errors.Is — آیا خطا در «زنجیره» پیچیده، همان sentinel است؟
	err := register("duplicate@mini.dev")
	if errors.Is(err, ErrNotFound) {
		fmt.Println("بررسی errors.Is: بله، ریشه‌ی خطا ErrNotFound است")
	}

	// ۳) errors.As — بیرون کشیدن خطای ساختاری از زنجیره
	err = register("ab")
	var vErr *ValidationError
	if errors.As(err, &vErr) {
		fmt.Println("فیلد مشکل‌دار:", vErr.Field, "— پیام:", vErr.Msg)
	}

	// ۴) unwrap دستی زنجیره
	fmt.Println("پیام کامل:", err)
	fmt.Println("یک لایه باز‌شده:", errors.Unwrap(err))

	// ۵) چند بار تلاش (الگوی Retry ساده) — پایه‌ی Queue/Retry پروژه
	for attempt, email := 1, "x@"; attempt <= 3; attempt++ {
		if e := validateEmail(email); e == nil {
			break
		} else {
			fmt.Printf("تلاش %d شکست خورد: %v\n", attempt, e)
			email = "fixed@mini.dev" // تلاش بعدی با داده اصلاح‌شده
		}
	}
	fmt.Println("پس از Retry: موفق")
}
