// درس ۲۳: Event Bus (#11-13, #182) و Queue/Worker (#169-171, #174)
// اجرا: go run examples/23_events_queue.go
//
// Event Bus = انتشار رویداد به شنونده‌ها (Observer) با goroutineها و channelها.
// Queue = کارهای سنگین را به «بعداً» واگذار می‌کنیم؛ worker با retry اجرایشان می‌کند.

package main

import (
	"fmt"
	"math/rand"
	"time"
)

// Event: نام رویداد + بار (payload)
type Event struct {
	Name    string
	Payload map[string]any
}

type Handler func(e Event)

// EventBus: نگهداری شنونده‌ها و انتشار با یک goroutine داخلی
type EventBus struct {
	handlers map[string][]Handler
	queue    chan Event // صف داخلی رویدادها
}

func NewEventBus() *EventBus {
	bus := &EventBus{
		handlers: map[string][]Handler{},
		queue:    make(chan Event, 64),
	}
	return bus
}

// Listen: ثبت شنونده (Observer #13)
func (b *EventBus) Listen(name string, h Handler) {
	b.handlers[name] = append(b.handlers[name], h)
}

// Publish: رویداد را در صف می‌گذارد؛ حلقه‌ی داخلی آن را پخش می‌کند
func (b *EventBus) Publish(name string, payload map[string]any) {
	b.queue <- Event{Name: name, Payload: payload}
}

// Run: worker داخلی — تا بسته شدن کانال به پخش ادامه می‌دهد
func (b *EventBus) Run() <-chan struct{} {
	done := make(chan struct{})
	go func() {
		for e := range b.queue { // تا close(b.queue)
			for _, h := range b.handlers[e.Name] {
				h(e) // شنونده‌ها همان‌جا اجرا می‌شوند؛ کار سنگین → Job Queue
			}
		}
		close(done)
	}()
	return done
}

// --- Job Queue با Retry (#169, #170, #174) ---

type Job struct {
	Name     string
	Payload  map[string]any
	Attempts int
	MaxRetry int
}

type JobQueue struct {
	jobs     chan Job
	handlers map[string]func(Job) error
	failed   []Job // Failed Job Manager #175
}

func NewJobQueue(size int) *JobQueue {
	return &JobQueue{jobs: make(chan Job, size), handlers: map[string]func(Job) error{}}
}

func (q *JobQueue) Handle(name string, h func(Job) error) { q.handlers[name] = h }

func (q *JobQueue) Push(name string, payload map[string]any) {
	q.jobs <- Job{Name: name, Payload: payload, MaxRetry: 3}
}

// Work: worker تا خالی شدن صف کارها را با retry اجرا می‌کند (#171)
func (q *JobQueue) Work() {
	for len(q.jobs) > 0 {
		job := <-q.jobs
		if err := q.tryRun(job); err != nil {
			job.Attempts++
			if job.Attempts < job.MaxRetry {
				fmt.Printf("  ⏳ job «%s» شکست (%v) — تلاش %d/%d\n", job.Name, err, job.Attempts, job.MaxRetry)
				q.jobs <- job // دوباره صف (Retry #174)
				time.Sleep(20 * time.Millisecond)
			} else {
				fmt.Printf("  ⛔ job «%s» برای همیشه شکست خورد → failed jobs\n", job.Name)
				q.failed = append(q.failed, job) // #175
			}
		}
	}
}

func (q *JobQueue) tryRun(job Job) error {
	h, ok := q.handlers[job.Name]
	if !ok {
		return fmt.Errorf("هندلری برای «%s» ثبت نشده", job.Name)
	}
	return h(job)
}

func main() {
	// ۱) Event Bus — شنونده‌ها
	bus := NewEventBus()
	bus.Listen("user.registered", func(e Event) {
		fmt.Println("📧 رویداد user.registered → ایمیل خوش‌آمد به", e.Payload["email"])
	})
	bus.Listen("user.registered", func(e Event) {
		fmt.Println("📊 رویداد user.registered → آمار کاربران +۱")
	})
	bus.Listen("article.published", func(e Event) {
		fmt.Println("🔔 رویداد article.published → اعلان برای دنبال‌کنندگان:", e.Payload["slug"])
	})

	done := bus.Run()
	bus.Publish("user.registered", map[string]any{"email": "sara@mini.dev"})
	bus.Publish("article.published", map[string]any{"slug": "amoozesh-go"})
	close(bus.queue)
	<-done // منتظر پردازش همه رویدادها

	// ۲) Job Queue — کار سنگین با retry
	queue := NewJobQueue(32)
	attempt := 0
	queue.Handle("send.welcome.email", func(j Job) error {
		attempt++
		if attempt < 3 && rand.Intn(2) == 0 { // دو بار اول شبیه‌سازی خطای شبکه
			return fmt.Errorf("خطای موقت شبکه")
		}
		fmt.Printf("  ✅ job «%s» به %s رسید (تلاش %d)\n", j.Name, j.Payload["email"], attempt)
		return nil
	})
	queue.Handle("generate.thumbnail", func(j Job) error {
		fmt.Printf("  ✅ job «%s» برای مقاله %v ساخته شد\n", j.Name, j.Payload["articleID"])
		return nil
	})

	fmt.Println("\n— پردازش صف کارها (Worker) —")
	queue.Push("send.welcome.email", map[string]any{"email": "ali@mini.dev"})
	queue.Push("generate.thumbnail", map[string]any{"articleID": 7})
	queue.Work()

	fmt.Println("کارهای شکست‌خورده‌ی نهایی:", len(queue.failed))
}
