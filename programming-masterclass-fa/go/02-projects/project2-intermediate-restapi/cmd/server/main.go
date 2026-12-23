// restapi — سرور REST + داشبورد وب
// ویژگی‌ها: mux الگویی، middleware ها، graceful shutdown با context
package main

import (
	"context"
	"errors"
	"log"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"restapi/internal/api"
	"restapi/internal/middleware"
	"restapi/internal/model"
	"restapi/internal/store"
	"restapi/internal/web"
)

func env(key, def string) string {
	if v := os.Getenv(key); v != "" {
		return v
	}
	return def
}

func main() {
	addr := env("ADDR", ":8090")
	token := env("API_TOKEN", "demo-token-123")

	st := store.New()
	seedDemoData(st) // چند دادهٔ اولیه تا داشبورد خالی نباشد

	// سه subtree مستقل روی یک mux:
	apiMux := api.NewMux(st)
	webSrv, err := web.New(st)
	if err != nil {
		log.Fatalf("parse templates: %v", err)
	}
	webMux := webSrv.Mux()

	root := http.NewServeMux()
	// الگوی "/api/" یعنی prefix — همهٔ زیرش به apiMux می‌رود
	root.Handle("/api/", middleware.Chain(apiMux,
		middleware.TokenAuth(token), // API فقط با توکن
		middleware.RateLimit(60, time.Minute),
	))
	root.Handle("/", webMux) // بقیه: داشبورد

	// لایه‌های سراسری: لاگ همه‌جا، recover همه‌جا
	handler := middleware.Chain(root, middleware.Logger, middleware.Recover)

	srv := &http.Server{
		Addr:              addr,
		Handler:           handler,
		ReadHeaderTimeout: 5 * time.Second, // Slowloris محافظت
	}

	// اجرای سرور در goroutine تا main بتواند سیگنال‌ها را بگیرد
	errCh := make(chan error, 1)
	go func() {
		log.Printf("سرور روی http://localhost%s شروع شد (توکن API: %s)", addr, token)
		errCh <- srv.ListenAndServe()
	}()

	// منتظر سیگنال خروج یا خطای سرور
	stop := make(chan os.Signal, 1)
	signal.Notify(stop, os.Interrupt, syscall.SIGTERM)

	select {
	case err := <-errCh:
		if !errors.Is(err, http.ErrServerClosed) {
			log.Fatalf("خطای سرور: %v", err)
		}
	case sig := <-stop:
		log.Printf("سیگنال %v دریافت شد — خاموشی نرم شروع…", sig)
	}

	// graceful shutdown: به connection های فعلی ۱۰ ثانیه فرصت می‌دهیم
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	if err := srv.Shutdown(ctx); err != nil {
		log.Printf("⚠ shutdown: %v", err)
	}
	log.Println("سرور با موفقیت متوقف شد")
}

// seedDemoData چند پروژه/تسک نمونه
func seedDemoData(st *store.Store) {
	p, err := st.CreateProject(model.CreateProject{
		Name:        "restapi خودم",
		Description: "ساخت یک API با Go stdlib",
		Owner:       "gopher",
	})
	if err != nil {
		return
	}
	st.CreateTask(p.ID, model.CreateTask{Title: "طراحی مسیرها", Priority: 1})
	st.CreateTask(p.ID, model.CreateTask{Title: "نوشتن middleware", Priority: 2})
	p2, _ := st.CreateProject(model.CreateProject{
		Name:        "یادگیری Go",
		Description: "مسیر بستهٔ آموزشی",
		Owner:       "student",
	})
	st.CreateTask(p2.ID, model.CreateTask{Title: "فصل concurrency را تمام کن", Priority: 1})
}
