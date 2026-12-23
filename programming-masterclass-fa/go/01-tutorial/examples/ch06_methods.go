// ch06_methods.go — value receiver در برابر pointer receiver + method sets
package main

import "fmt"

type Counter struct {
	n int
}

// value receiver: روی «کپی» کار می‌کند — برای خواندن
func (c Counter) Value() int { return c.n }

// pointer receiver: روی «اصل» — برای تغییر؛ تابع مجموعه *Counter
func (c *Counter) Inc()   { c.n++ }
func (c *Counter) Reset() { c.n = 0 }

// interface کوچک — فقط متد Inc
type Incrementer interface{ Inc() }

func main() {
	c := Counter{}
	c.Inc() // Go خودش &c می‌گیرد — فراخوانی مستقیم ساده است
	c.Inc()
	fmt.Println("value:", c.Value())

	// method sets در عمل — اینجا راز نهفته است:
	var inc Incrementer = &c // ✓ *Counter متد Inc دارد
	inc.Inc()
	fmt.Println("بعد از interface:", c.Value()) // 3

	// var inc2 Incrementer = c  // ✗ compile error: value متد pointer را در method set ندارد
	// (Go فقط در فراخوانی مستقیم آدرس می‌گیرد، نه در انتساب به interface)

	// ضرب مثال: نمایش هزینه — struct کوچک مثل int هم می‌تواند متد داشته باشد
	type Celsius float64
	freeze := Celsius(0)
	fmt.Println("Celsius zero:", freeze)
}
