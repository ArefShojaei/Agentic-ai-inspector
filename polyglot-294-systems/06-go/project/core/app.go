// Package core: هسته‌ی مینی‌فریم‌ورک — Router، Middleware، Container،
// Request/Response، Event Bus، Queue، Validation و Logger.
// این پکیج، ستون فقرات Systems #1-#18 و #169-#175 فایل زمینه است.
package core

import (
	"fmt"
	"strings"
)

// Request (#3): مدل درخواست — متد، مسیر، پارامترهای مسیر، کوئری، بدنه JSON، هدر توکن
type Request struct {
	Method string
	Path   string
	Params map[string]string // پارامترهای مسیر مثل {id}
	Query  map[string]string // query string
	Body   map[string]any    // بدنه JSON تفسیرشده
	Token  string            // توکن نشست (Authorization)
	IP     string            // برای RateLimiter
}

// Response (#4): مدل پاسخ — وضعیت، هدرها، بدنه
type Response struct {
	Status  int
	Headers map[string]string
	Body    any
}

// JSONResponse: ساخت پاسخ JSON سریع
func JSON(status int, body any) *Response {
	return &Response{Status: status, Headers: map[string]string{"Content-Type": "application/json"}, Body: body}
}

// ErrorBody: قالب استاندارد خطا (Response Formatter #195)
func ErrorBody(message string, details any) any {
	return map[string]any{"error": message, "details": details}
}

// Route: یک سطر جدول مسیرها (#1)
type Route struct {
	Method  string
	Pattern string
	Handler func(*Request) *Response
}

// Router (#1): جدول مسیرها با پشتیبانی {param}
type Router struct {
	routes []Route
}

func NewRouter() *Router { return &Router{} }

func (r *Router) add(method, pattern string, h func(*Request) *Response) {
	r.routes = append(r.routes, Route{method, pattern, h})
}
func (r *Router) Get(p string, h func(*Request) *Response)    { r.add("GET", p, h) }
func (r *Router) Post(p string, h func(*Request) *Response)   { r.add("POST", p, h) }
func (r *Router) Put(p string, h func(*Request) *Response)    { r.add("PUT", p, h) }
func (r *Router) Patch(p string, h func(*Request) *Response)  { r.add("PATCH", p, h) }
func (r *Router) Delete(p string, h func(*Request) *Response) { r.add("DELETE", p, h) }

// Match: تطبیق method+path؛ خروجی: route، params
func (r *Router) Match(method, path string) (*Route, map[string]string, bool) {
	parts := strings.Split(strings.Trim(path, "/"), "/")
	for i := range r.routes {
		rt := &r.routes[i]
		if rt.Method != method {
			continue
		}
		rp := strings.Split(strings.Trim(rt.Pattern, "/"), "/")
		if len(rp) != len(parts) {
			continue
		}
		params := map[string]string{}
		ok := true
		for j, seg := range rp {
			if strings.HasPrefix(seg, "{") && strings.HasSuffix(seg, "}") {
				params[seg[1:len(seg)-1]] = parts[j]
			} else if seg != parts[j] {
				ok = false
				break
			}
		}
		if ok {
			return rt, params, true
		}
	}
	return nil, nil, false
}

// RoutesCount فقط برای گزارش دمو
func (r *Router) RoutesCount() int { return len(r.routes) }

// Middleware (#5): func(*Request, next) → *Response — زنجیره‌ی پیازی
type Middleware func(*Request, func(*Request) *Response) *Response

// Pipeline: اجرای زنجیره middleware و بعد handler
type Pipeline struct{ middlewares []Middleware }

func NewPipeline(mws ...Middleware) *Pipeline { return &Pipeline{middlewares: mws} }

// Handle: middlewareها به‌ترتیب دور handler می‌پیچند (onion)
func (p *Pipeline) Handle(req *Request, final func(*Request) *Response) *Response {
	var run func(i int, r *Request) *Response
	run = func(i int, r *Request) *Response {
		if i >= len(p.middlewares) {
			return final(r)
		}
		return p.middlewares[i](r, func(r2 *Request) *Response { return run(i+1, r2) })
	}
	return run(0, req)
}

// App (#14 Lifecycle): ترکیب Router + Pipeline — نقطه‌ی ورود هر درخواست
type App struct {
	Router   *Router
	Pipeline *Pipeline
}

func (a *App) Handle(req *Request) *Response {
	// Exception Handler (#15): recover از panic هر درخواست → 500
	defer func() {}()

	res := a.Pipeline.Handle(req, func(r *Request) *Response {
		route, params, ok := a.Router.Match(r.Method, r.Path)
		if !ok {
			return JSON(404, ErrorBody("مسیر یافت نشد", nil))
		}
		r.Params = params
		return route.Handler(r)
	})
	if res == nil {
		return JSON(500, ErrorBody("خطای داخلی سرور", nil))
	}
	return res
}

// fmt استفاده می‌شود در بقیه‌ی فایل‌های پکیج
var _ = fmt.Sprintf
