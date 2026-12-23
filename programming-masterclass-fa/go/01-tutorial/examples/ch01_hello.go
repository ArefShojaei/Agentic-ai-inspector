// ch01_hello.go — اولین برنامه؛ اجرای: go run ch01_hello.go
package main // برای executable، package باید main باشد

import "fmt" // fmt = فرمت‌بندی ورودی/خروجی استاندارد

// main نقطهٔ ورود برنامه است — بدون پارامتر و خروجی
func main() {
	fmt.Println("سلام، دنیا!") // خروجی با newline
	fmt.Print("بدون خط جدید ")
	fmt.Println("ادهمهٔ همان خط")              // اتصال به خط قبل
	fmt.Printf("قالب: %s عدد: %d\n", "Go", 42) // Printf مثل C اما type-safe در compile
}
