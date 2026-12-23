// ch02_convert.go — تبدیل نوع صریح؛ بدون implicit، بدون شانسِ خاموش
package main

import (
	"fmt"
	"strconv"
)

func main() {
	i := 42

	// همهٔ تبدیل‌ها صریح‌اند — این فلسفهٔ Go است
	var f float64 = float64(i)
	u := uint(f)
	fmt.Println(i, f, u)

	// دام truncate: تبدیل float→int برش می‌زند
	// (با متغیر؛ چون int(3.99) روی «ثابت» در compile-time خطا می‌دهد)
	v, w := 3.99, -3.99
	fmt.Println(int(v), int(w)) // 3 -3

	// string(42) کاراکتر یونیکد 42 می‌سازد نه «42»!
	fmt.Println(string(42))       // *
	fmt.Println(strconv.Itoa(42)) // درست

	// پارس رشته به عدد با error
	n, err := strconv.Atoi("123")
	fmt.Println(n, err)
	bad, err := strconv.Atoi("12x")
	fmt.Println(bad, err) // خطا به‌عنوان مقدار — فصل ۹

	// رشته ↔ بایت‌ها
	s := "hello"
	bs := []byte(s)
	bs[0] = 'H' // بایت‌های slice قابل تغییرند (برخلاف خود رشته)
	fmt.Println(string(bs), len(bs))
}
