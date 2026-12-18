// درس ۲: متغیرها و انواع داده — int / string / bool / float64
// اجرا: go run examples/02_variables.go

package main

import "fmt"

func main() {
	var name string = "علی" // تعریف با نوع صریح
	var age int             // فقط تعریف — تا انتصاب، «مقدار صفر» دارد
	city := "تهران"         // := تعریف کوتاه؛ نوع از مقدار استنتاج می‌شود
	price := 19.99          // float64
	isActive := true        // bool

	fmt.Println("نام:", name, "| سن:", age, "| شهر:", city)
	fmt.Println("قیمت:", price, "| فعال:", isActive)

	// مقدار صفر (Zero Value) هر نوع — چیزی مثل null/undefined وجود ندارد
	var i int
	var s string
	var b bool
	var f float64
	fmt.Println("مقدارهای صفر:", i, s == "", b, f) // 0 "" false 0

	// تبدیل نوع در Go همیشه صریح است
	var width int = 42
	var height float64 = 3.14
	converted := float64(width) * height
	fmt.Printf("حاصل تبدیل: %.2f\n", converted)

	// چاپ نوع یک مقدار با %T
	fmt.Printf("نوع name=%T  نوع price=%T  نوع city=%T\n", name, price, city)

	// ثابت‌ها را در درس ۳ می‌بینیم؛ ولی چند عملگر ساده:
	fmt.Println("جمع:", 3+4, " مقایسه:", age >= 18, " نقیض:", !isActive)
}
