// درس ۹: Struct و Method — شی‌گرایی به سبک Go
// اجرا: go run examples/09_structs.go
//
// Go کلاس ندارد؛ Struct + Method (گیرنده) همان نقش را بازی می‌کند.
// کپسوله‌سازی با حرف بزرگ/کوچک اول فیلد انجام می‌شود (exported/unexported).

package main

import (
	"encoding/json"
	"fmt"
)

// Article یک struct با فیلدهای JSON-tag دار (کاملاً رایج در APIها)
type Article struct {
	ID      int    `json:"id"`
	Title   string `json:"title"`
	Slug    string `json:"slug"`
	views   int    // unexported — بیرون پکیج دیده نمی‌شود
	Content string `json:"content"`
}

// سازنده (constructor) در Go قراردادی است: New... که اشاره‌گر برمی‌گرداند
func NewArticle(id int, title, content string) *Article {
	return &Article{ID: id, Title: title, Content: content, Slug: "slug-" + fmt.Sprint(id)}
}

// متد — گیرنده اشاره‌گری تا تغییرات روی اصل اثر کند
func (a *Article) Publish() { a.views++ }

// متد فقط-خواندنی — گیرنده مقداری
func (a Article) String() string {
	return fmt.Sprintf("#%d «%s» (بازدید: %d)", a.ID, a.Title, a.views)
}

func main() {
	// ساخت مستقیم با نام فیلدها (field init)
	art := NewArticle(1, "آموزش Go", "Go زبان سیستم‌نویسی گوگل است...")
	art.Publish()
	art.Publish()

	fmt.Println(art) // متد String خودکار صدا زده می‌شود
	fmt.Printf("عنوان: %s | اسلاگ: %s\n", art.Title, art.Slug)

	// struct مقدار-محور است: کپی مستقل می‌سازد (برخلاف map/slice)
	copyArt := *art
	copyArt.Publish()
	fmt.Println("کپی:", copyArt.views, "| اصل:", art.views) // 3 و 2

	// struct بی‌نام برای داده‌ی موقتی
	point := struct {
		X, Y int
	}{X: 3, Y: 4}
	fmt.Println("نقطه:", point)

	// سریال‌سازی به JSON — فقط فیلدهای exported
	b, _ := json.Marshal(art)
	fmt.Println("JSON:", string(b)) // فیلد views در خروجی نیست
}
