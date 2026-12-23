// ch10_pipeline.go — pipeline و fan-in: مراحل زنجیره‌ای و ترکیب نتایج
package main

import (
	"fmt"
	"strings"
	"sync"
)

type stage func(<-chan string) <-chan string

// مرحله ۱: تولید
func gen(words ...string) <-chan string {
	out := make(chan string)
	go func() {
		defer close(out)
		for _, w := range words {
			out <- w
		}
	}()
	return out
}

// مرحله ۲: تبدیل — uppercase با حذف صداهای خروجی
func upper(in <-chan string) <-chan string {
	out := make(chan string)
	go func() {
		defer close(out)
		for w := range in {
			out <- strings.ToUpper(w)
		}
	}()
	return out
}

// مرحله ۳: فیلتر
func filterLen(n int) stage {
	return func(in <-chan string) <-chan string { // closure روی پارامتر — فصل ۴
		out := make(chan string)
		go func() {
			defer close(out)
			for w := range in {
				if len(w) <= n {
					out <- w
				}
			}
		}()
		return out
	}
}

// fan-in: ادغام چند channel در یکی
func merge(chans ...<-chan string) <-chan string {
	out := make(chan string)
	var wg sync.WaitGroup
	wg.Add(len(chans))
	for _, c := range chans {
		go func(c <-chan string) {
			defer wg.Done()
			for v := range c {
				out <- v
			}
		}(c)
	}
	go func() {
		wg.Wait()
		close(out) // وقتی همهٔ ورودی‌ها بسته شدند
	}()
	return out
}

func main() {
	// دو pipeline موازی که در یک نقطه ادغام می‌شوند
	a := filterLen(6)(upper(gen("go", "rust", "python")))
	b := filterLen(6)(upper(gen("java", "zig", "crystal")))

	for v := range merge(a, b) {
		fmt.Print(v, " ")
	}
	fmt.Println()
}
