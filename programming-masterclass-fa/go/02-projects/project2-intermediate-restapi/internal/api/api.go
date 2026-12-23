// Package api — REST endpoints با mux الگوی Go 1.22 (متد + مسیر + {id})
package api

import (
	"encoding/json"
	"errors"
	"net/http"
	"strconv"
	"time"

	"restapi/internal/model"
	"restapi/internal/store"
)

// API مجموعهٔ handler های JSON؛ وابستگی‌اش Store است (تزریق برای تست)
type API struct {
	store *store.Store
}

// NewMux مسیریاب کامل API را می‌سازد — فقط stdlib net/http
// الگوی "GET /api/projects/{id}": متد + مسیر + متغیر مسیر
func NewMux(st *store.Store) *http.ServeMux {
	a := &API{store: st}
	mux := http.NewServeMux()

	mux.HandleFunc("GET /api/health", a.health)
	mux.HandleFunc("GET /api/stats", a.stats)

	mux.HandleFunc("GET /api/projects", a.listProjects)
	mux.HandleFunc("POST /api/projects", a.createProject)
	mux.HandleFunc("GET /api/projects/{id}", a.getProject)
	mux.HandleFunc("PATCH /api/projects/{id}", a.updateProject)
	mux.HandleFunc("DELETE /api/projects/{id}", a.deleteProject)
	mux.HandleFunc("GET /api/projects/{id}/tasks", a.listTasks)
	mux.HandleFunc("POST /api/projects/{id}/tasks", a.createTask)
	mux.HandleFunc("PATCH /api/tasks/{id}", a.setTaskDone)
	mux.HandleFunc("DELETE /api/tasks/{id}", a.deleteTask)

	return mux
}

// ---- helpers ---------------------------------------------------------------

// writeJSON خروجی استاندارد JSON با content-type — انکودر روی ResponseWriter می‌نویسد
func writeJSON(w http.ResponseWriter, status int, v any) {
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.WriteHeader(status)
	enc := json.NewEncoder(w)
	enc.SetIndent("", "  ")
	if err := enc.Encode(v); err != nil {
		// اگر بعد از WriteHeader خطا خورد فقط لاگ می‌کنیم؛ هدر رفته است
		http.Error(w, `{"error":"encode"}`+"\n", http.StatusInternalServerError)
	}
}

// writeErr شکل استاندارد خطای JSON — {"error": "..."}
func writeErr(w http.ResponseWriter, status int, err error) {
	writeJSON(w, status, map[string]string{"error": err.Error()})
}

// decodeJSON ورودی محدود (DisallowUnknownFields برای strictness) و یک‌بار‌مصرف
func decodeJSON(w http.ResponseWriter, r *http.Request, v any) error {
	dec := json.NewDecoder(r.Body)
	dec.DisallowUnknownFields()
	if err := dec.Decode(v); err != nil {
		return errors.New("JSON نامعتبر: " + err.Error())
	}
	return nil
}

// pathInt متغیر مسیر {id} را به int تبدیل می‌کند — r.PathValue (Go 1.22)
func pathInt(r *http.Request, name string) (int, error) {
	v := r.PathValue(name)
	n, err := strconv.Atoi(v)
	if err != nil || n <= 0 {
		return 0, errors.New("شناسه باید عدد مثبت باشد")
	}
	return n, nil
}

// ---- handlers ---------------------------------------------------------------

func (a *API) health(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, http.StatusOK, map[string]string{
		"status": "ok",
		"time":   time.Now().Format(time.RFC3339),
	})
}

func (a *API) stats(w http.ResponseWriter, r *http.Request) {
	s := a.store.Stats()
	writeJSON(w, http.StatusOK, s)
}

func (a *API) listProjects(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, http.StatusOK, a.store.ListProjects())
}

func (a *API) createProject(w http.ResponseWriter, r *http.Request) {
	var in model.CreateProject
	if err := decodeJSON(w, r, &in); err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	p, err := a.store.CreateProject(in)
	if err != nil {
		writeErr(w, http.StatusBadRequest, err) // خطای validation = 400
		return
	}
	writeJSON(w, http.StatusCreated, p) // 201 Created — idiom REST
}

func (a *API) getProject(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	p, err := a.store.GetProject(id)
	if errors.Is(err, store.ErrNotFound) {
		writeErr(w, http.StatusNotFound, err)
		return
	}
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	writeJSON(w, http.StatusOK, p)
}

func (a *API) updateProject(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	var in model.UpdateProject
	if err := decodeJSON(w, r, &in); err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	p, err := a.store.UpdateProject(id, in)
	if errors.Is(err, store.ErrNotFound) {
		writeErr(w, http.StatusNotFound, err)
		return
	}
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	writeJSON(w, http.StatusOK, p)
}

func (a *API) deleteProject(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	if err := a.store.DeleteProject(id); err != nil {
		if errors.Is(err, store.ErrNotFound) {
			writeErr(w, http.StatusNotFound, err)
			return
		}
		writeErr(w, http.StatusInternalServerError, err)
		return
	}
	w.WriteHeader(http.StatusNoContent) // 204 — حذف موفق بدون بدنه
}

func (a *API) listTasks(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	tasks, err := a.store.ListTasks(id)
	if errors.Is(err, store.ErrNotFound) {
		writeErr(w, http.StatusNotFound, err)
		return
	}
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	writeJSON(w, http.StatusOK, tasks)
}

func (a *API) createTask(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	var in model.CreateTask
	if err := decodeJSON(w, r, &in); err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	t, err := a.store.CreateTask(id, in)
	if errors.Is(err, store.ErrNotFound) {
		writeErr(w, http.StatusNotFound, err)
		return
	}
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	writeJSON(w, http.StatusCreated, t)
}

func (a *API) setTaskDone(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	var in struct {
		Done bool `json:"done"`
	}
	if err := decodeJSON(w, r, &in); err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	t, err := a.store.SetTaskDone(id, in.Done)
	if errors.Is(err, store.ErrNotFound) {
		writeErr(w, http.StatusNotFound, err)
		return
	}
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	writeJSON(w, http.StatusOK, t)
}

func (a *API) deleteTask(w http.ResponseWriter, r *http.Request) {
	id, err := pathInt(r, "id")
	if err != nil {
		writeErr(w, http.StatusBadRequest, err)
		return
	}
	if err := a.store.DeleteTask(id); err != nil {
		if errors.Is(err, store.ErrNotFound) {
			writeErr(w, http.StatusNotFound, err)
			return
		}
		writeErr(w, http.StatusInternalServerError, err)
		return
	}
	w.WriteHeader(http.StatusNoContent)
}
