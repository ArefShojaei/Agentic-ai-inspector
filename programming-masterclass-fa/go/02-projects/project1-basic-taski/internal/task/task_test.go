// task_test.go — تست مدل تسک
package task

import "testing"

func TestStatusValid(t *testing.T) {
	tests := []struct {
		s    Status
		want bool
	}{
		{Todo, true},
		{Doing, true},
		{Done, true},
		{Archived, true},
		{Status("bogus"), false},
		{Status(""), false},
	}
	for _, tt := range tests {
		if got := tt.s.Valid(); got != tt.want {
			t.Errorf("%q.Valid() = %v; want %v", tt.s, got, tt.want)
		}
	}
}

func TestMatches(t *testing.T) {
	tk := Task{Title: "Learn Go Concurrency", Tags: []string{"go", "edu"}}
	tests := []struct {
		q    string
		want bool
	}{
		{"go", true},
		{"GO", true},  // case-insensitive
		{"edu", true}, // داخل تگ‌ها
		{"rust", false},
		{"", true}, // کوئری خالی = همه
		{"concurrency", true},
	}
	for _, tt := range tests {
		if got := tk.Matches(tt.q); got != tt.want {
			t.Errorf("Matches(%q) = %v; want %v", tt.q, got, tt.want)
		}
	}
}
