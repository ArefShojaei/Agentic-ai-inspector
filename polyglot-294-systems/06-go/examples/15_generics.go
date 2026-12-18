// درس ۱۵: Generics — پارامترهای نوع (Go 1.18+)
// اجرا: go run examples/15_generics.go
//
// Generics اجازه می‌دهد کد عمومی بنویسیم بدون اینکه type-safety را قربانی کنیم.
// [T any] یعنی «T هر نوعی می‌تواند باشد»؛ constraintها آن را محدود می‌کنند.

package main

import "fmt"

// تابع generic: هر نوعی که با + مقایسه‌پذیر باشد
func Contains[T comparable](list []T, target T) bool {
	for _, v := range list {
		if v == target {
			return true
		}
	}
	return false
}

// Map: تبدیل هر slice به slice دیگری — مثل Array.map در JS
func Map[T, U any](list []T, f func(T) U) []U {
	out := make([]U, 0, len(list))
	for _, v := range list {
		out = append(out, f(v))
	}
	return out
}

// Filter با constraint بولی
func Filter[T any](list []T, pred func(T) bool) []T {
	out := make([]T, 0)
	for _, v := range list {
		if pred(v) {
			out = append(out, v)
		}
	}
	return out
}

// Stack نوع‌ای generic — ساختار داده مستقل از نوع
type Stack[T any] struct {
	items []T
}

func (s *Stack[T]) Push(v T) { s.items = append(s.items, v) }
func (s *Stack[T]) Pop() (T, bool) {
	if len(s.items) == 0 {
		var zero T
		return zero, false
	}
	last := s.items[len(s.items)-1]
	s.items = s.items[:len(s.items)-1]
	return last, true
}

// Repository پایه — دقیقاً همان چیزی که در پروژه به‌صورت کامل می‌سازیم (#128)
type Entity interface {
	GetID() int
}

type InMemoryRepo[T Entity] struct {
	data map[int]T
}

func NewRepo[T Entity]() *InMemoryRepo[T] {
	return &InMemoryRepo[T]{data: make(map[int]T)}
}
func (r *InMemoryRepo[T]) Save(item T) { r.data[item.GetID()] = item }
func (r *InMemoryRepo[T]) Find(id int) (T, bool) {
	v, ok := r.data[id]
	return v, ok
}

type User struct {
	ID   int
	Name string
}

func (u User) GetID() int { return u.ID }

func main() {
	// توابع generic با انواع مختلف — کامپایلر نوع را استنتاج می‌کند
	fmt.Println(Contains([]int{1, 2, 3}, 2))
	fmt.Println(Contains([]string{"a", "b"}, "z"))

	nums := []int{1, 2, 3, 4}
	fmt.Println("دوبرابر:", Map(nums, func(n int) int { return n * 2 }))
	fmt.Println("فقط بزرگ‌تر از ۲:", Filter(nums, func(n int) bool { return n > 2 }))

	// Stack از stringها
	s := &Stack[string]{}
	s.Push("پروژه")
	s.Push("minifw")
	v, _ := s.Pop()
	fmt.Println("Pop:", v)

	// Repository generic
	repo := NewRepo[User]()
	repo.Save(User{ID: 1, Name: "سارا"})
	if u, ok := repo.Find(1); ok {
		fmt.Println("یافت شد:", u.Name)
	}
}
