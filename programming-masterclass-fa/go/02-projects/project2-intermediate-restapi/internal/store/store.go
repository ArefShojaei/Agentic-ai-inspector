// Package store — ذخیره‌گاه درون‌حافظه‌ای با محافظت RWMutex
// درخواست‌های HTTP هرکدام goroutine خودشان را دارند → هر state مشترک باید sync شود
package store

import (
	"errors"
	"fmt"
	"sort"
	"sync"

	"restapi/internal/model"
)

// ErrNotFound — sentinel قابل چک با errors.Is
var ErrNotFound = errors.New("یافت نشد")

// Store ایمن برای استفادهٔ هم‌زمان از چند goroutine
type Store struct {
	mu         sync.RWMutex // RWMutex: چند خوانندهٔ هم‌زمان، یک نویسنده
	projects   map[int]model.Project
	tasks      map[int]model.Task
	nextProjID int
	nextTaskID int
}

// New یک Store خالی می‌سازد — zero-ish value با map های آماده
func New() *Store {
	return &Store{
		projects:   make(map[int]model.Project),
		tasks:      make(map[int]model.Task),
		nextProjID: 1,
		nextTaskID: 1,
	}
}

// ---- projects -------------------------------------------------------------

// CreateProject پروژهٔ تازه می‌سازد
func (s *Store) CreateProject(in model.CreateProject) (model.Project, error) {
	if err := in.Validate(); err != nil {
		return model.Project{}, err
	}
	s.mu.Lock() // نوشتن → Lock کامل
	defer s.mu.Unlock()
	p := model.Project{
		ID:          s.nextProjID,
		Name:        in.Name,
		Description: in.Description,
		Owner:       in.Owner,
		CreatedAt:   now(),
	}
	s.nextProjID++
	s.projects[p.ID] = p
	return p, nil
}

// ListProjects همهٔ پروژه‌ها مرتب‌شده بر اساس ID
func (s *Store) ListProjects() []model.Project {
	s.mu.RLock() // فقط خواندن → RLock؛ خواننده‌های هم‌زمان بلاک یکدیگر نیستند
	defer s.mu.RUnlock()
	out := make([]model.Project, 0, len(s.projects))
	for _, p := range s.projects {
		out = append(out, p)
	}
	sort.Slice(out, func(i, j int) bool { return out[i].ID < out[j].ID })
	return out
}

// GetProject یک پروژه
func (s *Store) GetProject(id int) (model.Project, error) {
	s.mu.RLock()
	defer s.mu.RUnlock()
	p, ok := s.projects[id]
	if !ok {
		return model.Project{}, fmt.Errorf("project %d: %w", id, ErrNotFound)
	}
	return p, nil
}

// UpdateProject تغییر جزئی — فقط فیلدهای غیر-nil
func (s *Store) UpdateProject(id int, in model.UpdateProject) (model.Project, error) {
	s.mu.Lock()
	defer s.mu.Unlock()
	p, ok := s.projects[id]
	if !ok {
		return model.Project{}, fmt.Errorf("project %d: %w", id, ErrNotFound)
	}
	if in.Name != nil {
		if *in.Name == "" {
			return model.Project{}, errors.New("name نمی‌تواند خالی شود")
		}
		p.Name = *in.Name
	}
	if in.Description != nil {
		p.Description = *in.Description
	}
	if in.Owner != nil {
		p.Owner = *in.Owner
	}
	s.projects[id] = p
	return p, nil
}

// DeleteProject پروژه و همهٔ تسک‌هایش را حذف می‌کند
func (s *Store) DeleteProject(id int) error {
	s.mu.Lock()
	defer s.mu.Unlock()
	if _, ok := s.projects[id]; !ok {
		return fmt.Errorf("project %d: %w", id, ErrNotFound)
	}
	delete(s.projects, id)
	for tid, t := range s.tasks {
		if t.ProjectID == id {
			delete(s.tasks, tid)
		}
	}
	return nil
}

// ---- tasks ----------------------------------------------------------------

// CreateTask تسک تازه زیر یک پروژه
func (s *Store) CreateTask(projectID int, in model.CreateTask) (model.Task, error) {
	if err := in.Validate(); err != nil {
		return model.Task{}, err
	}
	s.mu.Lock()
	defer s.mu.Unlock()
	if _, ok := s.projects[projectID]; !ok {
		return model.Task{}, fmt.Errorf("project %d: %w", projectID, ErrNotFound)
	}
	t := model.Task{
		ID:        s.nextTaskID,
		ProjectID: projectID,
		Title:     in.Title,
		Priority:  in.Priority,
		CreatedAt: now(),
	}
	s.nextTaskID++
	s.tasks[t.ID] = t
	return t, nil
}

// ListTasks تسک‌های یک پروژه (اولویت سپس زمان)
func (s *Store) ListTasks(projectID int) ([]model.Task, error) {
	s.mu.RLock()
	defer s.mu.RUnlock()
	if _, ok := s.projects[projectID]; !ok {
		return nil, fmt.Errorf("project %d: %w", projectID, ErrNotFound)
	}
	out := []model.Task{}
	for _, t := range s.tasks {
		if t.ProjectID == projectID {
			out = append(out, t)
		}
	}
	sort.Slice(out, func(i, j int) bool {
		if out[i].Priority != out[j].Priority {
			return out[i].Priority < out[j].Priority
		}
		return out[i].CreatedAt.Before(out[j].CreatedAt)
	})
	return out, nil
}

// SetTaskDone وضعیت انجام یک تسک
func (s *Store) SetTaskDone(taskID int, done bool) (model.Task, error) {
	s.mu.Lock()
	defer s.mu.Unlock()
	t, ok := s.tasks[taskID]
	if !ok {
		return model.Task{}, fmt.Errorf("task %d: %w", taskID, ErrNotFound)
	}
	t.Done = done
	s.tasks[taskID] = t
	return t, nil
}

// DeleteTask حذف یک تسک
func (s *Store) DeleteTask(taskID int) error {
	s.mu.Lock()
	defer s.mu.Unlock()
	if _, ok := s.tasks[taskID]; !ok {
		return fmt.Errorf("task %d: %w", taskID, ErrNotFound)
	}
	delete(s.tasks, taskID)
	return nil
}

// Stats برای داشبورد
type Stats struct {
	Projects   int
	Tasks      int
	Done       int
	InProgress int
}

// Stats شمارش کلی
func (s *Store) Stats() Stats {
	s.mu.RLock()
	defer s.mu.RUnlock()
	st := Stats{Projects: len(s.projects), Tasks: len(s.tasks)}
	for _, t := range s.tasks {
		if t.Done {
			st.Done++
		} else {
			st.InProgress++
		}
	}
	return st
}
