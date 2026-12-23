// ch01_program.go — ساختار برنامه، چند تابع و نمایش زنجیرهٔ فراخوانی
package main

import (
	"fmt"
	"strings" // ابزار رشته: Contains، Split، Title و…
)

// تابع کمکی با دو ورودی و یک خروجی — نام‌ها قبل از نوع می‌آیند (برعکس Java)
func greet(name string, punct string) string {
	if name == "" {
		name = "غریبه" // مقدار پیش‌فرض دستی — Go پارامتر پیش‌فرض ندارد
	}
	return "سلام " + strings.ToUpper(name[:1]) + name[1:] + punct // برش رشته (byte-based)
}

// چند خروجی — امضای محبوب Go: (نتیجه, خطا)
func splitName(full string) (first, last string) {
	parts := strings.SplitN(full, " ", 2) // حداکثر ۲ قسمت
	if len(parts) == 2 {
		return parts[0], parts[1]
	}
	return parts[0], ""
}

func main() {
	fmt.Println(greet("go", "!"))
	first, last := splitName("راستی گوفر")
	fmt.Printf("first=%q last=%q\n", first, last)

	// ساختار یک فایل Go: package / import / func — همین!
	// capitalization → خروجی fmt.Sprintf یک رشتهٔ فرمت‌شده است (S = String)
	msg := fmt.Sprintf("%d گوروتین آماده", 3)
	fmt.Println(strings.Count(msg, " "), "کلمه در پیام")
}
