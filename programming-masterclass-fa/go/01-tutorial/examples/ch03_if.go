// ch03_if.go — if با initializer؛ قوس لازم نیست
package main

import "fmt"

func classify(n int) string {
	// initializer: متغیر در همان خط تعریف و فقط در if/else زنده است
	if rem := n % 2; rem == 0 {
		return "زوج"
	} else if rem == 1 && n < 0 {
		return "فرد منفی"
	}
	return "فرد"
}

func main() {
	for _, n := range []int{4, -7, 9} {
		fmt.Println(n, "→", classify(n))
	}

	// پرکاربردترین الگو در کل Go — چک خطا در همان خط if
	// if err := do(); err != nil { ... }
	if v := 3 * 7; v > 20 && v < 30 {
		fmt.Println("v در بازه است:", v)
	}
	// fmt.Println(v) // خطای compile: v اینجا تعریف نشده
}
