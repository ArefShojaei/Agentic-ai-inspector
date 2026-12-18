// درس ۸: اشاره‌گرها (Pointers) — بدون new هم می‌شود
// اجرا: go run examples/08_pointers.go
//
// Go مقدار (value) را «به خودِ آن» به توابع می‌رساند (pass by value)؛
// برای تغییر داده اصلی، اشاره‌گر می‌فرستیم. اشاره‌گر در Go امن است:
// نه محاسبات اشاره‌گر داریم نه manual free — GC کار را می‌کند.

package main

import "fmt"

type Counter struct{ n int }

// گیرنده مقداری — روی یک «کپی» کار می‌کند
func (c Counter) IncBroken() { c.n++ } // تغییری در اصل نمی‌بیند!

// گیرنده اشاره‌گری — روی خودِ داده کار می‌کند
func (c *Counter) Inc() { c.n++ } // سینتکس c.n خودکار dereference می‌شود

func swapFail(a, b int) { a, b = b, a }     // روی کپی‌ها
func swap(a, b *int)    { *a, *b = *b, *a } // روی اصل

func main() {
	x := 10
	p := &x // & آدرس می‌گیرد
	fmt.Println("x:", x, "| آدرس:", p, "| مقدار از راه اشاره‌گر:", *p)
	*p = 20 // * از راه اشاره‌گر می‌نویسد
	fmt.Println("بعد از *p = 20 →", x)

	a, b := 1, 2
	swapFail(a, b)
	fmt.Println("swapFail:", a, b) // هنوز 1 2
	swap(&a, &b)
	fmt.Println("swap:", a, b) // 2 1

	// نمونه‌سازی با new — اشاره‌گر به داده تازهِ مقدارصفر
	c := new(Counter)
	c.Inc()
	c.Inc()
	c.IncBroken()                // بی‌اثر!
	fmt.Println("شمارنده:", c.n) // 2

	// مقایسه: Go به شما اجازه می‌دهد struct را مستقیم (بدون &) استفاده کنید
	var c2 Counter
	c2.Inc()
	fmt.Println("c2:", c2.n)

	// اشاره‌گر nil و بررسی امن آن
	var nilPtr *Counter
	if nilPtr == nil {
		fmt.Println("اشاره‌گر هنوز nil است — بررسی قبل از استفاده الزامی نیست چون nil-dereference پنیک می‌شود؛ مواظب باشید!")
	}
}
