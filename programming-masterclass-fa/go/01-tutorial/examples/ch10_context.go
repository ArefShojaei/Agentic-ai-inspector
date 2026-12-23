// ch10_context.go — context: cancellation و timeout در طول call chain
package main

import (
	"context"
	"fmt"
	"time"
)

// worker با چک ctx.Done() در هر گام — قانون «هر عمل طولانی باید ctx را نگاه کند»
func worker(ctx context.Context, id int, ch chan<- string) {
	defer fmt.Printf("  [worker %d] پایان: %v\n", id, ctx.Err())
	for i := 1; ; i++ {
		select {
		case <-ctx.Done(): // cancel یا timeout → این کانال بسته می‌شود
			return
		case <-time.After(200 * time.Millisecond):
			ch <- fmt.Sprintf("w%d گام %d", id, i)
		}
	}
}

func main() {
	// با timeout: بعد از ۱ ثانیه همه چیز قطع می‌شود
	ctx, cancel := context.WithTimeout(context.Background(), 1*time.Second)
	defer cancel() // همیشه cancel — آزادسازی منابع timer

	ch := make(chan string, 16)
	go worker(ctx, 1, ch)
	go worker(ctx, 2, ch)

	read := 0
loop:
	for {
		select {
		case msg := <-ch:
			read++
			fmt.Println("رشته:", msg)
		case <-ctx.Done():
			break loop
		}
	}
	fmt.Println("کل پیام‌های خوانده‌شده:", read, "علت توقف:", ctx.Err())

	// با cancel دستی: چون مقداردهی قبلی تمام شد، یک ctx تازه می‌سازیم
	ctx2, cancel2 := context.WithCancel(context.Background())
	go worker(ctx2, 3, ch)
	time.Sleep(500 * time.Millisecond)
	cancel2()                          // خودمان قطع می‌کنیم
	time.Sleep(100 * time.Millisecond) // فرصت چاپ پیام پایان
	fmt.Println("پایان main")
}
