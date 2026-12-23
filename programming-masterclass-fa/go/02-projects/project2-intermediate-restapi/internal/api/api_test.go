// api_test.go — تست HTTP کامل با net/http/httptest (بدون باز کردن پورت)
package api

import (
	"bytes"
	"encoding/json"
	"io"
	"net/http"
	"net/http/httptest"
	"path"
	"strconv"
	"strings"
	"testing"

	"restapi/internal/model"
	"restapi/internal/store"
)

// newTestServer یک mux کامل روی store تازه — هر تست ایزوله
func newTestServer() *httptest.Server {
	st := store.New()
	p, _ := st.CreateProject(model.CreateProject{Name: "پایه", Owner: "tester"})
	st.CreateTask(p.ID, model.CreateTask{Title: "تسک پایه", Priority: 2})
	return httptest.NewServer(NewMux(st))
}

// do helper: درخواست JSON با متد دلخواه
func do(t *testing.T, ts *httptest.Server, method, url string, body any) (*http.Response, string) {
	t.Helper()
	var rd *bytes.Reader
	if body != nil {
		b, _ := json.Marshal(body)
		rd = bytes.NewReader(b)
	} else {
		rd = bytes.NewReader(nil)
	}
	req, err := http.NewRequest(method, ts.URL+url, rd)
	if err != nil {
		t.Fatal(err)
	}
	if body != nil {
		req.Header.Set("Content-Type", "application/json")
	}
	resp, err := ts.Client().Do(req)
	if err != nil {
		t.Fatal(err)
	}
	defer resp.Body.Close()
	raw, err := io.ReadAll(resp.Body)
	if err != nil {
		t.Fatal(err)
	}
	return resp, string(raw)
}

func TestProjectsCRUDFlow(t *testing.T) {
	ts := newTestServer()
	defer ts.Close()

	// ۱) ساخت — 201
	resp, body := do(t, ts, "POST", "/api/projects",
		model.CreateProject{Name: "پروژه تست", Description: "از تست", Owner: "qa"})
	if resp.StatusCode != http.StatusCreated {
		t.Fatalf("create: status=%d body=%s", resp.StatusCode, body)
	}
	var created model.Project
	json.Unmarshal([]byte(body), &created)
	if created.ID == 0 || created.Name != "پروژه تست" {
		t.Fatalf("create body غلط: %s", body)
	}

	// ۲) فهرست — باید شامل هر دو باشد
	resp, body = do(t, ts, "GET", "/api/projects", nil)
	if resp.StatusCode != http.StatusOK {
		t.Fatalf("list: %d", resp.StatusCode)
	}
	var list []model.Project
	json.Unmarshal([]byte(body), &list)
	if len(list) != 2 {
		t.Fatalf("list len=%d; want 2", len(list))
	}

	// ۳) جزئیات
	resp, body = do(t, ts, "GET", path.Join("/api/projects", strconv.Itoa(created.ID)), nil)
	if resp.StatusCode != http.StatusOK || !strings.Contains(body, "پروژه تست") {
		t.Fatalf("get: %d %s", resp.StatusCode, body)
	}

	// ۴) PATCH
	newName := "نام ویرایش‌شده"
	resp, body = do(t, ts, "PATCH", path.Join("/api/projects", strconv.Itoa(created.ID)),
		model.UpdateProject{Name: &newName})
	if resp.StatusCode != http.StatusOK || !strings.Contains(body, newName) {
		t.Fatalf("patch: %d %s", resp.StatusCode, body)
	}

	// ۵) DELETE → 204، بعدش 404
	resp, _ = do(t, ts, "DELETE", path.Join("/api/projects", strconv.Itoa(created.ID)), nil)
	if resp.StatusCode != http.StatusNoContent {
		t.Fatalf("delete: %d", resp.StatusCode)
	}
	resp, _ = do(t, ts, "GET", path.Join("/api/projects", strconv.Itoa(created.ID)), nil)
	if resp.StatusCode != http.StatusNotFound {
		t.Fatalf("بعد از حذف: %d", resp.StatusCode)
	}
}

func TestTasksEndpoints(t *testing.T) {
	ts := newTestServer()
	defer ts.Close()

	// تسک تازه زیر پروژهٔ ۱
	resp, body := do(t, ts, "POST", "/api/projects/1/tasks",
		model.CreateTask{Title: "تسک تازه", Priority: 1})
	if resp.StatusCode != http.StatusCreated {
		t.Fatalf("create task: %d %s", resp.StatusCode, body)
	}
	var task model.Task
	json.Unmarshal([]byte(body), &task)

	// فهرست تسک‌های پروژه
	resp, body = do(t, ts, "GET", "/api/projects/1/tasks", nil)
	if resp.StatusCode != http.StatusOK || !strings.Contains(body, "تسک تازه") {
		t.Fatalf("list tasks: %d", resp.StatusCode)
	}

	// done
	resp, _ = do(t, ts, "PATCH", "/api/tasks/"+strconv.Itoa(task.ID), map[string]bool{"done": true})
	if resp.StatusCode != http.StatusOK {
		t.Fatalf("done: %d", resp.StatusCode)
	}

	// حذف
	resp, _ = do(t, ts, "DELETE", "/api/tasks/"+strconv.Itoa(task.ID), nil)
	if resp.StatusCode != http.StatusNoContent {
		t.Fatalf("del task: %d", resp.StatusCode)
	}
}

// TestErrorPaths — table-driven روی کدهای وضعیت
func TestErrorPaths(t *testing.T) {
	ts := newTestServer()
	defer ts.Close()

	tests := []struct {
		name       string
		method, ui string
		body       any
		want       int
	}{
		{"get missing", "GET", "/api/projects/999", nil, 404},
		{"bad id", "GET", "/api/projects/abc", nil, 400},
		{"invalid json", "POST", "/api/projects", "{bad json", 400},
		{"empty name", "POST", "/api/projects", model.CreateProject{}, 400},
		{"task on missing project", "POST", "/api/projects/999/tasks",
			model.CreateTask{Title: "x", Priority: 3}, 404},
		{"bad priority", "POST", "/api/projects/1/tasks",
			model.CreateTask{Title: "x", Priority: 9}, 400},
		{"unknown field", "POST", "/api/projects",
			map[string]any{"name": "x", "hokm": 1}, 400},
		{"method not allowed", "PUT", "/api/projects", nil, 405},
	}
	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			resp, body := do(t, ts, tt.method, tt.ui, tt.body)
			if resp.StatusCode != tt.want {
				t.Errorf("%s %s = %d; want %d (body: %s)", tt.method, tt.ui, resp.StatusCode, tt.want, body)
			}
		})
	}
}

func TestHealthAndStats(t *testing.T) {
	ts := newTestServer()
	defer ts.Close()

	resp, body := do(t, ts, "GET", "/api/health", nil)
	if resp.StatusCode != 200 || !strings.Contains(body, `"ok"`) {
		t.Fatalf("health: %d %s", resp.StatusCode, body)
	}
	resp, body = do(t, ts, "GET", "/api/stats", nil)
	if resp.StatusCode != 200 || !strings.Contains(body, "Projects") {
		t.Fatalf("stats: %d %s", resp.StatusCode, body)
	}
}
