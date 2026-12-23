// store_test.go — تست‌های table-driven برای منطق Store
package store

import (
	"errors"
	"path/filepath"
	"testing"

	"taski/internal/task"
)

// newTestStore یک Store تازه در tmp ساخته و برمی‌گرداند — هر تست ایزوله است
func newTestStore(t *testing.T) *Store {
	t.Helper() // خطاها به خط تست منتقل می‌شوند، نه helper
	return New(filepath.Join(t.TempDir(), "tasks.json"))
}

func TestAdd(t *testing.T) {
	tests := []struct {
		name     string
		title    string
		priority int
		wantID   int
		wantErr  bool
	}{
		{"valid", "خرید نان", 2, 1, false},
		{"empty title", "", 2, 0, true},
		{"priority zero", "تست", 0, 0, true},
		{"priority too big", "تست", 9, 0, true},
	}
	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			st := newTestStore(t)
			got, err := st.Add(tt.title, tt.priority, nil)
			if tt.wantErr {
				if err == nil {
					t.Fatalf("Add(%q,%d): خطا انتظار می‌رفت، نشد", tt.title, tt.priority)
				}
				return
			}
			if err != nil {
				t.Fatalf("Add(%q,%d): خطای غیرمنتظره: %v", tt.title, tt.priority, err)
			}
			if got.ID != tt.wantID {
				t.Errorf("ID = %d; want %d", got.ID, tt.wantID)
			}
			if got.Status != task.Todo {
				t.Errorf("Status = %q; want %q", got.Status, task.Todo)
			}
		})
	}
}

func TestMarkAndPersistence(t *testing.T) {
	st := newTestStore(t)
	tk1, _ := st.Add("اول", 1, nil)
	tk2, _ := st.Add("دوم", 3, nil)
	id2 := tk2.ID
	_ = tk1

	// done + بازگرداندن به todo
	if _, err := st.Mark(id2, task.Done); err != nil {
		t.Fatalf("Mark done: %v", err)
	}
	got, _ := st.Get(id2)
	if got.Status != task.Done || got.DoneAt == nil {
		t.Fatalf("بعد از done: status=%q doneAt=%v", got.Status, got.DoneAt)
	}
	if _, err := st.Mark(id2, task.Todo); err != nil {
		t.Fatalf("Mark back: %v", err)
	}
	got, _ = st.Get(id2)
	if got.DoneAt != nil {
		t.Errorf("DoneAt باید nil شود وقتی status != done")
	}

	// Save → یک Store تازه با همان مسیر باید همان چیز را Load کند
	if err := st.Save(); err != nil {
		t.Fatalf("Save: %v", err)
	}
	st2 := New(st.path)
	if err := st2.Load(); err != nil {
		t.Fatalf("Load: %v", err)
	}
	if st2.Count() != 2 {
		t.Fatalf("بعد از Load: count=%d; want 2", st2.Count())
	}
	// ID های جدید نباید با قبلی‌ها تداخل کنند
	n, err := st2.Add("سوم", 2, nil)
	if err != nil || n.ID != 3 {
		t.Errorf("بعد از Load، ID بعدی باید ۳ باشد؛ got %d err=%v", n.ID, err)
	}
}

func TestNotFound(t *testing.T) {
	st := newTestStore(t)
	_, err := st.Get(99)
	if !errors.Is(err, ErrNotFound) {
		t.Errorf("Get(99): err=%v; want ErrNotFound در زنجیره", err)
	}
}

func TestDelete(t *testing.T) {
	st := newTestStore(t)
	for _, title := range []string{"الف", "ب", "ج"} {
		st.Add(title, 3, nil)
	}
	if _, err := st.Delete(2); err != nil {
		t.Fatalf("Delete(2): %v", err)
	}
	if st.Count() != 2 {
		t.Errorf("بعد از حذف count=%d; want 2", st.Count())
	}
	if _, err := st.Get(2); !errors.Is(err, ErrNotFound) {
		t.Errorf("تسک حذف‌شده باید NotFound بدهد؛ got %v", err)
	}
}

func TestSearch(t *testing.T) {
	st := newTestStore(t)
	st.Add("یادگیری Go concurrency", 2, []string{"go"})
	st.Add("خرید شیر", 4, []string{"خوراک"})
	st.Add("Go کتاب بخوان", 3, []string{"book"})

	tests := []struct {
		query string
		want  int
	}{
		{"go", 2},
		{"شیر", 1},
		{"یادگیری", 1},
		{"", 3},
		{"چهیزی‌که‌نیست", 0},
	}
	for _, tt := range tests {
		got := st.Search(tt.query)
		if len(got) != tt.want {
			t.Errorf("Search(%q) = %d نتیجه; want %d", tt.query, len(got), tt.want)
		}
	}
}

func TestLoadMissingFileOK(t *testing.T) {
	st := New(filepath.Join(t.TempDir(), "nope.json"))
	if err := st.Load(); err != nil {
		t.Errorf("Load نبودن فایل باید خطا ندهد: %v", err)
	}
	if st.Count() != 0 {
		t.Errorf("شروع باید خالی باشد")
	}
}

func TestParseID(t *testing.T) {
	tests := []struct {
		in      string
		want    int
		wantErr bool
	}{
		{"42", 42, false},
		{"1", 1, false},
		{"0", 0, true},
		{"-3", 0, true},
		{"abc", 0, true},
		{"", 0, true},
	}
	for _, tt := range tests {
		got, err := ParseID(tt.in)
		if tt.wantErr != (err != nil) {
			t.Errorf("ParseID(%q): err=%v; wantErr=%v", tt.in, err, tt.wantErr)
			continue
		}
		if !tt.wantErr && got != tt.want {
			t.Errorf("ParseID(%q) = %d; want %d", tt.in, got, tt.want)
		}
	}
}
