// Package repository: لایه‌ی دسترسی به داده (#128) با Generics —
// Repository درون‌حافظه‌ای + Soft Delete (#147) + Pagination (#138).
// سرویس‌ها فقط به این interface وابسته‌اند، نه به پیاده‌سازی.
package repository

import (
	"errors"
	"fmt"
	"time"
)

var ErrNotFound = errors.New("مورد یافت نشد")

// Entity: قرارداد همه‌ی مدل‌ها
type Entity interface {
	GetID() int
}

// SoftModel: مدل‌هایی که حذف منطقی دارند
type SoftModel interface {
	Entity
	MarkDeleted(t time.Time)
	IsDeleted() bool
}

// Repository: قرارداد دسترسی داده (#128)
type Repository[T Entity] interface {
	Save(item T) T
	FindByID(id int) (T, error)
	List() []T
	Update(item T) error
	SoftDelete(id int) error
	Deleted() []T
	Count() int
}

// InMemory: پیاده‌سازی با map — بعداً با دیتابیس واقعی عوض می‌شود
type InMemory[T Entity] struct {
	data   map[int]T
	nextID int
}

func NewInMemory[T Entity]() *InMemory[T] {
	return &InMemory[T]{data: map[int]T{}, nextID: 1}
}

func (m *InMemory[T]) Save(item T) T {
	id := item.GetID()
	if id == 0 {
		id = m.nextID
		m.nextID++
	}
	if setter, ok := any(item).(interface{ SetID(int) }); ok {
		setter.SetID(id)
	}
	m.data[item.GetID()] = item
	return item
}

func (m *InMemory[T]) FindByID(id int) (T, error) {
	item, ok := m.data[id]
	if !ok {
		var zero T
		return zero, fmt.Errorf("شناسه %d: %w", id, ErrNotFound)
	}
	if sm, can := any(item).(SoftModel); can && sm.IsDeleted() {
		var zero T
		return zero, fmt.Errorf("شناسه %d حذف‌شده: %w", id, ErrNotFound)
	}
	return item, nil
}

func (m *InMemory[T]) List() []T {
	out := []T{}
	for _, v := range m.data {
		if sm, can := any(v).(SoftModel); can && sm.IsDeleted() {
			continue
		}
		out = append(out, v)
	}
	return out
}

func (m *InMemory[T]) Update(item T) error {
	if _, ok := m.data[item.GetID()]; !ok {
		return fmt.Errorf("به‌روزرسانی شناسه %d: %w", item.GetID(), ErrNotFound)
	}
	m.data[item.GetID()] = item
	return nil
}

func (m *InMemory[T]) SoftDelete(id int) error {
	item, ok := m.data[id]
	if !ok {
		return fmt.Errorf("حذف شناسه %d: %w", id, ErrNotFound)
	}
	if sm, can := any(item).(SoftModel); can {
		sm.MarkDeleted(time.Now())
		m.data[id] = item
		return nil
	}
	return errors.New("این مدل soft delete را پشتیبانی نمی‌کند")
}

func (m *InMemory[T]) Deleted() []T {
	out := []T{}
	for _, v := range m.data {
		if sm, can := any(v).(SoftModel); can && sm.IsDeleted() {
			out = append(out, v)
		}
	}
	return out
}

func (m *InMemory[T]) Count() int { return len(m.List()) }

// Paginate (#138): برش صفحه + متادیتای استاندارد
type Paginator[T any] struct{}

type PageMeta struct {
	Page       int `json:"page"`
	PerPage    int `json:"per_page"`
	Total      int `json:"total"`
	TotalPages int `json:"total_pages"`
}

func Paginate[T any](items []T, page, per int) ([]T, PageMeta) {
	if per < 1 {
		per = 5
	}
	if page < 1 {
		page = 1
	}
	total := len(items)
	pages := (total + per - 1) / per
	if pages == 0 {
		pages = 1
	}
	if page > pages {
		page = pages
	}
	start := (page - 1) * per
	end := start + per
	if start > total {
		start = total
	}
	if end > total {
		end = total
	}
	return items[start:end], PageMeta{Page: page, PerPage: per, Total: total, TotalPages: pages}
}
