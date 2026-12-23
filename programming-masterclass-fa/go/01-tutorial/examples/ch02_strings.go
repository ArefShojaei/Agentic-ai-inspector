// ch02_strings.go — رشته: UTF-8، byte در برابر rune، برش ایمن
package main

import (
	"fmt"
	"strings"
	"unicode/utf8"
)

func main() {
	s := "سلام Go"

	// len روی «بایت» است نه کاراکتر — فارسی هر حرف ۲ بایت UTF-8
	fmt.Println("len bytes:", len(s)) // 10
	fmt.Println("runes:", utf8.RuneCountInString(s))

	// index مستقیم = بایت خام
	fmt.Println("s[0]:", s[0]) // عدد بایت، نه کاراکتر!

	// for range روی rune حرکت می‌کند — i ایندکس بایتِ شروع است
	for i, r := range s {
		fmt.Printf("%d:%q ", i, r)
	}
	fmt.Println()

	// rune slice → کار با «کاراکترها»
	rs := []rune(s)
	fmt.Println("کاراکتر اول:", string(rs[0]))
	fmt.Println("آخرین کاراکتر:", string(rs[len(rs)-1]))

	// immutable: s[0]='X' خطای compile؛ چسباندن یعنی رشتهٔ جدید
	greeting := "Hi, " + s
	fmt.Println(greeting, strings.ToUpper("go"))

	// strings.Builder برای ساخت سریع در حلقه — از + در loop پرهیز کنید
	var b strings.Builder
	for i := range 5 {
		fmt.Fprintf(&b, "%d ", i*i) // Builder خودش io.Writer است
	}
	fmt.Println("مربع‌ها:", b.String())
}
