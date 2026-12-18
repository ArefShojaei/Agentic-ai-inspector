// درس ۱۰: Interface — پیاده‌سازی ضمنی (duck typing ایستا)
// اجرا: go run examples/10_interfaces.go
//
// مهم‌ترین ویژگی Go: یک نوع، به‌صورت خودکار هر interface را که
// «امضای متدهایش را وفق دهد» پیاده می‌کند — بدون implements!

package main

import "fmt"

// Notifier قراردادی است: هر چیزی که Notify(string) داشته باشد، Notifier است.
type Notifier interface {
	Notify(message string)
}

type EmailNotifier struct{ Addr string }

func (e EmailNotifier) Notify(msg string) { fmt.Printf("📧 ایمیل به %s: %s\n", e.Addr, msg) }

type SMSNotifier struct{ Phone string }

func (s SMSNotifier) Notify(msg string) { fmt.Printf("📱 پیامک به %s: %s\n", s.Phone, msg) }

// تابعی که فقط با interface کار می‌کند — به concrete type وابسته نیست
func Broadcast(n Notifier, msg string) { n.Notify(msg) }

// interface خالی any (= interface{}) — هر مقداری را می‌پذیرد (مثل Container بعداً)
func describe(v any) { fmt.Printf("مقدار: %v — نوع: %T\n", v, v) }

// ترکیب interfaceها (embedding interface) — قدرت اصلی Go
type ReadWriteNotifier interface {
	Notifier // ارث‌بری امضا
	Write()  // امضای اضافی
}

type Logger struct{}

func (Logger) Notify(msg string) { fmt.Println("LOG:", msg) }
func (Logger) Write()            { fmt.Println("نوشتن انجام شد") }

func main() {
	email := EmailNotifier{Addr: "sara@mini.dev"}
	sms := SMSNotifier{Phone: "0912xxxxxxx"}

	Broadcast(email, "مقاله‌ات منتشر شد")
	Broadcast(sms, "کد تأیید: 1234")

	// interface مقدار را نگه می‌دارد: (نوع، مقدار)
	var n Notifier = sms
	fmt.Printf("نوع داخل interface: %T\n", n)

	// type assertion — باز کردن نوع واقعی از داخل interface
	if e, ok := n.(EmailNotifier); ok {
		fmt.Println("این ایمیل است:", e.Addr)
	} else {
		fmt.Println("این EmailNotifier نبود")
	}

	// type switch — انتخاب بر اساس نوع
	for _, v := range []any{42, "سلام", email, 3.14} {
		switch x := v.(type) {
		case int:
			fmt.Println("عدد صحیح:", x*2)
		case string:
			fmt.Println("رشته با طول:", len(x))
		case EmailNotifier:
			fmt.Println("نوتیفایر ایمیل:", x.Addr)
		default:
			fmt.Println("نوع دیگر:", x)
		}
	}

	describe(email)
	describe(42)

	var rw ReadWriteNotifier = Logger{}
	rw.Notify("رویداد ثبت شد")
	rw.Write()
}
