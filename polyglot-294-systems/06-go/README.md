# 🐹 آموزش کامل Go — از صفر تا معماری سیستم‌ها

> این بسته، زبان Go را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در فصل‌های پایانی، الگوهای فایل زمینه (Router، Middleware، Container، Event، Repository و...) را با Go خالص پیاده می‌کند و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** را با پکیج‌بندی واقعی Go می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Data, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
cd 06-go
go run examples/01_hello.go
go run examples/02_variables.go
# ... تا آخر (هر فایل یک درس کامل و مستقل است)
```

اگر خطای ماژول گرفتید، در ریشه‌ی پوشه `06-go` فایل `go.mod` وجود دارد (module polyglot/examples)؛ کافی است از داخل همان پوشه اجرا کنید یا از `GOFLAGS=-mod=mod go run ./examples/NN_xxx.go` استفاده کنید.

**پروژه پایانی:** `project/README.md` را بخوانید و با `go run .` از داخل پوشه‌ی `project/` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: ابزار Go و اولین برنامه | `01` |
| ۲ | متغیرها، انواع داده، const و iota | `02` تا `03` |
| ۳ | کنترل جریان: شرط و حلقه (for تنها حلقه!) | `04` |
| ۴ | ساختارهای داده: آرایه، Slice و Map | `05` تا `06` |
| ۵ | توابع: چند مقدار بازگشتی و variadic | `07` |
| ۶ | اشاره‌گرها | `08` |
| ۷ | Struct و Method — شی‌گرایی به سبک Go | `09` |
| ۸ | Interface و پیاده‌سازی ضمنی | `10` |
| ۹ | Embedding و Composition (جایگزین وراثت) | `11` |
| ۱۰ | مدیریت خطا: error، %w، errors.Is/As | `12` |
| ۱۱ | defer / panic / recover | `13` |
| ۱۲ | Goroutine و Channel — هم‌زمانی | `14` |
| ۱۳ | Generics — پارامترهای نوع | `15` |
| ۱۴ | stdlib پرکاربرد: strings، strconv، time، json | `16` |
| ۱۵ | الگوهای فایل زمینه در Go | `17` تا `23` |
| ۱۶ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

Go زبان متن‌باز گوگل است (2009) با تمرکز بر سادگی، سرعت کامپایل و هم‌زمانی. هر فایل Go با `package main` شروع می‌شود و اجرا از `func main()` آغاز می‌شود:

```go
package main

import "fmt"

func main() {
	fmt.Println("سلام دنیا!")
}
```

- اجرا: `go run file.go` (کامپایل و اجرا در یک قدم) یا `go build` برای باینری.
- `go fmt` کد را استاندارد می‌کند؛ `go vet` خطاهای مشکوک را می‌گیرد.
- Go از `gofmt` برای قالب‌بندی و از `go.mod` برای مدیریت ماژول استفاده می‌کند.

📁 `examples/01_hello.go`

## فصل ۲ — متغیرها، انواع، const و iota

```go
var name string = "علی"  // تعریف با نوع صریح
var age int              // مقدار صفر: 0
city := "تهران"           // := تعریف کوتاه (فقط داخل توابع)
```

- Go **ایستا-نوع (static typing)** است: نوع متغیر موقع کامپایل معلوم است.
- برخلاف JS/Python مقدار `null` نداریم؛ هر نوع «مقدار صفر» دارد: `0`, `""`, `false`.
- `const` ثابت کامپایل-زمان است و `iota` شمارنده خودکار — روش ساخت enum در Go:

```go
const (
	RoleReader = iota // 0
	RoleWriter        // 1
	RoleEditor        // 2
	RoleAdmin         // 3
)
```

📁 `examples/02_variables.go`, `examples/03_const_iota.go`

## فصل ۳ — کنترل جریان: فقط for!

Go سه حلقه‌ی `for`/`while`/`do` جاوا ندارد؛ **فقط `for`** با سه شکل:

```go
for i := 0; i < 3; i++ { }  // کلاسیک
for n < 100 { n *= 2 }       // مثل while
for { break }                // بی‌نهایت
for i, v := range slice { }  // پیمایش
```

شرط بدون پرانتز، `switch` بدون break، و `switch { case x > 1: }` بدون عبارت — ازدواج‌های به‌یادماندنی Go.

📁 `examples/04_control_flow.go`

## فصل ۴ — آرایه، Slice و Map

```go
arr := [3]int{1, 2, 3}    // آرایه — طول ثابت
s := []int{1, 2}          // slice — طول پویا
s = append(s, 3)
m := map[string]int{"a": 1}
m["b"] = 2
v, ok := m["c"]           // الگوی «کاما اوکی» برای وجود کلید
```

- Slice یک «نما» روی آرایه است؛ تغییر از طریق تابع، داده اصلی را عوض می‌کند.
- ترتیب پیمایش map تضمین‌شده نیست.
- پکیج `slices` (مرتب‌سازی/جستجو/حذف) و `maps` از stdlib.

📁 `examples/05_slices.go`, `examples/06_maps.go`

## فصل ۵ — توابع

```go
func divide(a, b float64) (float64, error) { // چند مقدار بازگشتی
	if b == 0 {
		return 0, fmt.Errorf("تقسیم بر صفر")
	}
	return a / b, nil
}
func sum(nums ...int) int { }  // variadic
```

- `(T, error)` قرارداد همه‌ی Go است؛ `nil` یعنی موفقیت.
- توابع «مقدار» هستند: می‌توانید تابع بی‌نام پاس بدهید.

📁 `examples/07_functions.go`

## فصل ۶ — اشاره‌گرها

```go
x := 10
p := &x     // آدرس
*p = 20     // نوشتن از راه اشاره‌گر
func (c *Counter) Inc() { c.n++ } // گیرنده اشاره‌گری برای تغییر اصل
```

- Go همه‌جا «به مقدار» پاس می‌دهد؛ برای تغییر، اشاره‌گر بفرستید.
- محاسبات اشاره‌گر و free دستی نداریم؛ GC حافظه را مدیریت می‌کند.
- `new(T)` یک `*T` مقدارصفر می‌سازد.

📁 `examples/08_pointers.go`

## فصل ۷ — Struct و Method

Go کلاس ندارد؛ struct + method (گیرنده) همان نقش را دارد:

```go
type Article struct {
	ID    int
	Title string
	views int // unexported — با حرف کوچک شروع می‌شود؛ کپسوله‌سازی Go همین است
}

