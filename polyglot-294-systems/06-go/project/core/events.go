// Event Bus (#11-13, #182) + Audit Trail (#49) + Queue/Job/Retry (#169-175):
// همگی با goroutine و channel — هم‌زمانی به سبک Go.
package core

import (
	"fmt"
	"time"
)

// Event: رویداد با نام و بار
type Event struct {
	Name      string
	Payload   map[string]any
	Timestamp time.Time
}

type Handler func(Event)

// EventBus (#12 Dispatcher): صف داخلی + goroutine پخش‌کننده
type EventBus struct {
	handlers map[string][]Handler
	queue    chan Event
	Audit    []Event // ردپای رویدادها برای گزارش دمو (#49)
}

func NewEventBus() *EventBus {
	return &EventBus{handlers: map[string][]Handler{}, queue: make(chan Event, 128)}
}

func (b *EventBus) Listen(name string, h Handler) {
	b.handlers[name] = append(b.handlers[name], h)
}

// On: نام‌گذاری آشنا برای Listen (مثل JS)
func (b *EventBus) On(name string, h Handler) { b.Listen(name, h) }

func (b *EventBus) Publish(name string, payload map[string]any) {
	b.queue <- Event{Name: name, Payload: payload, Timestamp: time.Now()}
}

// Run: worker پخش رویداد — خروجی کانال پایان
func (b *EventBus) Run() <-chan struct{} {
	done := make(chan struct{})
	go func() {
		for e := range b.queue {
			b.Audit = append(b.Audit, e)
			for _, h := range b.handlers[e.Name] {
				h(e)
			}
		}
		close(done)
	}()
	return done
}

func (b *EventBus) Stop() { close(b.queue) }

// --- Queue / Job / Worker / Retry ---

// Job: یک واحد کار (#170)
type Job struct {
	Name     string
	Payload  map[string]any
	Attempts int
	MaxRetry int
}

// JobQueue: صف کارها با هندلر و failed list (#169, #175)
type JobQueue struct {
	jobs     chan Job
	handlers map[string]func(Job) error
	Failed   []Job
	Retried  int // برای آمار دمو (#174)
}

func NewJobQueue(size int) *JobQueue {
	return &JobQueue{jobs: make(chan Job, size), handlers: map[string]func(Job) error{}}
}

func (q *JobQueue) Handle(name string, h func(Job) error) { q.handlers[name] = h }

func (q *JobQueue) Push(name string, payload map[string]any) {
	q.jobs <- Job{Name: name, Payload: payload, MaxRetry: 3}
}

// Work: تا خالی شدن صف با تلاش مجدد اجرا می‌کند (#171 Worker + #174 Retry)
func (q *JobQueue) Work() {
	for len(q.jobs) > 0 {
		job := <-q.jobs
		h, ok := q.handlers[job.Name]
		if !ok {
			fmt.Printf("QUEUE  ⛔ job «%s» هندلر ندارد\n", job.Name)
			q.Failed = append(q.Failed, job)
			continue
		}
		if err := h(job); err != nil {
			job.Attempts++
			if job.Attempts < job.MaxRetry {
				q.Retried++
				q.jobs <- job
			} else {
				q.Failed = append(q.Failed, job)
			}
			continue
		}
		fmt.Printf("QUEUE  ✅ job «%s» انجام شد (تلاش %d)\n", job.Name, job.Attempts+1)
	}
}

// Drain: انتقال رویدادها به صف کار — الگوی Queue Listener
func DrainEvents(bus *EventBus, q *JobQueue, eventName, jobName string) {
	bus.Listen(eventName, func(e Event) {
		q.Push(jobName, e.Payload)
	})
}
