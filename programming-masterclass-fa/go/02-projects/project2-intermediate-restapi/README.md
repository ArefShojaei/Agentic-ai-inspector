# پروژهٔ ۲ — restapi: سرور REST + داشبورد وب

> پروژهٔ میانی بسته: یک وب‌سرور کامل با **فقط standard library** (net/http, html/template, encoding/json, context, sync). موضوع دمو: مدیریت پروژه/تسک. تمرکز آموزشی: فصل‌های ۷ (interface های http)، ۹ (خطا)، ۱۰ (concurrency، context، graceful shutdown) و ۱۱ (تست با httptest).

## معرفی

این پروژه یک backend واقعی با تمام اجزای آشنا می‌سازد:

- **REST API** با مسیریابی الگویی Go 1.22: `mux.HandleFunc("GET /api/projects/{id}", ...)` — متد + مسیر + متغیر مسیر بدون کتابخانهٔ خارجی
- **CRUD کامل**: پروژه و تسک، با ID، در حافظه
- **middleware ها**: لاگ هر درخواست، احراز هویت با token (Bearer)، بازیابی panic، محدودکنندهٔ نرخ (rate limiter ساده)
- **داشبورد وب** با `html/template` (RTL و فارسی): فهرست پروژه‌ها، فرم ساخت، صفحهٔ جزئیات، انجام/حذف تسک
- **JSON API** با اعتبارسنجی: `DisallowUnknownFields`، پیام‌های خطای ساخت‌یافته
- **graceful shutdown** با `context` و `signal.Notify` — با Ctrl-C connection های فعال قطع نمی‌شوند
- **storage هم‌گام** با `sync.RWMutex` — چند goroutine درخواست هم‌زمان
- **تست‌های HTTP** با `httptest.Server` — بدون باز کردن پورت واقعی

## مفاهیم آموزشی مرتبط

| مفهوم | کجا در کد |
|---|---|
| `http.Handler` interface و adapter (`HandlerFunc`) | `internal/middleware` — همهٔ لایه‌ها |
| middleware به‌صورت decorator | `middleware.Chain` |
| `PathValue` و الگوی متد+مسیر | `internal/api/api.go` |
| `RWMutex` و lock با defer | `internal/store/store.go` |
| graceful shutdown با context | `cmd/server/main.go` |
| `go:embed` برای قالب‌ها | `internal/web/web.go` |
| `json.Encoder/Decoder` + خطای validation | `api.go` — `decodeJSON` |
| جداسازی DTO از مدل | `model.UpdateProject` (فیلدهای pointer) |
| POST/Redirect/GET | `web.go` — همهٔ فرم‌ها |
| httptest + table-driven | `api_test.go` — `TestErrorPaths` |
| race testing | `store_test.go` — `TestConcurrentAccess` |

## معماری

```
project2-intermediate-restapi/
├── go.mod                        (فقط stdlib — بدون هیچ وابستگی)
├── cmd/server/main.go            ← نصب‌کننده: mux ها، middleware ها، seed، shutdown
└── internal/
    ├── model/model.go            ← دامنه: Project/Task + DTO ها + Validate
    ├── store/store.go            ← state درون‌حافظه‌ای با RWMutex
    ├── store/store_test.go       ← CRUD + هم‌گامی (go test -race)
    ├── api/api.go                ← handler های JSON
    ├── api/api_test.go           ← تست HTTP با httptest
    ├── middleware/middleware.go  ← Logger / Recover / TokenAuth / RateLimit / Chain
    └── web/
        ├── web.go                ← handler های HTML
        └── templates/*.html      ← layout / index / detail (embedded)
```

جریان یک درخواست:

```
Client → Logger → Recover → [RateLimit → TokenAuth] → mux الگویی → handler → Store (mutex) → JSON/HTML
```

API با توکن محافظت می‌شود؛ داشبورد باز است (دموی داخلی).

## پیش‌نیاز

- Go ≥ 1.22 (الگوی مسیریابی `method /path/{id}` و `r.PathValue`)
- curl برای تست (روی هر لینوکسی هست)

## build و run (لینوکس)

```bash
cd 02-projects/project2-intermediate-restapi

# تنظیمات با env (همه optional):
#   ADDR       آدرس گوش‌دادن       (پیش‌فرض :8090)
#   API_TOKEN  توکن API           (پیش‌فرض demo-token-123)

ADDR=:8090 API_TOKEN=my-secret go run ./cmd/server
# یا:
go build -o restapi-server ./cmd/server && ./restapi-server

# تست‌ها:
go test ./...                 # همه
go test -race ./...           # با race detector — مهم برای Store
go test -cover ./...

# خروج: Ctrl-C → «خاموشی نرم» را در لاگ ببینید
```

مرورگر: `http://localhost:8090/` → داشبورد فارسی (RTL).

## curl examples — تمام endpoint ها

