// ch08_escape.go — stack در برابر heap
// برای دیدن تصمیم compiler این را اجرا کن:
//
//	go build -gcflags="-m" ch08_escape.go
package main

import "fmt"

func stackInt() int {
	x := 42
	return x // مقدار کپی می‌شود؛ x روی stack می‌ماند
}

func heapInt() *int {
	x := 42
	return &x // اشاره‌گر بیرون می‌رود → «escapes to heap»
}

func smallSlice() int {
	s := make([]int, 4) // بعداً استفادهٔ محلی: می‌تواند روی stack بماند
	s[0] = 7
	return s[0]
}

func heapSlice() []int {
	s := make([]int, 4)
	return s // کل backing array به heap می‌رود
}

type boxed struct{ v int }

func boxInt() *boxed { return &boxed{v: 9} }          // escape: heap
func inlineBox() int { b := boxed{v: 9}; return b.v } // بدون escape

func main() {
	fmt.Println(stackInt(), *heapInt(), smallSlice(), heapSlice(), boxInt(), inlineBox())

	// interface مقدار را «در خودش» نگه می‌دارد → معمولاً escape
	var i any = 99
	fmt.Println("در interface:", i)
}
