// ch09_panic.go — panic/recover: مکانیزم اضطراری، نه جریان عادی
package main

import "fmt"

// محافظت با defer+recover و ست‌کردن خروجیِ خطا در named return
func safeDiv(a, b int) (result int, err error) {
	defer func() {
		if r := recover(); r != nil {
			err = fmt.Errorf("بازیابی از panic: %v", r)
		}
	}()
	return a / b, nil // b==0 → panic: runtime divide by zero
}

// stack trace با panic چاپ می‌شود — برای دیباگ باگ واقعی عالی است
func deepCall(n int) {
	if n == 0 {
		panic("شرط ناممکن رخ داد — این یک باگ است")
	}
	deepCall(n - 1)
}

func main() {
	fmt.Println(safeDiv(10, 2))
	fmt.Println(safeDiv(1, 0)) // panic بازیابی شد به‌صورت error

	// recover فقط «در حین unwind» کار می‌کند؛ اینجا نمونهٔ بدون recover می‌کُشد:
	func() {
		defer func() {
			if r := recover(); r != nil {
				fmt.Println("گرفتیم:", r)
				// می‌توانستیم re-panic کنیم: panic(r)
			}
		}()
		deepCall(3)
	}()

	fmt.Println("برنامه همچنان زنده است — برخلاف exception، recover صریح است")
}
