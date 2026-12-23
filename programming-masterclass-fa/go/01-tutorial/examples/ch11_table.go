// ch11_table.go — الگوی table-driven test به‌صورت قابل «اجرا» با go run
// نسخهٔ واقعی با go test در پروژه‌های 02-projects دیده می‌شود؛
// اینجا یک mini-harness می‌سازیم تا ساختار idiom را نشان دهیم.
package main

import (
	"fmt"
	"time"
)

type testCase struct {
	name string
	a, b int
	want int
}

func Add(a, b int) int { return a + b }

// mini test framework: تابع تست + جدول case ها — همان چیزی که t.Run می‌کند
func runTests(cases []testCase) (passed, failed int) {
	for _, tc := range cases {
		got := Add(tc.a, tc.b)
		status := "PASS"
		if got != tc.want {
			status = "FAIL"
			failed++
			fmt.Printf("%s: %s — Add(%d,%d)=%d want %d\n", status, tc.name, tc.a, tc.b, got, tc.want)
			continue
		}
		passed++
	}
	return
}

// mini benchmark: ns/op مثل testing.B
func benchAdd(n int) int64 {
	start := nowNano()
	total := 0
	for i := 0; i < n; i++ {
		total = Add(total, i%7)
	}
	elapsed := nowNano() - start
	_ = total
	return elapsed / int64(n)
}

func nowNano() int64 { return time.Now().UnixNano() }

func main() {
	cases := []testCase{ // جدول case ها — قلب الگو
		{"positive", 1, 2, 3},
		{"negative", -1, -2, -3},
		{"zero", 0, 0, 0},
		{"mixed", -5, 5, 1}, // عمداً غلط: 0 باید باشد → FAIL برای نمایش
	}
	p, f := runTests(cases)
	fmt.Printf("نتیجه: %d passed, %d failed\n", p, f) // نتیجهٔ نهایی

	// repair: حالا جدول درست
	cases[3].want = 0
	p, f = runTests(cases)
	fmt.Printf("نتیجهٔ نهایی: %d passed, %d failed\n", p, f)

	fmt.Println("bench Add:", benchAdd(1_000_000), "ns/op (تقریبی)")
}
