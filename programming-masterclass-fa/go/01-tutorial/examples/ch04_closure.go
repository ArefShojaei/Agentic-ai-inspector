// ch04_closure.go — closure: تابع + محیط متغیرهایش
package main

import "fmt"

// کارخانهٔ شمارنده — هر فراخوانی state مستقل می‌سازد
func makeCounter() func() int {
	count := 0 // این متغیر بعد از return تابع بیرونی «زنده» می‌ماند
	return func() int {
		count++ // closure آن را به اسارت می‌گیرد
		return count
	}
}

// کاری از بیرون هم می‌سازیم — محیط share شده بین دو closure
func makeAccumulator() (add func(int) int, total func() int) {
	sum := 0
	add = func(n int) int { sum += n; return sum }
	total = func() int { return sum }
	return
}

func main() {
	c1, c2 := makeCounter(), makeCounter()
	fmt.Println(c1(), c1(), c1()) // 1 2 3
	fmt.Println(c2())             // 1 — مستقل

	add, total := makeAccumulator()
	add(10)
	add(32)
	fmt.Println("جمع:", total()) // 42

	// closure در حلقه — از Go 1.22 هر iteration متغیر تازه دارد
	var funcs []func() int
	for i := 0; i < 3; i++ {
		funcs = append(funcs, func() int { return i * i })
	}
	for _, f := range funcs {
		fmt.Print(f(), " ") // 0 1 2
	}
	fmt.Println()
}
