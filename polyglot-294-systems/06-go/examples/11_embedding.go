// درس ۱۱: Embedding و Composition — جایگزین Go برای وراثت
// اجرا: go run examples/11_embedding.go
//
// Go وراثت کلاسیک ندارد؛ به‌جای آن «ترکیب با جاسازی (embedding)» دارد:
// یک struct را داخل struct دیگر بدون نام بگذارید تا متدهایش بالا بیایند.

package main

import "fmt"

// Timestamp فیلدهای مشترک زمانی — پایه‌ی همه مدل‌های داده
type Timestamp struct {
	CreatedAt string
	UpdatedAt string
}

func (t Timestamp) Age() string { return "ایجاد: " + t.CreatedAt }

// BaseModel مدل پایه را «درون» دیگر مدل‌ها جاسازی می‌کنیم
type BaseModel struct {
	Timestamp // embedding بدون نام فیلد
	ID        int
	Deleted   bool // soft delete flag
}

// User مدل نهایی: ID + timestampها + فیلدهای خودش
type User struct {
	BaseModel // متدهای Timestamp و BaseModel همه در دسترس‌اند
	Name      string
	Email     string
}

// بازنویسی متد (override) — متد اختصاصی User، متد جاسازی‌شده را می‌پوشاند
func (u User) Age() string { return "کاربر " + u.Name + " از " + u.CreatedAt }

func main() {
	u := User{
		Name:  "سارا",
		Email: "sara@mini.dev",
	}
	u.ID = 7
	u.CreatedAt = "2026-12-18" // فیلد جاسازی‌شده مستقیم قابل دسترسی است
	u.UpdatedAt = "2026-12-19"

	fmt.Println(u.Name, u.Email, "ID:", u.ID)
	fmt.Println("Age:", u.Age())                // نسخه User
	fmt.Println("Age پایه:", u.Timestamp.Age()) // نسخه Timestamp — هنوز قابل صدا زدن است

	// جاسازی interface هم می‌شود — پایه‌ی Middleware در پروژه!
	type Handler interface{ Handle() string }
	real := struct{ Handler }{} // فعلاً خالی — فقط برای نمایش ترکیب
	_ = real

	// الگوی رایج در stdlib: http.ResponseWriter داخل responseWriterها embed می‌شود.
	// در پروژه minifw دقیقاً همین کار را با http.Handler می‌کنیم (درس ۱۸).

	// مقایسه با وراثت: composition یعنی «داشتن» نه «بودن».
	// Go کاربرد دارد نه سلسله‌مراتب عمیق — به 设计 handlerها نگاه کنید:
	fmt.Println("Deleted?", u.Deleted)
}
