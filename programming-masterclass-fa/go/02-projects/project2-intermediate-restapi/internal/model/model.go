// Package model — مدل دادهٔ دامنه: پروژه و تسک + اعتبارسنجی
package model

import (
	"errors"
	"strings"
	"time"
)

// Project یک پروژه با چند تسک است — مدل درون‌حافظه‌ای دموی ما
type Project struct {
	ID          int       `json:"id"`
	Name        string    `json:"name"`
	Description string    `json:"description,omitempty"`
	Owner       string    `json:"owner,omitempty"`
	CreatedAt   time.Time `json:"created_at"`
}

// Task تسکی متعلق به یک پروژه
type Task struct {
	ID        int       `json:"id"`
	ProjectID int       `json:"project_id"`
	Title     string    `json:"title"`
	Done      bool      `json:"done"`
	Priority  int       `json:"priority"` // 1..5
	CreatedAt time.Time `json:"created_at"`
}

// CreateProject درخواست ساخت — جدا از مدل خروجی (الگوی DTO ساده)
type CreateProject struct {
	Name        string `json:"name"`
	Description string `json:"description"`
	Owner       string `json:"owner"`
}

// UpdateProject درخواست تغییر — همه فیلدها اختیاری‌اند (pointer تا nil=بدون تغییر)
type UpdateProject struct {
	Name        *string `json:"name"`
	Description *string `json:"description"`
	Owner       *string `json:"owner"`
}

// CreateTask درخواست ساخت تسک
type CreateTask struct {
	Title    string `json:"title"`
	Priority int    `json:"priority"`
}

// Validate اعتبارسنجی ساخت پروژه — خطا به‌عنوان مقدار، فصل ۹
func (c CreateProject) Validate() error {
	if strings.TrimSpace(c.Name) == "" {
		return errors.New("فیلد name الزامی است")
	}
	if len(c.Name) > 100 {
		return errors.New("name حداکثر ۱۰۰ نویسه")
	}
	if len(c.Owner) > 50 {
		return errors.New("owner حداکثر ۵۰ نویسه")
	}
	return nil
}

// Validate اعتبارسنجی ساخت تسک
func (c CreateTask) Validate() error {
	if strings.TrimSpace(c.Title) == "" {
		return errors.New("فیلد title الزامی است")
	}
	if c.Priority < 1 || c.Priority > 5 {
		return errors.New("priority باید بین ۱ و ۵ باشد")
	}
	return nil
}
