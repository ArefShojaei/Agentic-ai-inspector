// ch04_init.go — ترتیب مقداردهی: متغیرهای package → init → main
package main

import "fmt"

// ۱) متغیرهای package level — قبل از init مقدار می‌گیرند
var config = loadConfig()

func loadConfig() map[string]string {
	fmt.Println("[1] loadConfig اجرا شد")
	return map[string]string{"env": "dev", "lang": "fa"}
}

// ۲) توابع init — می‌تواند چندتا باشد؛ به ترتیب نوشته شدن اجرا می‌شوند
func init() {
	fmt.Println("[2] init اول:", config["env"])
}

func init() {
	fmt.Println("[3] init دوم — اعتبارسنجی انجام شد")
}

func main() {
	// ۳) نقطهٔ ورود واقعی برنامه
	fmt.Println("[4] main — همه‌چیز آماده است")
}
