// درس ۴: شرط و حلقه — `for` تنها حلقه‌ی Go است
// اجرا: go run examples/04_control_flow.go

package main

import "fmt"

func main() {
	age := 20

	// شرط — پرانتز لازم نیست و { } اجباری است
	if age >= 18 {
		fmt.Println("بزرگسال")
	} else if age >= 13 {
		fmt.Println("نوجوان")
	} else {
		fmt.Println("کودک")
	}

	// دستور کوتاه قبل از شرط (init statement) — very Go!
	if score := 85; score >= 50 {
		fmt.Println("قبول شد با", score)
	}

	// for کلاسیک (سه بخشی مثل C)
	for i := 0; i < 3; i++ {
		fmt.Print(i, " ")
	}
	fmt.Println()

	// for به‌سبک while — فقط شرط
	n := 1
	for n < 100 {
		n *= 2
	}
	fmt.Println("اولین توان ۲ بزرگ‌تر یا مساوی ۱۰۰:", n)

	// حلقه بی‌نهایت + break و continue
	count := 0
	for {
		count++
		if count == 2 {
			continue // از این دور بگذر
		}
		if count >= 4 {
			break // از حلقه خارج شو
		}
		fmt.Println("دور", count)
	}

	// حلقه روی slice (درس ۷ بیشتر توضیح می‌دهیم)
	names := []string{"سارا", "رضا", "مینا"}
	for i, name := range names { // range هم اندیس و هم مقدار می‌دهد
		fmt.Println(i, name)
	}
	for _, name := range names { // _ یعنی «اندیس لازم نیست»
		fmt.Println("-", name)
	}

	// switch — بدون break نیاز؛ هر case خودکار جدا می‌شود
	role := "editor"
	switch role {
	case "admin":
		fmt.Println("دسترسی کامل")
	case "editor", "writer": // چند مقدار در یک case
		fmt.Println("دسترسی محتوایی")
	default:
		fmt.Println("دسترسی مهمان")
	}

	// switch بدون عبارت — مثل زنجیره if/else تمیزتر
	grade := 17
	switch {
	case grade >= 18:
		fmt.Println("عالی")
	case grade >= 12:
		fmt.Println("قابل قبول")
	default:
		fmt.Println("ضعیف")
	}
}
