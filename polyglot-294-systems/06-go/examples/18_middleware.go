// درس ۱۸: Middleware (#5) — الگوی پیازی با func(http.Handler) http.Handler
// اجرا: go run examples/18_middleware.go
//
// Middleware = تابعی که http.Handler می‌گیرد و http.Handler برمی‌گرداند.
// زنجیر کردن آن‌ها «پیاز» می‌سازد: لاگ → امنیت → نرخ‌سنج → اپ

package main

import (
	"fmt"
	"net/http"
	"time"
)

// پاسخ‌نویسِ آزمایشی: ResponseWriter را می‌پیچد تا status را ببینیم (embedding!)
type statusRecorder struct {
	http.ResponseWriter // جاسازی interface
	status              int
}

func (s *statusRecorder) WriteHeader(code int) {
	s.status = code
	s.ResponseWriter.WriteHeader(code)
}

// Middleware ۱: لاگر (#225)
func Logger(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		start := time.Now()
		rec := &statusRecorder{ResponseWriter: w, status: 200}
		next.ServeHTTP(rec, r)
		fmt.Printf("LOG  %-7s %-20s %d (%v)\n", r.Method, r.URL.Path, rec.status, time.Since(start))
	})
}

// Middleware ۲: هدرهای امنیتی (#44)
func SecureHeaders(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("X-Frame-Options", "DENY")
		next.ServeHTTP(w, r)
	})
}

// Middleware ۳: محدودساز نرخ (#39)
func RateLimiter(max int) func(http.Handler) http.Handler { // closure!
	counter := map[string]int{}
	return func(next http.Handler) http.Handler {
		return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			counter[r.RemoteAddr]++
			if counter[r.RemoteAddr] > max {
				http.Error(w, "429 Too Many Requests", http.StatusTooManyRequests)
				return
			}
			next.ServeHTTP(w, r)
		})
	}
}

// Chain: ساخت پیاز از چند middleware
func Chain(h http.Handler, mws ...func(http.Handler) http.Handler) http.Handler {
	for i := len(mws) - 1; i >= 0; i-- { // از آخر به اول می‌پیچیم
		h = mws[i](h)
	}
	return h
}

func finalHandler(w http.ResponseWriter, r *http.Request) {
	fmt.Fprintln(w, "سلام از اپ!")
}

func main() {
	app := http.HandlerFunc(finalHandler)

	// پیاز: Logger(SecureHeaders(RateLimiter(app)))
	handler := Chain(app, Logger, SecureHeaders, RateLimiter(3))

	// شبیه‌سازی ۴ درخواست از یک «IP» — چهارمی باید 429 بگیرد
	for i := 1; i <= 4; i++ {
		req, _ := http.NewRequest("GET", "/articles", nil)
		req.RemoteAddr = "1.2.3.4:1000"
		fmt.Printf("درخواست %d: ", i)
		handler.ServeHTTP(dummyWriter{}, req)
	}

	// درخواست از IP دیگر — بدون محدودیت
	req, _ := http.NewRequest("POST", "/articles", nil)
	req.RemoteAddr = "5.6.7.8:2000"
	handler.ServeHTTP(dummyWriter{}, req)
}

// ResponseWriter آزمایشی برای چاپ به‌جای شبکه
type dummyWriter struct{}

func (dummyWriter) Header() http.Header { return http.Header{} }
func (dummyWriter) Write(b []byte) (int, error) {
	fmt.Printf("← بدنه: %s", string(b))
	return len(b), nil
}
func (dummyWriter) WriteHeader(int) {}
