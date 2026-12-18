// درس ۵: آرایه‌ها و Sliceها — تفاوت مهم [n]T با []T
// اجرا: go run examples/05_slices.go

package main

import (
	"fmt"
	"slices"
)

func main() {
	// آرایه: طول ثابت — [3]int
	var arr [3]int
	arr[0] = 10
	arr[1] = 20
	arr[2] = 30
	fmt.Println("آرایه:", arr, "طول:", len(arr))

	// Slice: طول پویا — پشت صحنه به یک آرایه اشاره می‌کند
	nums := []int{1, 2, 3}
	nums = append(nums, 4) // افزودن
	fmt.Println("Slice:", nums)

	// برش (slicing): [from:to) — `to` خودش حساب نمی‌شود
	fmt.Println("برش [1:3]:", nums[1:3])
	fmt.Println("اولین:", nums[0], "| آخری:", nums[len(nums)-1])

	// ساخت با make(نوع، طول، ظرفیت)
	buf := make([]string, 0, 8)
	for _, ch := range []string{"a", "b", "c"} {
		buf = append(buf, ch)
	}
	fmt.Println("buf:", buf, "ظرفیت:", cap(buf))

	// پیمایش امن هنگام حذف: نسخه‌ی کپی برمی‌داریم
	idx := 1
	nums = slices.Delete(nums, idx, idx+1) // حذف عنصر اندیس ۱ (Go 1.21+)
	fmt.Println("بعد از حذف اندیس ۱:", nums)

	// نکته مهم: تابعی که slice می‌گیرد، تغییراتش روی داده اصلی اثر می‌گذارد
	// چون slice فقط «نمای» روی آرایه است.
	original := []int{9, 8, 7}
	doubleInPlace(original)
	fmt.Println("بعد از فراخوانی تابع:", original) // [18 16 14]

	// مرتب‌سازی و جستجو (پکیج slices — stdlib)
	names := []string{"پریسا", "آرش", "نگار"}
	slices.Sort(names)
	fmt.Println("مرتب‌شده:", names, "| شامل «آرش»؟", slices.Contains(names, "آرش"))
}

func doubleInPlace(s []int) {
	for i := range s {
		s[i] *= 2
	}
}
