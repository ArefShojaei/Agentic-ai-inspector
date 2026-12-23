// ch08_pool.go — sync.Pool: بازیافت تخصیص‌های سنگین
package main

import (
	"fmt"
	"sync"
)

// بستهٔ buffer های بزرگ برای استفادهٔ مجدد — GC محتویات را هر cycle پاک می‌کند
var bufPool = sync.Pool{
	New: func() any {
		b := make([]byte, 0, 512)
		return &b // pointer نگه می‌داریم تا از Put/Get بدون تخصیص اضافه بگذرد
	},
}

func render(title string, rows []string) string {
	bp := bufPool.Get().(*[]byte)
	defer bufPool.Put(bp) // همیشه Get و Put را جفت کنید

	*bp = (*bp)[:0] // ریست len — cap حفظ می‌شود
	*bp = append(*bp, "=== "...)
	*bp = append(*bp, title...)
	*bp = append(*bp, " ===\n"...)
	for i, r := range rows {
		*bp = append(*bp, fmt.Sprintf("%2d) %s\n", i+1, r)...)
	}
	return string(*bp) // کپی نهایی — متعلق به caller
}

func main() {
	var wg sync.WaitGroup
	results := make([]string, 3)
	for i := range 3 { // چند goroutine هم‌زمان از pool استفاده می‌کنند
		wg.Add(1)
		go func(i int) {
			defer wg.Done()
			rows := []string{"خط یک", "خط دو"}
			results[i] = render(fmt.Sprintf("گزارش %d", i+1), rows)
		}(i)
	}
	wg.Wait()
	fmt.Print(results[0])
	fmt.Println("…")
	fmt.Println("همهٔ گزارش‌ها با buffer مشترک ساخته شدند؛ len:", len(results))
}
