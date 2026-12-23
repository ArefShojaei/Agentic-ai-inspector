// Package task — مدل دادهٔ تسک‌ها: struct، status و منطق فیلتر/جست‌وجو
package task

import (
	"strings"
	"time"
)

// Status وضعیت انجام یک تسک را مشخص می‌کند
type Status string

const (
	Todo     Status = "todo"     // شروع‌نشده
	Doing    Status = "doing"    // در حال انجام
	Done     Status = "done"     // تمام‌شده
	Archived Status = "archived" // بایگانی
)

// Valid بررسی می‌کند رشتهٔ ورودی یک status مجاز است یا نه
func (s Status) Valid() bool {
	switch s {
	case Todo, Doing, Done, Archived:
		return true
	}
	return false
}

// Task هستهٔ مدل: فیلدهای کوچک (private به package) نداریم چون از بیرون هم لازم است
type Task struct {
	ID        int        `json:"id"`
	Title     string     `json:"title"`
	Status    Status     `json:"status"`
	Priority  int        `json:"priority"` // 1=فوری … 5=کم
	Tags      []string   `json:"tags,omitempty"`
	CreatedAt time.Time  `json:"created_at"`
	DoneAt    *time.Time `json:"done_at,omitempty"` // pointer → در JSON حذف می‌شود وقتی nil است
}

// Matches جست‌وجوی case-insensitive روی عنوان + تگ‌ها — برای دستور search
func (t Task) Matches(query string) bool {
	q := strings.ToLower(strings.TrimSpace(query))
	if q == "" {
		return true // کوئری خالی = همه
	}
	if strings.Contains(strings.ToLower(t.Title), q) {
		return true
	}
	for _, tag := range t.Tags {
		if strings.Contains(strings.ToLower(tag), q) {
			return true
		}
	}
	return false
}

// OverdueFor نمایش «عمر» تسک — چقدر از ساختش گذشته
func (t Task) Age() time.Duration {
	if t.DoneAt != nil {
		return t.DoneAt.Sub(t.CreatedAt)
	}
	return time.Since(t.CreatedAt)
}

// Less ترتیب نمایش: اولِ status فعال‌تر، بعد priority کوچک‌تر (فوری‌تر)
func Less(a, b Task) bool {
	if a.Status != b.Status {
		return statusOrder(a.Status) < statusOrder(b.Status)
	}
	if a.Priority != b.Priority {
		return a.Priority < b.Priority
	}
	return a.CreatedAt.Before(b.CreatedAt)
}

func statusOrder(s Status) int {
	switch s {
	case Doing:
		return 0
	case Todo:
		return 1
	case Done:
		return 2
	default:
		return 3
	}
}
