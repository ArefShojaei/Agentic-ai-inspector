// ch05_maps.go — map: comma-ok، حذف، ترتیب نامنظم، شمارش فراوانی
package main

import (
	"fmt"
	"sort"
	"strings"
)

func main() {
	// literal و make
	ages := map[string]int{"علی": 30, "سارا": 28}
	freq := make(map[string]int)

	// comma-ok — تشخیص «وجود کلید» از «مقدار صفر»
	if age, ok := ages["علی"]; ok {
		fmt.Println("سن علی:", age)
	}
	if _, ok := ages["ناموجود"]; !ok {
		fmt.Println("کلید «ناموجود» واقعاً نیست")
	}

	// افزودن و حذف
	ages["رضا"] = 35
	delete(ages, "سارا")
	fmt.Println(ages)

	// nil map: خواندن OK، نوشتن panic
	var m map[string]int
	fmt.Println("خواندن nil:", m["k"], "len:", len(m))

	// شمارش فراوانی کلمات — zero value به Increments ساده می‌کند
	text := "go is fast go is simple go is go"
	for _, w := range strings.Fields(text) {
		freq[w]++ // اگر کلید نبود، از صفر شروع می‌شود
	}

	// map نوع کلید محدودی ندارد: map از map و struct
	nested := map[string]map[string]int{}
	nested["a"] = map[string]int{"x": 1} // مقدار map باید قبل از نوشتن ساخته شود

	// ترتیب iteration نامنطمین است → کلیدها را sort کنیم
	keys := make([]string, 0, len(freq))
	for k := range freq {
		keys = append(keys, k)
	}
	sort.Strings(keys)
	for _, k := range keys {
		fmt.Printf("%s=%d ", k, freq[k])
	}
	fmt.Println(nested)
}
