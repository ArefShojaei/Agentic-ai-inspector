// درس ۱۳: defer / panic / recover — پاک‌سازی و مدیریت وضعیت‌های بحرانی
// اجرا: go run examples/13_defer_panic.go
//
// defer یک فراخوانی را «تا پایان تابع» به تأخیر می‌اندازد (LIFO).
// panic اجرای عادی را می‌شکند؛ recover در defer می‌تواند آن را بگیرد.

package main

import (
	"errors"
	"fmt"
)

// شبیه‌سازی بستن منبع (فایل/کانکشن) — defer بهترین دوست ماست
func processFile(name string) error {
	fmt.Println("باز کردن فایل:", name)
	defer fmt.Println("🔒 فایل بسته شد:", name) // حتی با panic هم اجرا می‌شود!
	defer fmt.Println("پردازش تمام شد")

	if name == "corrupt.txt" {
		panic("فایل خراب است")
	}
	fmt.Println("خواندن داده‌ها از", name)
	return nil
}

// recover فقط داخل تابع defer معنا دارد
func safeCall(f func()) (err error) {
	defer func() {
		if r := recover(); r != nil {
			// panic را تبدیل به error کن — الگوی Exception Handler (#15)
			err = fmt.Errorf("بازیابی از panic: %v", r)
		}
	}()
	f()
	return nil
}

func main() {
	// defer به ترتیب معکوس اجرا می‌شود (LIFO)
	fmt.Println("--- defer به ترتیب معکوس ---")
	processFile("data.txt")

	// panic + recover
	fmt.Println("--- panic با recover ---")
	err := safeCall(func() {
		panic(errors.New("مشکل جدی در هسته"))
	})
	fmt.Println("خطای بازیابی‌شده:", err)

	// panic بدون recover برنامه را می‌کشد — در مثال‌ها اجرا نمی‌کنیم!
	// در وب‌سرور واقعی، به‌ازای هر درخواست یک recover می‌گذاریم تا کل سرور نپرد.
	fmt.Println("برنامه همچنان زنده است — recover کار کرد")

	// defer در حلقه — حواسمان باشد: تا پایان «تابع» صبر می‌کند نه حلقه!
	fmt.Println("--- defer داخل حلقه (مراقب!) ---")
	func() {
		for i := 1; i <= 2; i++ {
			defer fmt.Println("defer شماره", i)
		}
		fmt.Println("حلقه تمام شد؛ deferها هنوز...")
	}() // اینجا همه deferها اجرا می‌شوند: 2 سپس 1
}
