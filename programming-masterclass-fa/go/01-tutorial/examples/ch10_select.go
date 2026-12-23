// ch10_select.go — select: اولین آماده، timeout، tick، default
package main

import (
	"fmt"
	"time"
)

func slowProducer(ch chan string, d time.Duration, msg string) {
	time.Sleep(d)
	ch <- msg
}

func main() {
	ch1 := make(chan string)
	ch2 := make(chan string)

	go slowProducer(ch1, 100*time.Millisecond, "سریع‌تر")
	go slowProducer(ch2, 300*time.Millisecond, "کندتر")

	// دو receive: هر پیام هر وقت رسید — ترتیب race است و درست همین است
	for range 2 {
		select {
		case m := <-ch1:
			fmt.Println("ch1:", m)
		case m := <-ch2:
			fmt.Println("ch2:", m)
		}
	}

	// timeout با time.After — کانالی که بعد از مدت، سیگنال می‌دهد
	ch3 := make(chan string)
	go slowProducer(ch3, 10*time.Second, "خیلی دیر")
	select {
	case m := <-ch3:
		fmt.Println(m)
	case <-time.After(300 * time.Millisecond):
		fmt.Println("⏰ تایم‌اوت: منتظر نمی‌مانیم")
	}

	// default: اگر هیچ آماده نباشد، بدون بلاک رد می‌شویم (non-blocking try)
	select {
	case m := <-ch1:
		fmt.Println("آماده بود:", m)
	default:
		fmt.Println("فعلاً پیامی نیست — بلاک نمی‌شویم")
	}

	// ticker: تپش قلب دوره‌ای
	ticker := time.NewTicker(100 * time.Millisecond)
	defer ticker.Stop()
	deadline := time.After(350 * time.Millisecond)
	for {
		select {
		case t := <-ticker.C:
			fmt.Print("تِک ", t.Format("05.000"), " ")
		case <-deadline:
			fmt.Println("\nپایان ضربان")
			return
		}
	}
}
