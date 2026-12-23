// ch07_interfaces.go — رضایت implicit، embedding interface، چند شکلی
package main

import "fmt"

// دو interface یک‌متدی — کوچک بهتر
type Speaker interface{ Speak() string }
type Walker interface{ Walk() string }

// ترکیب با embedding — مثل io.ReadWriter
type SpeakerWalker interface {
	Speaker
	Walker
}

type Dog struct{ Name string }

func (d Dog) Speak() string { return d.Name + ": هاپ هاپ" }
func (d Dog) Walk() string  { return d.Name + " می‌دود" }

type Robot struct{ ID int }

func (r Robot) Speak() string { return fmt.Sprintf("ربات %d: بوق", r.ID) }

// تابعی که فقط Speaker «می‌خواهد» — هر پیاده‌سازی‌ای قابل پاس است
func Introduce(s Speaker) { fmt.Println(" ", s.Speak()) }

func main() {
	// رضایت بدون هیچ implements — خودکار
	var dog Speaker = Dog{Name: "رکس"}
	Introduce(dog)
	Introduce(Robot{ID: 7})

	// Dog هر دو interface را ارضا می‌کند → SpeakerWalker هم
	var sw SpeakerWalker = Dog{Name: "بلکه"}
	fmt.Println(" ", sw.Speak(), "|", sw.Walk())

	var r Speaker = Robot{ID: 9}
	fmt.Println(" ", r.Speak())

	// خالی interface = any — هرچیزی (حداقل صفر متد را همه ارضا می‌کنند)
	var any any = 42
	fmt.Println("any:", any)
}
