// ch12_adapter.go — adapter: تبدیل تابع ساده به interface (مثل http.HandlerFunc)
package main

import "fmt"

// interface مقصد — مثل http.Handler
type Handler interface {
	Handle(data string) string
}

// adapter type: هر تابع با این امضا، خودکار Handler می‌شود
type HandlerFunc func(string) string

func (f HandlerFunc) Handle(data string) string { return f(data) } // پل!

// مصرف‌کنندهٔ interface — مثل سرور
func dispatch(h Handler, data string) string {
	return h.Handle(data)
}

// یک تابع plain بدون هیچ متدی
func jsonify(s string) string { return `{"input":"` + s + `"}` }

func upper(s string) string {
	out := make([]byte, len(s))
	for i := 0; i < len(s); i++ {
		c := s[i]
		if c >= 'a' && c <= 'z' {
			c -= 32
		}
		out[i] = c
	}
	return string(out)
}

func main() {
	// تبدیل implicit تابع → HandlerFunc → Handler (double step مثل stdlib)
	fmt.Println(dispatch(HandlerFunc(jsonify), "hello"))
	fmt.Println(dispatch(HandlerFunc(upper), "hello"))

	// middleware: تابعی که Handler می‌گیرد و Handler با رفتار اضافه برمی‌گرداند
	logMiddleware := func(h Handler) Handler {
		return HandlerFunc(func(d string) string {
			fmt.Println("  → ورود:", d)
			res := h.Handle(d)
			fmt.Println("  ← خروج:", res)
			return res
		})
	}
	fmt.Println("نتیجه:", dispatch(logMiddleware(HandlerFunc(jsonify)), "go"))
}
