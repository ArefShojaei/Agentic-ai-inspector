// Package middleware — لایه‌های قابل ترکیب روی http.Handler
// الگو: تابعی که Handler می‌گیرد و Handler برمی‌گرداند (_decorator_)
package middleware

import (
	"log"
	"net"
	"net/http"
	"sync"
	"time"
)

// Logger هر درخواست را با متد/مسیر/کد/مدت ثبت می‌کند
func Logger(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		start := time.Now()
		sw := &statusWriter{ResponseWriter: w, code: http.StatusOK}

		// defer با closure: وضعیت نهایی بعد از handler خوانده می‌شود
		defer func() {
			log.Printf("%s %s → %d (%s)", r.Method, r.URL.Path, sw.code, time.Since(start))
		}()

		next.ServeHTTP(sw, r)
	})
}

// statusWriter کد وضعیت را برای لاگ می‌گیرد — چون http.ResponseWriter آن را برنمی‌گرداند
type statusWriter struct {
	http.ResponseWriter
	code int
}

func (w *statusWriter) WriteHeader(code int) {
	w.code = code
	w.ResponseWriter.WriteHeader(code)
}

// Recover یک panic در handler را می‌گیرد تا کل سرور نُمیرد (فصل ۹)
func Recover(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		defer func() {
			if rec := recover(); rec != nil {
				log.Printf("⚠ panic بازیابی شد در %s: %v", r.URL.Path, rec)
				http.Error(w, "خطای داخلی سرور", http.StatusInternalServerError)
			}
		}()
		next.ServeHTTP(w, r)
	})
}

// TokenAuth چک توکن Bearer روی مسیرهای API
// توکن با env قابل تنظیم است؛ برای دمو پیش‌فرض مشخص است
func TokenAuth(token string) func(http.Handler) http.Handler {
	return func(next http.Handler) http.Handler {
		return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			auth := r.Header.Get("Authorization")
			want := "Bearer " + token
			if auth == "" {
				// پشتیبان: هدر X-API-Token هم قبول است (برای curl راحت‌تر)
				auth = "Bearer " + r.Header.Get("X-API-Token")
			}
			if auth != want {
				w.Header().Set("WWW-Authenticate", `Bearer realm="api"`)
				http.Error(w, "احراز هویت لازم است (Authorization: Bearer <token>)", http.StatusUnauthorized)
				return
			}
			next.ServeHTTP(w, r)
		})
	}
}

// RateLimit محدودکنندهٔ سادهٔ token-bucket بر اساس IP
// در production از یک پیاده‌سازی توزیع‌شده استفاده می‌شود؛ این نسخهٔ per-instance
func RateLimit(requests int, window time.Duration) func(http.Handler) http.Handler {
	type bucket struct {
		tokens   float64
		lastFill time.Time
	}
	var (
		mu      sync.Mutex
		buckets = make(map[string]*bucket)
	)
	refill := func(b *bucket) { // پر کردن تدریجی ظرف
		elapsed := time.Since(b.lastFill)
		if elapsed > window {
			elapsed = window
		}
		b.tokens += float64(requests) * (float64(elapsed) / float64(window))
		if b.tokens > float64(requests) {
			b.tokens = float64(requests)
		}
		b.lastFill = time.Now()
	}
	return func(next http.Handler) http.Handler {
		return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			// کلید = IP بدون پورت (هر اتصال TCP پورت منبع جدیدی دارد!)
			// در پشت proxy باید به X-Forwarded-For اعتماد (با احتیاط) کرد
			ip := r.RemoteAddr
			if host, _, err := net.SplitHostPort(ip); err == nil {
				ip = host
			}
			mu.Lock()
			b, ok := buckets[ip]
			if !ok {
				b = &bucket{tokens: float64(requests), lastFill: time.Now()}
				buckets[ip] = b
			}
			refill(b)
			if b.tokens < 1 {
				mu.Unlock()
				w.Header().Set("Retry-After", "1")
				http.Error(w, "محدودیت نرخ درخواست", http.StatusTooManyRequests)
				return
			}
			b.tokens--
			mu.Unlock()
			next.ServeHTTP(w, r)
		})
	}
}

// Chain چند middleware را به ترتیب روی handler می‌پوشاند
func Chain(h http.Handler, mws ...func(http.Handler) http.Handler) http.Handler {
	// از آخر به اول می‌پیچیم تا اولین mw بیرونی‌ترین باشد
	for i := len(mws) - 1; i >= 0; i-- {
		h = mws[i](h)
	}
	return h
}
