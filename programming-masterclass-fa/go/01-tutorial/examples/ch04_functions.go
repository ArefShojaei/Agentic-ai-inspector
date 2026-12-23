// ch04_functions.go — چند خروجی، named returns، توابع به‌عنوان مقدار
package main

import (
	"errors"
	"fmt"
)

// چند خروجی + خطا به‌عنوان آخرین خروجی — قرارداد جهانی Go
func minMax(nums []int) (int, int, error) {
	if len(nums) == 0 {
		return 0, 0, errors.New("برش خالی است")
	}
	mn, mx := nums[0], nums[0]
	for _, n := range nums {
		if n < mn {
			mn = n
		}
		if n > mx {
			mx = n
		}
	}
	return mn, mx, nil
}

// named returns — مقدار اولیه zero دارند و naked return ممکن است
func counters(n int) (evens, odds int) {
	for i := 1; i <= n; i++ {
		if i%2 == 0 {
			evens++
		} else {
			odds++
		}
	}
	return // naked return: evens و odds برگردانده می‌شوند
}

// تابع به‌عنوان نوع و آرگومان — functional style
type BinOp func(int, int) int

func apply(a, b int, op BinOp) int { return op(a, b) }

func main() {
	e, o := counters(10)
	fmt.Println("زوج:", e, "فرد:", o)

	mn, mx, err := minMax([]int{5, -3, 12, 0})
	fmt.Println(mn, mx, err)
	_, _, err = minMax(nil)
	fmt.Println("خطا:", err)

	// توابع مقادیر اول‌کلاسند
	add := func(a, b int) int { return a + b }
	mul := func(a, b int) int { return a * b }
	fmt.Println("apply add:", apply(3, 4, add), "apply mul:", apply(3, 4, mul))

	// خروجی تابع از جدول توابع — mini strategy pattern
	ops := map[string]BinOp{"+": add, "*": mul}
	fmt.Println("جدول:", ops["+"](2, 8), ops["*"](2, 8))
}
