// ch10_mutex.go — mutex: ساختار دادهٔ هم‌گام + RWMutex
package main

import (
	"fmt"
	"sync"
)

// SafeCounter: map مشترک با محافظت mutex — الگوی استاندارد
type SafeCounter struct {
	mu     sync.Mutex // zero value آماده است؛ کپی ممنوع!
	counts map[string]int
}

func NewSafeCounter() *SafeCounter {
	return &SafeCounter{counts: make(map[string]int)} // map باید ساخته شود
}

func (c *SafeCounter) Inc(key string) {
	c.mu.Lock()
	defer c.mu.Unlock() // قاعده: unlock با defer هم‌جای lock
	c.counts[key]++
}

func (c *SafeCounter) Get(key string) int {
	c.mu.Lock()
	defer c.mu.Unlock()
	return c.counts[key]
}

// Stats با RLock — چند خوانندهٔ هم‌زمان مجازند
func (c *SafeCounter) Snapshot() map[string]int {
	c.mu.Lock()
	defer c.mu.Unlock()
	out := make(map[string]int, len(c.counts))
	for k, v := range c.counts {
		out[k] = v
	}
	return out // کپی برگردان — نه map مشترک!
}

func main() {
	c := NewSafeCounter()
	var wg sync.WaitGroup
	words := []string{"go", "rust", "go", "python", "go"}
	for _, w := range words {
		wg.Add(1)
		go func(w string) {
			defer wg.Done()
			c.Inc(w)
		}(w)
	}
	wg.Wait()
	fmt.Println("فراوانی:", c.Snapshot())
	fmt.Println("go:", c.Get("go"))
}
