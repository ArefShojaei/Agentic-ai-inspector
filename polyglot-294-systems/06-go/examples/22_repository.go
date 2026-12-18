// درس ۲۲: Repository (#128) با Interface و Generics + Soft Delete (#147)
// اجرا: go run examples/22_repository.go
//
// Repository یعنی «لایه دسترسی به داده پشت یک قرارداد (interface)»؛
// منطق کسب‌وکار به SQL/دیتابیس وابسته نمی‌شود. نسخه درون‌حافظه‌ای + Soft Delete.

package main

import (
	"errors"
	"fmt"
	"strings"
	"time"
)

var (
	ErrNotFound = errors.New("مورد یافت نشد")
	ErrConflict = errors.New("مورد تکراری است")
)

// Entity قرارداد همه مدل‌ها — generic repository روی همین بنا می‌شود
type Entity interface {
	GetID() int
}

// SoftDeletable — مدل‌هایی که حذف منطقی پشتیبانی می‌کنند
type SoftDeletable interface {
	MarkDeleted(t time.Time)
	IsDeleted() bool
}

// مدل Article با فیلدهای soft delete
type Article struct {
	ID        int
	Title     string
	Slug      string
	AuthorID  int
	CreatedAt time.Time
	DeletedAt *time.Time // nil = زنده؛ غیر-nil = حذف‌شده
}

func (a *Article) GetID() int              { return a.ID }
func (a *Article) MarkDeleted(t time.Time) { a.DeletedAt = &t }
func (a *Article) IsDeleted() bool         { return a.DeletedAt != nil }

// Repository قرارداد (#128) — سرویس‌ها فقط این را می‌بینند، نه map را!
type Repository[T Entity] interface {
	Save(item T) error
	FindByID(id int) (T, error) // حذف‌شده‌ها را برنمی‌گرداند
	List() []T                  // فقط زنده‌ها
	SoftDelete(id int) error    // #147
	Restore(id int) error
	Trashed() []T // سبد بازیافت
}

// InMemoryRepo پیاده‌سازی با map — در پروژه همان است؛ بعداً با SQL عوض می‌شود
type InMemoryRepo[T Entity] struct {
	data   map[int]T
	nextID int
}

func NewInMemoryRepo[T Entity]() *InMemoryRepo[T] {
	return &InMemoryRepo[T]{data: map[int]T{}, nextID: 1}
}

func (r *InMemoryRepo[T]) Save(item T) error {
	id := item.GetID()
	if id == 0 { // جدید → id بده
		id = r.nextID
		r.nextID++
		setID(item, id) // فقط برای نمونه‌سازی؛ در مدل واقعی فیلد ID مستقیم پر می‌شود
	}
	r.data[item.GetID()] = item
	return nil
}

// setID برای نوع *Article (نمونه کوچک با type assertion چون Entity متد SetID ندارد)
func setID[T Entity](item T, id int) {
	if a, ok := any(item).(*Article); ok {
		a.ID = id
	}
}

func (r *InMemoryRepo[T]) FindByID(id int) (T, error) {
	item, ok := r.data[id]
	if !ok {
		return item, fmt.Errorf("شناسه %d: %w", id, ErrNotFound)
	}
	if sd, can := any(item).(SoftDeletable); can && sd.IsDeleted() {
		var zero T
		return zero, fmt.Errorf("شناسه %d حذف‌شده: %w", id, ErrNotFound)
	}
	return item, nil
}

func (r *InMemoryRepo[T]) List() []T {
	out := []T{}
	for _, v := range r.data {
		if sd, can := any(v).(SoftDeletable); can && sd.IsDeleted() {
			continue
		}
		out = append(out, v)
	}
	return out
}

func (r *InMemoryRepo[T]) SoftDelete(id int) error {
	item, ok := r.data[id]
	if !ok {
		return fmt.Errorf("شناسه %d: %w", id, ErrNotFound)
	}
	if sd, can := any(item).(SoftDeletable); can {
		now := time.Now()
		sd.MarkDeleted(now)
		r.data[id] = item
		return nil
	}
	return errors.New("این نوع soft delete را پشتیبانی نمی‌کند")
}

func (r *InMemoryRepo[T]) Restore(id int) error {
	item, ok := r.data[id]
	if !ok {
		return fmt.Errorf("شناسه %d: %w", id, ErrNotFound)
	}
	if a, can := any(item).(*Article); can {
		a.DeletedAt = nil
		r.data[id] = item
		return nil
	}
	return errors.New("بازیابی ممکن نیست")
}

func (r *InMemoryRepo[T]) Trashed() []T {
	out := []T{}
	for _, v := range r.data {
		if sd, can := any(v).(SoftDeletable); can && sd.IsDeleted() {
			out = append(out, v)
		}
	}
	return out
}

func main() {
	var repo Repository[*Article] = NewInMemoryRepo[*Article]() // برنامه به interface وصل است

	// Slug helper (#72) — ساخت اسلاگ خوانا از عنوان
	slugify := func(s string) string {
		s = strings.ReplaceAll(strings.TrimSpace(s), " ", "-")
		return strings.ToLower(s)
	}

	a1 := &Article{Title: "آموزش Go از صفر", AuthorID: 1, CreatedAt: time.Now()}
	a2 := &Article{Title: "معرفی minifw", AuthorID: 1, CreatedAt: time.Now()}
	repo.Save(a1)
	repo.Save(a2)
	a1.Slug, a2.Slug = slugify(a1.Title), slugify(a2.Title)

	fmt.Println("همه مقالات:")
	for _, a := range repo.List() {
		fmt.Printf("  #%d «%s» slug=%s\n", a.ID, a.Title, a.Slug)
	}

	// یافتن
	if found, err := repo.FindByID(1); err == nil {
		fmt.Println("پیدا شد:", found.Title)
	}

	// Soft Delete — حذف منطقی
	if err := repo.SoftDelete(1); err == nil {
		fmt.Println("مقاله ۱ حذف منطقی شد (soft)")
	}
	if _, err := repo.FindByID(1); err != nil {
		fmt.Println("بعد از حذف:", err) // FindByID دیگر نمی‌بیند
	}
	fmt.Println("سبد بازیافت:", len(repo.Trashed()), "مورد")

	// Restore
	repo.Restore(1)
	if found, err := repo.FindByID(1); err == nil {
		fmt.Println("بازیابی شد:", found.Title)
	}
}
