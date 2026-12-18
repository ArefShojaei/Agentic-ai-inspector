// درس ۱۷: Routing System (#1) — جدول مسیرها با net/http
// اجرا: go run examples/17_router.go
//
// فایل زمینه:  $app->get('/users', [UserController::class, 'index']);
// معادل Go:    جدول مسیرها + mux از کتابخانه استاندارد net/http
// (از Go 1.22 به بعد http.ServeMux خودش پارامتر مسیر مثل /articles/{id} را می‌فهمد!)

package main

import (
	"fmt"
	"net/http"
	"strings"
)

// Route یک سطر از جدول مسیرها
type Route struct {
	Method  string
	Pattern string
	Handler func(params map[string]string) string
}

// Router جدول مسیرها + منطق تطبیق
type Router struct {
	routes []Route
}

func (r *Router) add(method, pattern string, h func(map[string]string) string) {
	r.routes = append(r.routes, Route{method, pattern, h})
}
func (r *Router) Get(p string, h func(map[string]string) string)    { r.add("GET", p, h) }
func (r *Router) Post(p string, h func(map[string]string) string)   { r.add("POST", p, h) }
func (r *Router) Put(p string, h func(map[string]string) string)    { r.add("PUT", p, h) }
func (r *Router) Delete(p string, h func(map[string]string) string) { r.add("DELETE", p, h) }

// match: تطبیق method + مسیر با پشتیبانی {param}
func (r *Router) match(method, path string) (Route, map[string]string, bool) {
	parts := strings.Split(path, "/")
	for _, rt := range r.routes {
		if rt.Method != method {
			continue
		}
		rp := strings.Split(rt.Pattern, "/")
		if len(rp) != len(parts) {
			continue
		}
		params := map[string]string{}
		ok := true
		for i, seg := range rp {
			if strings.HasPrefix(seg, "{") && strings.HasSuffix(seg, "}") {
				params[seg[1:len(seg)-1]] = parts[i]
			} else if seg != parts[i] {
				ok = false
				break
			}
		}
		if ok {
			return rt, params, true
		}
	}
	return Route{}, nil, false
}

// handle: شبیه‌سازی یک درخواست بدون نیاز به شبکه
func (r *Router) handle(method, path string) {
	rt, params, ok := r.match(method, path)
	if !ok {
		fmt.Printf("%-7s %-28s → 404 Not Found\n", method, path)
		return
	}
	fmt.Printf("%-7s %-28s → %s\n", method, path, rt.Handler(params))
}

func main() {
	router := &Router{}

	router.Get("/articles", func(map[string]string) string {
		return "200 — لیست مقالات"
	})
	router.Post("/articles", func(map[string]string) string {
		return "201 — مقاله ساخته شد"
	})
	router.Put("/articles/{id}", func(p map[string]string) string {
		return "200 — ویرایش مقاله " + p["id"]
	})
	router.Delete("/articles/{id}", func(p map[string]string) string {
		return "200 — حذف مقاله " + p["id"]
	})
	router.Get("/articles/{id}/comments/{cid}", func(p map[string]string) string {
		return "200 — دیدگاه " + p["cid"] + " از مقاله " + p["id"]
	})

	// درخواست‌های آزمایشی
	router.handle("GET", "/articles")
	router.handle("POST", "/articles")
	router.handle("PUT", "/articles/12")
	router.handle("DELETE", "/articles/12")
	router.handle("GET", "/articles/12/comments/5")
	router.handle("GET", "/unknown") // 404

	// نسخه واقعی با net/http (از Go 1.22 پارامترها native هستند):
	fmt.Println("\n— با net/http استاندارد —")
	mux := http.NewServeMux()
	mux.HandleFunc("GET /articles/{id}", func(w http.ResponseWriter, req *http.Request) {
		id := req.PathValue("id") // پارامتر مسیر — بدون regex!
		fmt.Fprintf(w, "مقاله %s", id)
	})
	fmt.Println("mux می‌تواند این مسیر را سرو کند — در پروژه همین را به کار می‌بریم")
}