func NewArticle(id int) *Article { return &Article{ID: id} } // سازنده‌ی قراردادی
func (a *Article) Publish()      { a.views++ }               // متد با گیرنده
```

- توصیه‌ی کامپایلر: گیرنده‌ی اشاره‌گری اگر متد تغییر می‌دهد، مقداری اگر نمی‌دهد.
- struct مقدار-محور است: کپی مستقل است (برخلاف slice/map).
- JSON tagها (`json:"id"`) برای سریال‌سازی API.

📁 `examples/09_structs.go`

## فصل ۸ — Interface: پیاده‌سازی ضمنی

مهم‌ترین ویژگی Go: بدون `implements`! هر نوع که امضای متدها را وفق دهد، خودکار interface را پیاده کرده است:

```go
type Notifier interface { Notify(string) }

func Broadcast(n Notifier, m string) { n.Notify(m) } // EmailNotifier و SMSNotifier هر دو مجازند
```

- `any` یعنی interface خالی — هر چیزی.
- type assertion (`v.(T)`) و type switch برای باز کردن نوع واقعی.
- interfaceها قابل ترکیب‌اند (embedding interface).

📁 `examples/10_interfaces.go`

## فصل ۹ — Embedding و Composition

Go وراثت ندارد؛ به‌جایش struct را «بی‌نام» داخل struct دیگر می‌گذارید و همه‌ی متدهایش بالا می‌آیند — این الگو در تمام stdlib (مثل `http.ResponseWriter`) دیده می‌شود:

```go
type Timestamp struct { CreatedAt string }
type BaseModel struct {
	Timestamp        // فیلدها و متدهای Timestamp در دسترس
	ID int
}
```

«داشتن» به‌جای «بودن» — ترکیب به‌جای سلسله‌مراتب.

📁 `examples/11_embedding.go`

## فصل ۱۰ — مدیریت خطا

خطا در Go «مقدار» است، نه استثنا:

```go
var ErrNotFound = errors.New("یافت نشد")

func find(id int) (*Item, error) {
	...
	return nil, fmt.Errorf("جستجوی %d: %w", id, ErrNotFound) // %w خطا را می‌پیچد
}

if errors.Is(err, ErrNotFound) { }     // مقایسه با sentinel در زنجیره
var v *ValidationError
errors.As(err, &v)                       // استخراج خطای ساختاری
```

📁 `examples/12_errors.go`

## فصل ۱۱ — defer / panic / recover

```go
func safeCall(f func()) (err error) {
	defer func() {
		if r := recover(); r != nil {
			err = fmt.Errorf("پنیک: %v", r)
		}
	}()
	f()
	return
}
```

- `defer` فراخوانی را تا پایان تابع عقب می‌اندازد (LIFO) — برای بستن منابع.
- `panic` فقط برای خطاهای غیرقابل بازیابی؛ `recover` در وب‌سرورها per-request می‌گذاریم.

📁 `examples/13_defer_panic.go`

## فصل ۱۲ — Goroutine و Channel (درس async)

هم‌زمانی Go ساده و قدرتمند است: `go f()` یک goroutine می‌سازد و channelها ایمن‌ترین راه ارتباط‌اند:

```go
jobs := make(chan string, 100)
results := make(chan string, 100)
go worker(1, jobs, results)   // شروع کارگر
close(jobs)                   // بستن صف ورودی
for r := range results { }    // دریافت نتیجه‌ها

