// درس ۷: توابع — چند مقدار بازگشتی و توابع variadic
// اجرا: go run examples/07_functions.go
//
// چند-مقدار بازگشتی، ستون فقرات مدیریت خطا در Go است (درس ۱۳).

package main

import "fmt"

// تابع معمولی
func add(a, b int) int { return a + b }

// چند مقدار بازگشتی — مثل (نتیجه, خطا) که در همه‌جا می‌بینید
func divide(a, b float64) (float64, error) {
	if b == 0 {
		return 0, fmt.Errorf("تقسیم بر صفر مجاز نیست")
	}
	return a / b, nil // nil یعنی «بدون خطا»
}

// پارامترهای variadic — تعداد دلخواه (مثل ...args در JS)
func sum(nums ...int) int {
	total := 0
	for _, n := range nums {
		total += n
	}
	return total
}

// مقادیر برگشتی نام‌دار — return خالی کافی است
func splitEvenOdd(nums []int) (evens, odds []int) {
	for _, n := range nums {
		if n%2 == 0 {
			evens = append(evens, n)
		} else {
			odds = append(odds, n)
		}
	}
	return // named returns خودکار برمی‌گردد
}

// تابع به‌عنوان مقدار (first-class) — نوع تابع را پاس بدهید
func apply(nums []int, f func(int) int) []int {
	out := make([]int, 0, len(nums))
	for _, n := range nums {
		out = append(out, f(n))
	}
	return out
}

func main() {
	fmt.Println("جمع:", add(3, 4))

	if res, err := divide(10, 2); err != nil {
		fmt.Println("خطا:", err)
	} else {
		fmt.Println("۱۰÷۲ =", res)
	}
	if _, err := divide(1, 0); err != nil {
		fmt.Println("گرفتیم خطا:", err)
	}

	fmt.Println("مجموع:", sum(1, 2, 3, 4, 5))  // ۵ آرگومان
	fmt.Println("مجموع:", sum())               // بدون آرگومان
	fmt.Println("مجموع:", sum([]int{7, 8}...)) // بازکردن slice با ...

	even, odd := splitEvenOdd([]int{1, 2, 3, 4, 5, 6})
	fmt.Println("زوج‌ها:", even, "| فرد‌ها:", odd)

	doubled := apply([]int{1, 2, 3}, func(n int) int { return n * 2 })
	fmt.Println("دوبرابر (تابع بی‌نام):", doubled)
}
