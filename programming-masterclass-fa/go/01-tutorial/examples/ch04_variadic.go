// ch04_variadic.go — توابع variadic و پخش slice با ...
package main

import "fmt"

// nums در واقع []int است؛ len(nums) ممکن است ۰ باشد
func sum(label string, nums ...int) (int, float64) {
	total := 0
	for _, n := range nums {
		total += n
	}
	avg := 0.0
	if len(nums) > 0 { // تقسیم بر صفر float = NaN؛ محافظت کوتاه
		avg = float64(total) / float64(len(nums))
	}
	fmt.Printf("%s: مجموع=%d میانگین=%.2f\n", label, total, avg)
	return total, avg
}

func main() {
	sum("خالی") // بدون آرگومان — مجاز
	sum("یک‌تایی", 42)
	sum("چندتایی", 1, 2, 3, 4, 5)

	// پخش یک slice موجود به آرگومان‌ها — ...
	nums := []int{10, 20, 30}
	sum("از slice", nums...)

	// الگوی fmt.Println هم همین است: Println(a ...any)
	fmt.Println("چاپ", "چند", "چیز", 1, 2.5, true)

	// variadic و slice جدید: append خودش variadic است
	base := []int{1}
	base = append(base, nums...)  // پخش
	base = append(base, 100, 200) // تک‌تک
	fmt.Println(base)
}
