// ch03_loops.go — for با هر سه شکل + for range
package main

import "fmt"

func main() {
	// ۱) شکل کامل
	sum := 0
	for i := 1; i <= 10; i++ {
		sum += i
	}
	fmt.Println("sum 1..10 =", sum)

	// ۲) شکل while (فقط condition)
	n := 1
	steps := 0
	for n < 1000 {
		n *= 2
		steps++
	}
	fmt.Println("تا عبور از 1000 لازم:", steps, "گام")

	// ۳) بی‌نهایت با break
	count := 0
	for {
		count++
		if count >= 3 {
			break
		}
	}
	fmt.Println("شمارش:", count)

	// ۴) range روی slice — index و کپی مقدار
	letters := []string{"آ", "ب", "پ"}
	for i, l := range letters {
		fmt.Printf("%d:%s ", i, l)
	}
	fmt.Println()

	// ۵) range روی map — ترتیب «تضمین‌شده نامنظم» است!
	m := map[string]int{"a": 1, "b": 2, "c": 3}
	keys := make([]string, 0, len(m))
	for k, v := range m {
		keys = append(keys, k)
		_ = v
	}
	fmt.Println("کلیدها (ترتیب تصادفی):", keys)

	// ۶) continue و label
outer:
	for i := 0; i < 3; i++ {
		for j := 0; j < 3; j++ {
			if i == j {
				continue outer // پرش به iteration بعدیِ حلقهٔ بیرونی
			}
			fmt.Printf("%d,%d ", i, j)
		}
	}
	fmt.Println()
}
