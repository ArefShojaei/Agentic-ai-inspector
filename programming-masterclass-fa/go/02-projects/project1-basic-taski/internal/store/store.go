// Package store — ذخیره‌گاه تسک‌ها با JSON persistence
// Store فقط از standard library استفاده می‌کند: encoding/json + os
package store

import (
	"encoding/json"
	"errors"
	"fmt"
	"os"
	"path/filepath"
	"sort"
	"strconv"
	"time"

	"taski/internal/task"
)

// ErrNotFound خطای sentinel برای «تسک وجود ندارد» — با errors.Is قابل چک است
var ErrNotFound = errors.New("تسک یافت نشد")

// Store یک لیست تسک با مسیر فایل پشتیبان
// دقت: این پیاده‌سازی تک‌goroutine است؛ نسخهٔ هم‌گام در پروژهٔ restapi دیده می‌شود
type Store struct {
	tasks  []task.Task
	nextID int
	path   string
}

// New یک Store خالی با مسیر داده می‌سازد
func New(path string) *Store {
	return &Store{nextID: 1, path: path}
}

// Load فایل JSON را می‌خواند؛ نبودن فایل = شروع تازه (خطا نیست)
func (s *Store) Load() error {
	data, err := os.ReadFile(s.path)
	if err != nil {
		if errors.Is(err, os.ErrNotExist) {
			return nil // اولین اجرا — هیچ تسکی نیست، طبیعی
		}
		return fmt.Errorf("خواندن %s: %w", s.path, err)
	}
	if len(data) == 0 {
		return nil
	}
	var st storedFile
	if err := json.Unmarshal(data, &st); err != nil {
		return fmt.Errorf("parse %s: %w", s.path, err)
	}
	s.tasks = st.Tasks
	s.nextID = st.NextID
	if s.nextID < 1 {
		s.nextID = 1
	}
	return nil
}

// Save کل store را به‌صورت JSON (قابل خواندن توسط انسان) ذخیره می‌کند
// الگوی «write به فایل موقت + rename» برای ایمنی در برابر قطع ناگهانی
func (s *Store) Save() error {
	if err := os.MkdirAll(filepath.Dir(s.path), 0o755); err != nil {
		return fmt.Errorf("ساخت دایرکتوری: %w", err)
	}
	st := storedFile{Tasks: s.tasks, NextID: s.nextID}
	data, err := json.MarshalIndent(st, "", "  ")
	if err != nil {
		return fmt.Errorf("encode: %w", err)
	}
	tmp := s.path + ".tmp"
	if err := os.WriteFile(tmp, data, 0o644); err != nil {
		return fmt.Errorf("نوشتن %s: %w", tmp, err)
	}
	if err := os.Rename(tmp, s.path); err != nil {
		return fmt.Errorf("rename: %w", err)
	}
	return nil
}

// storedFile فرمت روی دیسک — جدا از مدل داخلی تا بتوان مهاجرت داد
type storedFile struct {
	Tasks  []task.Task `json:"tasks"`
	NextID int         `json:"next_id"`
}

// Add یک تسک تازه می‌سازد و ID تخصیص می‌دهد
func (s *Store) Add(title string, priority int, tags []string) (task.Task, error) {
	if title == "" {
		return task.Task{}, errors.New("عنوان خالی است")
	}
	if priority < 1 || priority > 5 {
		return task.Task{}, errors.New("اولویت باید بین ۱ و ۵ باشد")
	}
	t := task.Task{
		ID:        s.nextID,
		Title:     title,
		Status:    task.Todo,
		Priority:  priority,
		Tags:      tags,
		CreatedAt: time.Now(),
	}
	s.nextID++
	s.tasks = append(s.tasks, t)
	return t, nil
}

// Get یک تسک با ID پیدا می‌کند
func (s *Store) Get(id int) (task.Task, error) {
	for _, t := range s.tasks {
		if t.ID == id {
			return t, nil
		}
	}
	return task.Task{}, fmt.Errorf("%w: id=%d", ErrNotFound, id)
}

// Mark وضعیت تسک را عوض می‌کند؛ done یعنی stamp زمان پایان
func (s *Store) Mark(id int, status task.Status) (task.Task, error) {
	if !status.Valid() {
		return task.Task{}, fmt.Errorf("وضعیت نامعتبر: %q", status)
	}
	for i := range s.tasks {
		if s.tasks[i].ID == id {
			s.tasks[i].Status = status
			if status == task.Done {
				now := time.Now()
				s.tasks[i].DoneAt = &now
			} else {
				s.tasks[i].DoneAt = nil
			}
			return s.tasks[i], nil
		}
	}
	return task.Task{}, fmt.Errorf("%w: id=%d", ErrNotFound, id)
}

// Delete یک تسک را حذف می‌کند — idiom استاندارد حذف از slice
func (s *Store) Delete(id int) (task.Task, error) {
	for i := range s.tasks {
		if s.tasks[i].ID == id {
			removed := s.tasks[i]
			s.tasks = append(s.tasks[:i], s.tasks[i+1:]...)
			return removed, nil
		}
	}
	return task.Task{}, fmt.Errorf("%w: id=%d", ErrNotFound, id)
}

// List تسک‌های فیلترشده و مرتب‌شده را برمی‌گرداند
// all=true یعنی شامل done/archived هم بشود؛ در غیر این صورت فقط فعال‌ها
func (s *Store) List(all bool, tag string) []task.Task {
	out := make([]task.Task, 0, len(s.tasks))
	for _, t := range s.tasks {
		if !all && (t.Status == task.Done || t.Status == task.Archived) {
			continue
		}
		if tag != "" && !hasTag(t, tag) {
			continue
		}
		out = append(out, t)
	}
	sort.Slice(out, func(i, j int) bool { return task.Less(out[i], out[j]) })
	return out
}

// Search جست‌وجوی متنی (عنوان/تگ) روی همهٔ تسک‌ها
func (s *Store) Search(query string) []task.Task {
	out := []task.Task{}
	for _, t := range s.tasks {
		if t.Matches(query) {
			out = append(out, t)
		}
	}
	sort.Slice(out, func(i, j int) bool { return task.Less(out[i], out[j]) })
	return out
}

// Stats شمارش ساده برای نمایش خلاصه
func (s *Store) Stats() (total, done int) {
	for _, t := range s.tasks {
		total++
		if t.Status == task.Done {
			done++
		}
	}
	return
}

// Count تعداد فعلی — برای تست‌ها
func (s *Store) Count() int { return len(s.tasks) }

// ParseID تبدیل امن رشته به int (بدون panic)
func ParseID(s string) (int, error) {
	n, err := strconv.Atoi(s)
	if err != nil || n <= 0 {
		return 0, fmt.Errorf("شناسهٔ نامعتبر: %q", s)
	}
	return n, nil
}

func hasTag(t task.Task, tag string) bool {
	for _, tg := range t.Tags {
		if tg == tag {
			return true
		}
	}
	return false
}
