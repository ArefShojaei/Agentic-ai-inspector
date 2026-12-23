// ch05_slices.go — slice: len/cap، رشد، share شدن backing array
package main

import "fmt"

func main() {
	// ساخت سه‌گانه
	s1 := []int{1, 2, 3, 4, 5} // literal
	s2 := make([]int, 3)       // len=cap=3، همه صفر
	s3 := make([]int, 0, 10)   // len=0 cap=10 — «رزرو پیشین»
	var s4 []int               // nil slice — کاملاً قابل append

	fmt.Println(s1, s2, s3, s4, s4 == nil, len(s4))

	// sub-slice با backing array مشترک
	sub := s1[1:4]
	fmt.Println("sub:", sub, "len:", len(sub), "cap:", cap(sub))
	sub[0] = 99 // s1[1] هم تغییر می‌کند!
	fmt.Println("s1 بعد از تغییر sub:", s1)

	// append و رشد cap — وقتی cap پر شود، آرایهٔ جدید malloc می‌شود
	s := make([]int, 1, 2) // len=1 cap=2
	s[0] = 1
	fmt.Printf("پیش: len=%d cap=%d %p\n", len(s), cap(s), &s[0])
	s = append(s, 2) // هنوز جا هست
	fmt.Printf("بعد: len=%d cap=%d %p\n", len(s), cap(s), &s[0])
	s = append(s, 3) // رشد! آدرس عوض می‌شود (کپی کل)
	fmt.Printf("رشد: len=%d cap=%d %p\n", len(s), cap(s), &s[0])

	// کپی مستقل — copy به‌جای share
	dst := make([]int, len(s1))
	copy(dst, s1)
	dst[0] = 777
	fmt.Println("dst مستقل است:", dst, "s1 دست‌نخورده:", s1)

	// حذف عنصر اندیس i بدون به‌هم‌خوردن ترتیب — idiom استاندارد
	x := []int{10, 20, 30, 40}
	i := 1
	x = append(x[:i], x[i+1:]...)
	fmt.Println("بعد از حذف اندیس ۱:", x)
}
