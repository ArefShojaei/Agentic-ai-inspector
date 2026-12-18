// درس ۶: Mapها — دیکشنری کلید/مقدار
// اجرا: go run examples/06_maps.go

package main

import "fmt"

func main() {
	// ساخت map: map[نوع‌کلید]نوع‌مقدار
	user := map[string]string{
		"name": "سارا",
		"role": "editor",
	}
	user["email"] = "sara@mini.dev" // افزودن
	fmt.Println("کاربر:", user)

	// خواندن با «کاما اوکی» — الگوی استاندارد Go برای وجود کلید
	role, ok := user["role"]
	fmt.Println("نقش:", role, "وجود دارد؟", ok)

	pass, ok := user["password"]
	if !ok {
		fmt.Println("کلید password نیست؛ مقدار صفر:", pass == "")
	}

	// حذف کلید
	delete(user, "email")
	fmt.Println("بعد از حذف:", user)

	// پیمایش map — ترتیب تضمین‌شده نیست!
	counts := map[string]int{"article": 2, "comment": 5}
	for k, v := range counts {
		fmt.Println("شمارش", k, "=", v)
	}

	// map تودرتو و ساخت با make
	permissions := make(map[string]map[string]bool)
	permissions["editor"] = map[string]bool{"article.create": true, "article.delete": false}
	fmt.Println("مجوز editor:", permissions["editor"])

	// تعداد کلیدها
	fmt.Println("تعداد کلیدهای user:", len(user))
}
