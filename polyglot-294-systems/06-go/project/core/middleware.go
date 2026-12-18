// Middlewareهای داخلی: Logger (#225)، RateLimiter (#39)،
// SecurityHeaders (#44)، CORS (#43) و BodyParser.
package core

import (
	"fmt"
	"time"
)

// LogEntry: سطر لاگ هر درخواست (#225 Logger + #236 Request Tracing)
type LogEntry struct {
	Method   string
	Path     string
	Status   int
	Duration time.Duration
	UserID   int // 0 = ناشناس
}

// Logger: سطرهای لاگ را نگه می‌دارد تا دمو گزارش دهد
type Logger struct {
	Entries []LogEntry
}

func NewLogger() *Logger { return &Logger{} }

// Middleware لاگر: زمان سنجی + ثبت + نگهداری وضعیت
func (l *Logger) Middleware() Middleware {
	return func(req *Request, next func(*Request) *Response) *Response {
		start := time.Now()
		res := next(req)
		dur := time.Since(start)
		uid := 0
		if u, ok := req.Body["_currentUserID"]; ok { // توسط AuthMiddleware تزریق می‌شود
			uid = u.(int)
		}
		entry := LogEntry{Method: req.Method, Path: req.Path, Status: res.Status, Duration: dur, UserID: uid}
		l.Entries = append(l.Entries, entry)
		fmt.Printf("LOG  %-7s %-34s %d %v\n", entry.Method, entry.Path, entry.Status, dur.Round(time.Microsecond))
		return res
	}
}

// RateLimiter (#39): حداکثر n درخواست در پنجره‌ی زمانی برای هر IP
type RateLimiter struct {
	limit    int
	window   time.Duration
	requests map[string][]time.Time
}

func NewRateLimiter(limit int, window time.Duration) *RateLimiter {
	return &RateLimiter{limit: limit, window: window, requests: map[string][]time.Time{}}
}

func (rl *RateLimiter) Middleware() Middleware {
	return func(req *Request, next func(*Request) *Response) *Response {
		now := time.Now()
		list := rl.requests[req.IP]
		// حذف درخواست‌های خارج از پنجره
		fresh := list[:0]
		for _, t := range list {
			if now.Sub(t) < rl.window {
				fresh = append(fresh, t)
			}
		}
		if len(fresh) >= rl.limit {
			rl.requests[req.IP] = fresh
			return JSON(429, ErrorBody("درخواست‌های بیش از حد مجاز؛ کمی بعد تلاش کنید", nil))
		}
		fresh = append(fresh, now)
		rl.requests[req.IP] = fresh
		return next(req)
	}
}

// SecurityHeaders (#44) + CORS (#43)
func SecurityHeaders() Middleware {
	return func(req *Request, next func(*Request) *Response) *Response {
		res := next(req)
		if res.Headers == nil {
			res.Headers = map[string]string{}
		}
		res.Headers["X-Frame-Options"] = "DENY"
		res.Headers["X-Content-Type-Options"] = "nosniff"
		res.Headers["Access-Control-Allow-Origin"] = "*"
		return res
	}
}
