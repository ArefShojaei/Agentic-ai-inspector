// ch10_waitgroup.go — WaitGroup و atomic در برابر race
package main

import (
	"fmt"
	"sync"
	"sync/atomic"
)

func main() {
	urls := []string{"a", "b", "c", "d", "e"}

	// ✗ روش باگ‌دار (نظری): map/متغیر مشترک بدون sync = race
	// ✓ روش درست: هر goroutine نتیجهٔ خودش را در slice «از پیش اندازه‌گرفته» می‌نویسد
	results := make([]string, len(urls))

	var wg sync.WaitGroup
	for i, u := range urls {
		wg.Add(1) // قبل از go — قانون مهم
		go func(i int, u string) {
			defer wg.Done()
			// شبیه‌سازی کار شبکه
			results[i] = u + "-ok" // هر اندیس جدا → بدون race
		}(i, u)
	}
	wg.Wait()
	fmt.Println(results)

	// atomic — شمارش امن بدون mutex
	var counter atomic.Int64
	var wgp sync.WaitGroup
	for i := 1; i <= 100; i++ {
		wgp.Add(1)
		go func() {
			defer wgp.Done()
			counter.Add(int64(i))
		}()
	}
	wgp.Wait()
	fmt.Println("مجموع 1..100 با ۱۰۰ goroutine:", counter.Load())

	// sync.Once — دقیقاً یک‌بار
	var once sync.Once
	calls := 0
	var wgo sync.WaitGroup
	for range 5 {
		wgo.Add(1)
		go func() {
			defer wgo.Done()
			once.Do(func() { calls++ }) // فقط اولین اجرا واقعی است
		}()
	}
	wgo.Wait()
	fmt.Println("تعداد اجرای واقعی Once:", calls)
}
