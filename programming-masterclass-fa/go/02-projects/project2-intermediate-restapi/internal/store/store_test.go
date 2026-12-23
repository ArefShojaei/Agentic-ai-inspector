// store_test.go — تست هم‌گامی (با -race) و CRUD
package store

import (
	"errors"
	"sync"
	"testing"

	"restapi/internal/model"
)

func TestProjectCRUD(t *testing.T) {
	st := New()
	p, err := st.CreateProject(model.CreateProject{Name: "پروژه", Owner: "علی"})
	if err != nil {
		t.Fatalf("create: %v", err)
	}
	if p.ID == 0 {
		t.Fatal("ID باید تخصیص یابد")
	}

	got, err := st.GetProject(p.ID)
	if err != nil || got.Name != "پروژه" {
		t.Fatalf("get: %v %+v", err, got)
	}

	// update با pointer field — فقط name تغییر می‌کند
	newName := "نام جدید"
	up, err := st.UpdateProject(p.ID, model.UpdateProject{Name: &newName})
	if err != nil || up.Name != "نام جدید" || up.Owner != "علی" {
		t.Fatalf("update: %v %+v", err, up)
	}

	if err := st.DeleteProject(p.ID); err != nil {
		t.Fatalf("delete: %v", err)
	}
	if _, err := st.GetProject(p.ID); !errors.Is(err, ErrNotFound) {
		t.Fatalf("بعد از حذف باید ErrNotFound بدهد: %v", err)
	}
}

func TestValidation(t *testing.T) {
	st := New()
	if _, err := st.CreateProject(model.CreateProject{}); err == nil {
		t.Error("name خالی باید خطا بدهد")
	}
	if _, err := st.CreateTask(1, model.CreateTask{Title: "x", Priority: 0}); err == nil {
		t.Error("priority نامعتبر باید خطا بدهد")
	}
}

func TestTasksAndCascadeDelete(t *testing.T) {
	st := New()
	p, _ := st.CreateProject(model.CreateProject{Name: "p"})
	t1, _ := st.CreateTask(p.ID, model.CreateTask{Title: "یک", Priority: 1})
	t2, _ := st.CreateTask(p.ID, model.CreateTask{Title: "دو", Priority: 2})
	t3, _ := st.CreateTask(p.ID, model.CreateTask{Title: "سه", Priority: 1})

	// مرتب‌سازی: اولویت یکسان → زمان؛ اولویت متفاوت → اولویت
	tasks, _ := st.ListTasks(p.ID)
	if len(tasks) != 3 || tasks[0].ID != t1.ID || tasks[1].ID != t3.ID {
		t.Fatalf("ترتیب تسک‌ها غلط: %v", tasks)
	}

	if _, err := st.SetTaskDone(t2.ID, true); err != nil {
		t.Fatalf("done: %v", err)
	}
	got, _ := st.ListTasks(p.ID)
	for _, tk := range got {
		if tk.ID == t2.ID && !tk.Done {
			t.Fatal("باید done باشد")
		}
	}

	// حذف پروژه → تسک‌ها هم بروند (cascade)
	if err := st.DeleteProject(p.ID); err != nil {
		t.Fatalf("delete project: %v", err)
	}
	if _, err := st.SetTaskDone(t1.ID, true); !errors.Is(err, ErrNotFound) {
		t.Fatalf("تسک باید با پروژه حذف شده باشد: %v", err)
	}
	_ = t3
}

// TestConcurrentAccess — با go test -race واقعاً race ها را می‌گیرد
func TestConcurrentAccess(t *testing.T) {
	st := New()
	const workers = 16
	const perWorker = 25

	var wg sync.WaitGroup
	for w := 0; w < workers; w++ {
		wg.Add(1)
		go func() {
			defer wg.Done()
			for i := 0; i < perWorker; i++ {
				p, err := st.CreateProject(model.CreateProject{Name: "p"})
				if err != nil {
					t.Errorf("create: %v", err)
					return
				}
				st.CreateTask(p.ID, model.CreateTask{Title: "t", Priority: 3})
				st.ListProjects() // RLock path
				st.Stats()
			}
		}()
	}
	wg.Wait()

	if got := st.Stats(); got.Projects != workers*perWorker {
		t.Errorf("projects=%d; want %d", got.Projects, workers*perWorker)
	}
}
