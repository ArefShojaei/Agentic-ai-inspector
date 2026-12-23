// Package web — داشبورد HTML با html/template
// قالب‌ها با //go:embed داخل binary جمع می‌شوند — deploy تک‌فایلی
package web

import (
	"embed"
	"html/template"
	"net/http"
	"strconv"

	"restapi/internal/model"
	"restapi/internal/store"
)

//go:embed templates/*.html
var tplFS embed.FS

// Server وابستگی‌اش Store است؛ قالب یک‌بار parse می‌شود
type Server struct {
	store *store.Store
	tpl   *template.Template
}

// New قالب‌ها را از embed خوانده و Server می‌سازد
func New(st *store.Store) (*Server, error) {
	tpl, err := template.ParseFS(tplFS, "templates/*.html")
	if err != nil {
		return nil, err
	}
	return &Server{store: st, tpl: tpl}, nil
}

// Mux مسیرهای HTML — بدون توکن (دموی داخلی) ولی زیر Logger/Recover
func (s *Server) Mux() *http.ServeMux {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /{$}", s.home) // فقط دقیقاً /
	mux.HandleFunc("GET /projects", s.list)
	mux.HandleFunc("POST /projects", s.create)
	mux.HandleFunc("GET /projects/{id}", s.detail)
	mux.HandleFunc("POST /projects/{id}/delete", s.deleteProject)
	mux.HandleFunc("POST /projects/{id}/tasks", s.createTask)
	mux.HandleFunc("POST /tasks/{id}/done", s.taskDone)
	mux.HandleFunc("POST /tasks/{id}/reopen", s.taskReopen)
	mux.HandleFunc("POST /tasks/{id}/delete", s.taskDelete)
	return mux
}

// render اجرای قالب + خطای ۵۰۰ در صورت خرابی — هیچ panic ای به بیرون نمی‌رود
func (s *Server) render(w http.ResponseWriter, name string, data any) {
	w.Header().Set("Content-Type", "text/html; charset=utf-8")
	if err := s.tpl.ExecuteTemplate(w, name, data); err != nil {
		http.Error(w, "خطای رندر قالب", http.StatusInternalServerError)
	}
}

func (s *Server) home(w http.ResponseWriter, r *http.Request) {
	http.Redirect(w, r, "/projects", http.StatusFound)
}

type indexView struct {
	Title      string
	Projects   []model.Project
	TaskCounts map[int]int
	Stats      store.Stats
}

func (s *Server) list(w http.ResponseWriter, r *http.Request) {
	projects := s.store.ListProjects()
	counts := make(map[int]int, len(projects))
	for _, p := range projects {
		tasks, err := s.store.ListTasks(p.ID)
		if err == nil {
			counts[p.ID] = len(tasks)
		}
	}
	s.render(w, "layout.html", indexView{
		Title:      "پروژه‌ها",
		Projects:   projects,
		TaskCounts: counts,
		Stats:      s.store.Stats(),
	})
}

func (s *Server) create(w http.ResponseWriter, r *http.Request) {
	// r.ParseForm برای فرم‌های HTML — همان decode ولی application/x-www-form-urlencoded
	if err := r.ParseForm(); err != nil {
		http.Error(w, "فرم نامعتبر", http.StatusBadRequest)
		return
	}
	in := model.CreateProject{
		Name:        r.PostFormValue("name"),
		Description: r.PostFormValue("description"),
		Owner:       r.PostFormValue("owner"),
	}
	if _, err := s.store.CreateProject(in); err != nil {
		http.Error(w, err.Error(), http.StatusBadRequest)
		return
	}
	http.Redirect(w, r, "/projects", http.StatusSeeOther) // POST/Redirect/GET — ضد refresh
}

type detailView struct {
	Title   string
	Project model.Project
	Tasks   []model.Task
}

func (s *Server) detail(w http.ResponseWriter, r *http.Request) {
	id, err := strconv.Atoi(r.PathValue("id"))
	if err != nil || id <= 0 {
		http.Error(w, "شناسه نامعتبر", http.StatusBadRequest)
		return
	}
	p, err := s.store.GetProject(id)
	if err != nil {
		http.NotFound(w, r)
		return
	}
	tasks, err := s.store.ListTasks(id)
	if err != nil {
		http.NotFound(w, r)
		return
	}
	s.render(w, "layout.html", detailView{Title: p.Name, Project: p, Tasks: tasks})
}

func (s *Server) deleteProject(w http.ResponseWriter, r *http.Request) {
	id, err := strconv.Atoi(r.PathValue("id"))
	if err == nil {
		_ = s.store.DeleteProject(id) // نبودنش هم مشکلی ندارد
	}
	http.Redirect(w, r, "/projects", http.StatusSeeOther)
}

func (s *Server) createTask(w http.ResponseWriter, r *http.Request) {
	id, err := strconv.Atoi(r.PathValue("id"))
	if err != nil {
		http.Error(w, "شناسه نامعتبر", http.StatusBadRequest)
		return
	}
	if err := r.ParseForm(); err != nil {
		http.Error(w, "فرم نامعتبر", http.StatusBadRequest)
		return
	}
	pri, _ := strconv.Atoi(r.PostFormValue("priority"))
	if pri == 0 {
		pri = 3
	}
	in := model.CreateTask{Title: r.PostFormValue("title"), Priority: pri}
	if _, err := s.store.CreateTask(id, in); err != nil {
		http.Error(w, err.Error(), http.StatusBadRequest)
		return
	}
	http.Redirect(w, r, "/projects/"+strconv.Itoa(id), http.StatusSeeOther)
}

func (s *Server) taskDone(w http.ResponseWriter, r *http.Request) {
	s.setDone(w, r, true)
}

func (s *Server) taskReopen(w http.ResponseWriter, r *http.Request) {
	s.setDone(w, r, false)
}

func (s *Server) setDone(w http.ResponseWriter, r *http.Request, done bool) {
	id, err := strconv.Atoi(r.PathValue("id"))
	if err != nil {
		http.Error(w, "شناسه نامعتبر", http.StatusBadRequest)
		return
	}
	t, err := s.store.SetTaskDone(id, done)
	if err != nil {
		http.NotFound(w, r)
		return
	}
	http.Redirect(w, r, "/projects/"+strconv.Itoa(t.ProjectID), http.StatusSeeOther)
}

func (s *Server) taskDelete(w http.ResponseWriter, r *http.Request) {
	id, err := strconv.Atoi(r.PathValue("id"))
	if err != nil {
		http.Error(w, "شناسه نامعتبر", http.StatusBadRequest)
		return
	}
	// برای redirect بعد از حذف، project_id لازم است → اول بگیر، بعد حذف کن
	t, err := s.store.SetTaskDone(id, false) // فقط خواندن projectID — ساده‌ترین راه
	if err != nil {
		http.NotFound(w, r)
		return
	}
	_ = s.store.DeleteTask(id)
	http.Redirect(w, r, "/projects/"+strconv.Itoa(t.ProjectID), http.StatusSeeOther)
}
