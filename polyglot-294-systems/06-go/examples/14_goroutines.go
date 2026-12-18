// درس ۱۴: Goroutine و Channel — هم‌زمانی (Concurrency) به سبک Go
// اجرا: go run examples/14_goroutines.go
//
// «بلوک‌سازی (Concurrency) را از هم‌زمانی (Parallelism) جدا نکنید» — Rob Pike
// Goroutine: اجرای سبک هم‌زمان؛ Channel: لوله امن ارتباط بین آن‌ها.
// در پروژه، Event Bus و Queue Worker دقیقاً با همین دو مفهوم ساخته می‌شوند.

package main

import (
	"fmt"
	"time"
)

// یک goroutine با کلمه کلیدی go شروع می‌شود
func worker(id int, jobs <-chan string, results chan<- string) { // فقط-دریافت / فقط-ارسال
	for job := range jobs {
		time.Sleep(50 * time.Millisecond) // شبیه‌سازی کار سنگین
		results <- fmt.Sprintf("کارگر %d: %s انجام شد", id, job)
	}
}

func main() {
	// ۱) شروع ساده یک goroutine — بدون channel ممکن است برنامه تمام شود و آن را نبینیم!
	done := make(chan bool)
	go func() {
		fmt.Println("goroutine در حال اجرا...")
		time.Sleep(30 * time.Millisecond)
		done <- true // سیگنال پایان
	}()
	<-done // منتظر می‌مانیم — channelها نقطه همگام‌سازی‌اند
	fmt.Println("goroutine تمام شد")

	// ۲) الگوی worker-pool — پایه‌ی Queue Worker (#171) در پروژه
	jobs := make(chan string, 100)
	results := make(chan string, 100)

	for w := 1; w <= 3; w++ { // ۳ کارگر
		go worker(w, jobs, results)
	}
	for _, j := range []string{"ایمیل خوش‌آمد", "ساخت تصویر بندانگشتی", "ارسال webhook", "پاک‌سازی کش"} {
		jobs <- j
	}
	close(jobs) // دیگر کاری نمی‌فرستیم — کارگرها بعد از اتمام خارج می‌شوند

	for i := 0; i < 4; i++ {
		fmt.Println(<-results) // دریافت نتیجه‌ها
	}

	// ۳) select — انتظار روی چند channel (مثل Promise.race)
	ch1 := make(chan string)
	ch2 := make(chan string)
	go func() { time.Sleep(20 * time.Millisecond); ch1 <- "سریع" }()
	go func() { time.Sleep(80 * time.Millisecond); ch2 <- "کند" }()

	for i := 0; i < 2; i++ {
		select {
		case m := <-ch1:
			fmt.Println("select اول رسید:", m)
		case m := <-ch2:
			fmt.Println("select دوم رسید:", m)
		}
	}

	// ۴) Timeout با select + time.After — الگوی بسیار پرکاربرد
	neverFinishes := make(chan string)
	select {
	case <-neverFinishes:
		fmt.Println("هرگز")
	case <-time.After(50 * time.Millisecond):
		fmt.Println("⏱ مهلت تمام شد (timeout) — این الگو در RateLimiter هم استفاده می‌شود")
	}
}
