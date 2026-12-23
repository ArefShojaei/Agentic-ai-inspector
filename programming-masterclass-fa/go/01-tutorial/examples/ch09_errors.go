// ch09_errors.go — sentinel، custom type، wrapping و errors.Is/As
package main

import (
	"errors"
	"fmt"
)

// خطای sentinel — یک مقدار global قابل مقایسه
var ErrNotFound = errors.New("رکورد یافت نشد")

// خطای ساختاری — داده همراه پیام
type ValidationError struct {
	Field, Reason string
}

func (e *ValidationError) Error() string {
	return fmt.Sprintf("اعتبارسنجی %s: %s", e.Field, e.Reason)
}

func findUser(id int) (string, error) {
	if id <= 0 {
		return "", ErrNotFound
	}
	return fmt.Sprintf("user-%d", id), nil
}

func validateUser(name string, age int) error {
	if name == "" {
		return &ValidationError{Field: "name", Reason: "خالی است"}
	}
	if age < 0 || age > 150 {
		return &ValidationError{Field: "age", Reason: "خارج از بازه"}
	}
	return nil
}

// زنجیره: خطای پایین را با context پیچ می‌کنیم — %w نه %v
func loadUser(id int) (string, error) {
	name, err := findUser(id)
	if err != nil {
		return "", fmt.Errorf("loadUser(%d): %w", id, err)
	}
	return name, nil
}

func main() {
	// errors.Is — همان خطا یا در زنجیرهٔ wrap است؟
	if _, err := loadUser(-1); err != nil {
		fmt.Println("Is ErrNotFound:", errors.Is(err, ErrNotFound))
	}

	// errors.As — استخراج نوع ساختاری از زنجیره
	err := validateUser("", 30)
	var ve *ValidationError
	if errors.As(err, &ve) {
		fmt.Printf("فیلد مشکل‌دار: %s — دلیل: %s\n", ve.Field, ve.Reason)
	}

	// Unwrap دستی زنجیره
	wrapped := fmt.Errorf("لایهٔ بیرونی: %w", ErrNotFound)
	fmt.Println("unwrapped:", errors.Unwrap(wrapped))
}