```bash
T="Authorization: Bearer demo-token-123"
BASE="http://localhost:8090"

# سلامتی — بدون توکن → 401
curl $BASE/api/health
# با توکن
curl -H "$T" $BASE/api/health

# ساخت پروژه (201 Created)
curl -X POST -H "$T" -H "Content-Type: application/json" \
     -d '{"name":"پروژه curl","owner":"tester","description":"از cli"}' \
     $BASE/api/projects

# فهرست و جزئیات
curl -H "$T" $BASE/api/projects
curl -H "$T" $BASE/api/projects/1

# تغییر جزئی (PATCH — فقط فیلدهای ارسالی)
curl -X PATCH -H "$T" -H "Content-Type: application/json" \
     -d '{"name":"نام تازه"}' $BASE/api/projects/1

# تسک‌ها
curl -X POST -H "$T" -H "Content-Type: application/json" \
     -d '{"title":"نوشتن تست","priority":2}' $BASE/api/projects/1/tasks
curl -H "$T" $BASE/api/projects/1/tasks
curl -X PATCH -H "$T" -H "Content-Type: application/json" \
     -d '{"done":true}' $BASE/api/tasks/1

# حذف (204 بدون بدنه)
curl -X DELETE -H "$T" $BASE/api/tasks/1
curl -X DELETE -H "$T" $BASE/api/projects/2

# آمار
curl -H "$T" $BASE/api/stats

# خطاهای نمونه:
curl -X POST -H "$T" -H "Content-Type: application/json" -d '{"hok":1}' $BASE/api/projects   # 400
curl -H "$T" $BASE/api/projects/999                                                          # 404
curl -H "$T" $BASE/api/projects/abc                                                          # 400

# rate limit: ۶۰+ درخواست پشت‌سرهم → 429
for i in $(seq 1 70); do curl -s -o /dev/null -w "%{http_code} " -H "$T" $BASE/api/stats; done
```

## توضیح کد — نقاط کلیدی

**۱) middleware = تابعِ `(http.Handler) → http.Handler`.** هر لایه handler می‌گیرد و handler جدید با رفتار اضافه برمی‌گرداند؛ `Chain` آن‌ها را می‌پیچد. این دقیقاً همان الگوی `http.HandleFunc` adapter فصل ۷/۱۲ است.

**۲) مسیریابی الگویی Go 1.22:**

```go
mux.HandleFunc("GET /api/projects/{id}", a.getProject)
id := r.PathValue("id") // نیازی به split مسیر دستی نیست
```

متد اشتباه خودکار `405 Method Not Allowed` می‌دهد (تست شده در `TestErrorPaths`).

**۳) Store هم‌گام:** هر درخواست HTTP در goroutine خودش اجرا می‌شود (سرور این را خودش انجام می‌دهد) پس `map` مشترک باید با mutex محافظت شود — `RLock` برای خواندن (خواننده‌ها موازی)، `Lock` کامل برای نوشتن. با `go test -race` اثبات می‌شود.

**۴) graceful shutdown:**

```go
srv.ListenAndServe()          // در goroutine
signal.Notify(stop, SIGINT)   // منتظر سیگنال
srv.Shutdown(ctx)             // به اتصال‌های فعلی فرصت خاتمه می‌دهد
```

**۵) خطا → کد وضعیت درست:** sentinel `store.ErrNotFound` با `errors.Is` چک می‌شود و به 404 ترجمه؛ خطای validation به 400؛ هر چیز دیگر 500. منطق «کدام کد» فقط در لایهٔ API است، نه Store.

**۶) قالب‌ها با `go:embed`** داخل binary جمع می‌شوند — deploy فقط یک فایل است. `{{template "body" .}}` layout مشترک و `{{if .Done}}...{{else}}...{{end}}` منطق نمایش.

## تست‌ها

- `store_test.go`: CRUD، cascade حذف پروژه→تسک‌ها، اعتبارسنجی، و `TestConcurrentAccess` با ۱۶ goroutine×۲۵ عملیات — **حتماً با `-race` اجرا کنید**.
- `api_test.go`: کل چرخهٔ CRUD روی سرور واقعی `httptest.Server`، و `TestErrorPaths` table-driven با ۸ case از 400/404/405.

## تمرین‌ها (۵+)

1. **صفحه‌بندی**: `GET /api/projects?page=2&limit=10` با هدرهای `X-Total-Count`.
2. **middleware CORS**: پاسخ `OPTIONS` پیش‌پرواز و هدر `Access-Control-Allow-Origin`.
3. **basic auth به‌جای token** (یا علاوه بر آن): `r.BasicAuth()`.
4. **ID تکرارناپذیر با UUID**: فیلد `uuid` (crypto/rand) در مدل + جست‌وجو با آن.
5. **اعتبارسنجی بیشتر**: `Validate()` را به `UpdateProject` هم اضافه کنید (name خالی در PATCH).
6. **تست middleware**: یک `_test.go` برای `RateLimit` بنویسید (با ۵ درخواست پشت‌سرهم در یک window).
7. **middleware timeout**: هر درخواست بیشتر از ۳ ثانیه با `context.WithTimeout` + `r.Context()` قطع شود.
8. **قابلیت search**: `GET /api/projects?q=گو` با فیلتر case-insensitive.
