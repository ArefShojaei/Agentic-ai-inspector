// ch07_nil.go — دام معروف nil interface در برابر typed nil
package main

import "fmt"

type MyErr struct{ Code int }

func (e *MyErr) Error() string {
	if e == nil { // متد می‌تواند روی typed-nil صدا زده شود — حتماً محافظت کن
		return "خطای nil"
	}
	return fmt.Sprintf("خطای کد %d", e.Code)
}

// ⚠️ نسخهٔ باگ‌دار: همیشه interface غیر-nil برمی‌گرداند
func buggy(fail bool) error {
	var e *MyErr // e == nil
	if fail {
		e = &MyErr{Code: 500}
	}
	return e // وقتی fail=false: interface = (type=*MyErr, value=nil) → != nil !!
}

// ✅ نسخهٔ درست: nil خالص (بدون dynamic type) برگردانده می‌شود
func correct(fail bool) error {
	if fail {
		return &MyErr{Code: 500}
	}
	return nil
}

func main() {
	fmt.Println("--- نسخهٔ باگ‌دار ---")
	err := buggy(false)
	fmt.Printf("err == nil ? %v   (type=%T)\n", err == nil, err)

	fmt.Println("--- نسخهٔ درست ---")
	err2 := correct(false)
	fmt.Printf("err == nil ? %v   (type=%T)\n", err2 == nil, err2)

	err3 := correct(true)
	fmt.Println("با شکست:", err3)

	// nil خالص: صدا زدن متد → panic؛ typed nil: متد با receiver nil می‌تواند کار کند
	var e *MyErr // nil pointer
	fmt.Println("متد روی typed-nil (ایمن چون از فیلدها استفاده نمی‌کنیم):", e.Error())
	var plain error
	fmt.Println("nil interface:", plain == nil)
}
