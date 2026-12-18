// درس ۱: اولین برنامه در Go — خروجی با پکیج fmt
// اجرا: go run examples/01_hello.go
//
// هر برنامه Go از پکیج main شروع می‌شود و تابع main نقطه ورود آن است.

package main

import (
	"fmt"
	"runtime"
)

func main() {
	fmt.Println("سلام دنیا!")                    // Println: چاپ + خط جدید
	fmt.Println("Go", "نسخه", runtime.Version()) // چند آرگومان با فاصله چاپ می‌شوند
	fmt.Printf("زبان: %s\n", "Go")               // قالب‌بندی شبیه printf زبان C

	// Print برخلاف Println خط جدید اضافه نمی‌کند:
	fmt.Print("بدون خط جدید — ")
	fmt.Print("ادامه همان خط\n")

	// در Go متغیر تعریف‌نشده کامپایل نمی‌شود؛
	// متغیرهای تخصیص‌نیافته «مقدار صفر» نوع خود را دارند (درس ۲).
	var ready bool
	fmt.Println("آماده؟", ready)
}
