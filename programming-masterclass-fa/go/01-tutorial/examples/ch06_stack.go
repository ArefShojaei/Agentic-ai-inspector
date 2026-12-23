// ch06_stack.go — متد روی slice نوع؛ الگوی push/pop و full stack کوچک
package main

import "fmt"

// IntStack یک slice با متدها — zero value (nil slice) بلافاصله قابل استفاده است!
type IntStack []int

func (s *IntStack) Push(v int) { *s = append(*s, v) }

func (s *IntStack) Pop() (int, bool) {
	if len(*s) == 0 {
		return 0, false // خالی — با bool، بدون panic
	}
	old := *s
	v := old[len(old)-1]
	*s = old[:len(old)-1] // کوچک‌کردن len؛ cap حفظ می‌شود
	return v, true
}

func (s IntStack) Peek() (int, bool) { // value receiver: فقط می‌خوانیم
	if len(s) == 0 {
		return 0, false
	}
	return s[len(s)-1], true
}

func (s IntStack) Len() int { return len(s) }

func main() {
	var st IntStack // nil slice — Push رویش مجاز است؛ zero value مفید!
	for _, v := range []int{4, 8, 15} {
		st.Push(v)
	}
	fmt.Println("stack:", st, "len:", st.Len())
	if v, ok := st.Peek(); ok {
		fmt.Println("peek:", v)
	}
	for {
		v, ok := st.Pop()
		if !ok {
			break
		}
		fmt.Print(v, " ")
	}
	fmt.Println("\nخالی شد، len:", st.Len())
}
