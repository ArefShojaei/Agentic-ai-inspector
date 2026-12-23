// ch02_var.go — := در برابر var، type inference، قلمرو (scope)
package main

import "fmt"

var global = "package-level" // در کل فایل دیده می‌شود

func main() {
	// شکل‌های var
	var a int = 10 // کامل
	var b = 20     // inference → int
	var c string   // بدون مقدار → zero value
	// d := 30        // در سطح package مجاز نیست؛ داخل تابع بله:
	d := 30 // short declaration — فقط داخل تابع

	fmt.Println(a, b, c, d, global)

	// := حداقل یک متغیر جدید می‌خواهد
	x, y := 1, 2
	x, z := 3, 4 // z جدید؛ x فقط مقدار جدید می‌گیرد
	fmt.Println(x, y, z)

	// قلمرو بلاک: متغیر بیرونی shadow می‌شود
	x = 100
	{ // بلاک داخلی
		x := 999 // متغیرِ جدیدِ هم‌نام — shadowing
		fmt.Println("داخل بلاک:", x)
	}
	fmt.Println("بیرون بلاک:", x)
}
