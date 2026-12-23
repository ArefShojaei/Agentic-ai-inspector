// ch07_typeswitch.go — type assertion و type switch در عمل
package main

import "fmt"

// پردازش JSON-مانند دادهٔ بدون نوع
func size(v any) int {
	switch x := v.(type) {
	case nil:
		return 0
	case int:
		return x
	case string:
		return len(x)
	case []any: // بازگشتی روی array های JSON
		total := 0
		for _, item := range x {
			total += size(item)
		}
		return total
	case map[string]any:
		total := 0
		for _, item := range x {
			total += size(item)
		}
		return total
	default:
		return 1
	}
}

func main() {
	// assertion ساده — دو شکل
	var i any = "hello"

	s := i.(string) // panic اگر نوع نبود
	fmt.Println("assert مستقیم:", s)

	n, ok := i.(int) // comma-ok — بدون panic
	fmt.Println("int بود؟", ok, "مقدار:", n)

	// سلسله‌مراتب دادهٔ JSON-مانند
	data := map[string]any{
		"name":  "gopher",
		"tags":  []any{"go", "concurrency", "simplicity"},
		"meta":  map[string]any{"year": 2009, "v": 1},
		"count": 3,
	}
	fmt.Println("اندازهٔ منطقی:", size(data))
}
