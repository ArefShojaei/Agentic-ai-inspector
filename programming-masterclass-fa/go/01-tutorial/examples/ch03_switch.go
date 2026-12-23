// ch03_switch.go — switch بدون fallthrough + switch بدون عبارت + type switch
package main

import "fmt"

func weekdayName(n int) string {
	switch n {
	case 1:
		return "شنبه"
	case 2, 3, 4, 5, 6: // چند مقدار در یک case
		return "روز کاری"
	case 7:
		return "جمعه"
	default:
		return "نامعتبر"
	}
}

func grade(score int) string {
	// switch «بدون عبارت» = جایگزین تمیز if/else زنجیره‌ای
	switch {
	case score >= 90:
		return "A"
	case score >= 75:
		return "B"
	case score >= 50:
		return "C"
	default:
		return "F"
	}
}

func main() {
	fmt.Println(weekdayName(5), grade(82))

	// fallthrough صریح — به‌ندرت لازم؛ عمدی و صریح
	n := 1
	switch n {
	case 1:
		fmt.Println("یک")
		fallthrough
	case 2:
		fmt.Println("دو (به‌خاطر fallthrough)") // بدون شرط case اجرا می‌شود
	}

	// type switch — کشف dynamic type داخل any (فصل ۷)
	values := []any{42, "متن", 3.14, true}
	for _, v := range values {
		switch x := v.(type) {
		case int:
			fmt.Println("عدد صحیح:", x*2)
		case string:
			fmt.Println("رشته با طول", len(x))
		case bool:
			fmt.Println("بولی:", x)
		default:
			fmt.Printf("نوع دیگر: %T\n", x)
		}
	}
}
