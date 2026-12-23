// ch10_channels.go — channel: unbuffered/buffered، close، range، جهت‌دهی
package main

import "fmt"

func produce(ch chan<- int, n int) { // chan<- : فقط فرستنده
	for i := 1; i <= n; i++ {
		ch <- i
	}
	close(ch) // فقط فرستنده بسته می‌کند — پیام «دیگر داده نیست»
}

func main() {
	// unbuffered: هم‌زمانی واقعی — فرستنده تا گیرنده بلاک می‌شود
	unbuf := make(chan string)
	go func() {
		unbuf <- "پیام مستقیم" // منتظر گیرنده می‌ماند
	}()
	fmt.Println(<-unbuf)

	// buffered: تا پر شدن، فرستنده منتظر نمی‌ماند
	buf := make(chan int, 3)
	buf <- 1
	buf <- 2
	fmt.Println("len:", len(buf), "cap:", cap(buf))
	fmt.Println(<-buf, <-buf)

	// جهت‌دهی + range تا بسته شدن
	nums := make(chan int)
	go produce(nums, 5)
	total := 0
	for v := range nums { // تا close و تخلیه کامل می‌خواند
		total += v
		fmt.Print(v, " ")
	}
	fmt.Println("\nمجموع:", total)

	// comma-ok برای تشخیص بسته‌شدن
	closed := make(chan int, 1)
	close(closed)
	v, ok := <-closed
	fmt.Println("بسته:", v, ok) // zero value و false
}