select {                      // انتظار روی چند کانال / timeout
case m := <-ch1:
case <-time.After(time.Second):
}
```

در پروژه، Event Bus و Queue Worker دقیقاً با همین‌ها ساخته می‌شوند.

📁 `examples/14_goroutines.go`

## فصل ۱۳ — Generics

از Go 1.18 می‌توان کد عمومیِ type-safe نوشت:

```go
func Map[T, U any](list []T, f func(T) U) []U { }

type Stack[T any] struct { items []T }
func (s *Stack[T]) Push(v T) { }

type Repository[T Entity] interface { Save(T) error } // پایه‌ی لایه داده پروژه
```

📁 `examples/15_generics.go`

## فصل ۱۴ — stdlib پرکاربرد

- `strings` و `strconv` برای متن/تبدیل؛ `time` برای زمان؛ `encoding/json` برای API؛ `slices` و `maps` برای ساختارها.
- قالب زمان Go: `"2006-01-02 15:04:05"` (یک تاریخ مرجع ثابت!).

📁 `examples/16_strings_pkgs.go`

## فصل ۱۵ — الگوهای فایل زمینه در Go

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `17_router.go` | Routing System (جدول مسیرها + net/http) | 1 |
| `18_middleware.go` | Middleware (الگوی پیازی func(http.Handler) http.Handler) | 5 |
| `19_container.go` | Service Container + DI (map[reflect.Type]any) | 7, 8 |
| `20_validation.go` | Data Validation | 134 |
| `21_auth_roles.go` | Authentication + Role + Policy | 21, 35-38 |
| `22_repository.go` | Repository با interface + Generics + Soft Delete | 128, 147 |
| `23_events_queue.go` | Event Bus + Queue + Retry (با goroutine/channel) | 11-13, 169-174 |

هر فایل یک سیستم کامل کوچک است با کامنت فارسی؛ آن‌ها را اجرا کنید و خروجی را ببینید. سپس وارد پروژه شوید.

## فصل ۱۶ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/` با **پکیج‌بندی واقعی Go** (`core`, `auth`, `repository`, `cms` — چون Go پکیج‌محور است، خودِ ساختار پکیج‌ها بخشی از درس است):

- **Routing System** — GET/POST/PUT/PATCH/DELETE + پارامتر مسیر `/articles/{id}`
- **Request/Response** — مدل‌های HTTP
- **Middleware Pipeline** — Logger · RateLimiter · Auth · SecurityHeaders
- **Service Container + DI** — با reflect و generics
- **Event Bus + Observer + Audit Trail** — با goroutine/channel
- **Validation** — قوانین + errors bag فارسی
- **Auth کامل** — Register/Login/Logout/Token + Role/Permission/Policy/Gate
- **Repository** — generic + Soft Delete + Pagination
- **CMS** — Article (draft/publish/slug/views) · Comment (moderation) · Like
- **Queue/Job/Retry** — کارگر صف با تلاش مجدد
- دموی end-to-end: سناریوی کامل با کدهای 201/200/401/403/404/409/422 + جدول لاگ + Audit + فهرست سیستم‌های فعال

📄 مستندات کامل معماری، اجرا و تست در `project/README.md`.

---

## تمرین‌های پایانی

1. به Router پروژه مسیر `POST /articles/{id}/publish` اضافه کنید که فقط نویسنده یا مدیر بتواند انتشار دهد (Policy #37).
2. یک middleware بنویسید که هدر `X-Request-ID` (uuid تصادفی) به هر پاسخ اضافه کند.
3. در `JobQueue` تأخیر (delay) بین retryها با `time.Sleep` اضافه کنید و با backoff تصادفی ترکیب کنید.
4. سیستم نشست‌ها را با `sync.Mutex` برای استفاده‌ی هم‌زمان از چند goroutine امن کنید.
5. یک endpoint `GET /admin/comments/pending` اضافه کنید که صف دیدگاه‌های pending را صفحه‌بندی شده برگرداند (#138).

> 💡 پاسخ تمرین ۱ عملاً در `cms.ArticleService.Publish` هست؛ فقط باید مسیر و Policy را وصل کنید. بقیه را خودتان بنویسید و با `go run .` مقایسه کنید.

موفق باشید! 🚀
