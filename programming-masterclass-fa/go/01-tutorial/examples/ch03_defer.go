// ch03_defer.go — defer: LIFO، ارزیابی آرگومان در لحظهٔ defer، cleanup تضمین‌شده
package main

import "fmt"

func trace(name string) func() { // تابعی که closure برمی‌گرداند — فصل ۴
	fmt.Println("ورود به", name)
	return func() { fmt.Println("خروج از", name) }
}

func main() {
	// LIFO: آخرین defer اول اجرا می‌شود
	defer fmt.Println("اول ثبت شد → آخرین اجرا")
	defer fmt.Println("آخر ثبت شد → اولین اجرا")

	// ارزیابی آرگومان «در لحظهٔ defer» — نه در لحظهٔ اجرا
	i := 1
	defer fmt.Println("defer مقدار فعلی i را دید:", i)
	i = 2

	// closure مقدار «در لحظهٔ اجرا» را می‌بیند
	defer func() { fmt.Println("closure مقدار نهایی i را دید:", i) }()

	// الگوی استاندارد trace با defer + closure
	defer trace("main")()
	func() {
		defer trace("inner")()
		fmt.Println("…کار داخلی…")
	}()

	// شمارش معکوس با LIFO
	for i := 1; i <= 3; i++ {
		defer fmt.Println("معکوس:", 4-i)
	}
	fmt.Println("پایان main آغاز شد")
}
