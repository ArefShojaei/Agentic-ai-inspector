// درس ۳: ثابت‌ها (const) و شمارنده‌های خودکار (iota)
// اجرا: go run examples/03_const_iota.go

package main

import "fmt"

const PI = 3.14159 // ثابت — مقدارش هرگز تغییر نمی‌کند

// const ها می‌توانند گروهی تعریف شوند
const (
	AppName  = "MiniFW"
	MaxUsers = 100
	Language = "fa"
)

// iota شمارنده خودکار است: از صفر شروع و در هر خط یک واحد اضافه می‌شود.
// این روش استاندارد Go برای ساخت enum است.
const (
	RoleReader Role = iota // 0
	RoleWriter             // 1
	RoleEditor             // 2
	RoleAdmin              // 3
)

type Role int

// String برای چاپ خوانای نقش‌ها — Go به‌صورت خودکار این متد را صدا می‌زند
func (r Role) String() string {
	switch r {
	case RoleReader:
		return "خواننده"
	case RoleWriter:
		return "نویسنده"
	case RoleEditor:
		return "ویراستار"
	case RoleAdmin:
		return "مدیر"
	}
	return "نامشخص"
}

func main() {
	fmt.Println("ثابت‌ها:", AppName, MaxUsers, Language)
	fmt.Println("نقش‌ها:", RoleReader, RoleWriter, RoleEditor, RoleAdmin)
	fmt.Println("عدد نقش مدیر:", int(RoleAdmin))

	// الگوی رایج iota: مقادیر بیت‌پوشی‌شده برای مجوزها
	const (
		PermRead   = 1 << iota // 1
		PermWrite              // 2
		PermDelete             // 4
	)
	fmt.Printf("مجوزها: read=%d write=%d delete=%d — ترکیب: %d\n",
		PermRead, PermWrite, PermDelete, PermRead|PermDelete)

	// const در سطح بسته (compile-time) و بدون تخصیص مجدد است:
	// MaxUsers = 200  ← خطای کامپایل!
	_ = PI
}
