# 🚀 MiniFW (Go) — مینی‌فریم‌ورک CMS با سیستم‌های فایل زمینه

> پروژه پایانی بسته Go: پیاده‌سازی سیستم‌های **مرحله ۱ تا ۴** فایل زمینه (سیستم.md) با Go خالص — «هسته‌ای شبیه Laravel اما ساده‌تر و قابل‌درک‌تر». ساختار پروژه **پکیج‌محور** است: Go چنین می‌خواهد و خودِ ساختار پکیج‌ها بخشی از آموزش است.

## ⚡ اجرا

```bash
# از داخل پوشه project/ (همین‌جا go.mod ماژول polyglot/minifw است)
go run .

# یا کامپایل و اجرای باینری:
go build -o minifw .
./minifw

# خروجی استاندارد همین متن است؛ برای ذخیره:
go run . > demo-output.txt
```

هیچ وابستگی خارجی وجود ندارد — فقط stdlib Go (نسخه 1.22+). خروجی کامل دمو از قبل در `demo-output.txt` ذخیره شده است.

## 🏛️ معماری — پکیج‌بندی واقعی Go

```
project/
├── go.mod                  ← module polyglot/minifw (Config #9)
├── main.go                 ← بوت Container + ثبت مسیرها + سناریوی دمو (Lifecycle #14)
├── core/                   ← هسته‌ی فریم‌ورک
│   ├── app.go              ← Router #1 · Request #3 · Response #4 · Pipeline #5 · App
│   ├── container.go        ← Service Container #7 + DI #8 (map[reflect.Type]any + generics)
│   ├── middleware.go       ← Logger #225 · RateLimiter #39 · SecurityHeaders #44 · CORS #43
│   ├── validation.go       ← Data Validation #134 (rules + errors bag فارسی)
│   └── events.go           ← Event Bus #11-13 · Audit #49 · Queue/Job/Retry #169-175
├── auth/auth.go            ← Auth #21-25 · Token #28 · Role #35 · Permission #36 · Policy #37 · Gate #38
├── repository/repository.go← Repository #128 (generic) · SoftDelete #147 · Pagination #138
└── cms/cms.go              ← Article #57 · Slug #72 · Draft/Publish #69-70 · Comment #60 · Like #61 · Moderation #66
```

**چندفایلی و پکیج‌محور:** برخلاف مثال‌های تک‌فایلی درس‌ها، این پروژه در ۵ پکیج واقعی سازمان یافته است؛ importها با مسیر ماژول (`polyglot/minifw/core` و...) انجام می‌شوند — این دقیقاً الگوی پروژه‌های واقعی Go است.

## 📐 جریان یک درخواست

```
Request (method, path, token, body)
   │
   ▼
Pipeline (الگوی پیازی):
   Logger → RateLimiter → requireAuth (مسیرهای محافظت‌شده) → SecurityHeaders
   │
   ▼
Router.Match(method, path)  ──✗──► 404
   │ ✓ (params مثل {id})
   ▼
Controller (handler داخل main.go) ──► Validator ──✗──► 422 + errors
   │                                          ✓
   ▼
Service (ArticleService / CommentService / AuthService)
   ├──► Repository (generic, درون‌حافظه‌ای) ──► داده + SoftDelete
   ├──► EventBus.Publish(...)  ──► شنونده‌ها + Audit Trail
   │                        └──► JobQueue.Push(...) ──► Worker با Retry
   ▼
JSON(status, body)
```

## 🗺️ مسیرهای دمو

| Method | مسیر | توضیح | محافظت |
|--------|------|-------|--------|
| POST | `/register` | ثبت‌نام + رویداد user.registered | — |
| POST | `/login` | ورود → توکن | — |
| POST | `/logout` | خروج | token |
| GET | `/me` | کاربر جاری | auth |
| GET | `/articles` | لیست منتشرشده‌ها + صفحه‌بندی | — |
| GET | `/articles/{id}` | مشاهده (draft دیده نمی‌شود؛ بازدید++) | — |
| POST | `/articles` | ساخت مقاله (draft) | auth + `article.create` |
| PUT | `/articles/{id}` | ویرایش | auth + Policy نویسنده/ادمین |
| DELETE | `/articles/{id}` | حذف منطقی (soft delete) | auth + Policy |
| POST | `/articles/{id}/like` | لایک | auth |
| POST | `/articles/{id}/comments` | ثبت دیدگاه → pending | auth |
| GET | `/articles/{id}/comments` | فقط دیدگاه‌های تأییدشده | — |
| PATCH | `/comments/{id}/moderate` | تأیید/رد — فقط admin | auth + admin |
| GET | `/admin/dashboard` | آمار — فقط admin/writer | auth + role |
| GET | `/health` | سلامت سرویس | — |
| * | مسیر ناشناخته | → 404 | — |

کدهای وضعیت تأییدشده در دمو: **201** ساخت · **200** موفق · **401** بدون توکن · **403** نقش ناکافی · **404** نبودن/مسیر ناشناخته · **409** تکراری · **422** اعتبارسنجی.

## 🔬 سیستم‌های فایل زمینه که پیاده شدند

**مرحله ۱ — Core:** Routing #1 · Request #3 · Response #4 · Middleware #5 · Controller #6 · Service Container #7 · DI #8 · Config #9 (go.mod) · Event System #11 · Event Dispatcher #12 · Observer #13 · Lifecycle #14 · Exception/Recover #15 · Service Provider (بوت در main) #18

**مرحله ۲ — Data:** Repository #128 · Validation #134 · Pagination #138 · Soft Delete #147

**مرحله ۳ — Security:** Authentication #21 · Login #23 · Register #24 · Logout #25 · Token #28 · Role #35 · Permission #36 · Policy #37 · Gate #38 · Rate Limiter #39 · CORS #43 · Security Headers #44

**مرحله ۴ — CMS:** Admin Dashboard #54/#55 · Article #57 · Comment #60 · Like #61 · Moderation #66 · Draft #69 · Publishing #70 · Slug #72

**پشتیبان مرحله ۵+:** Queue #169 · Job #170 · Worker #171 · Retry #174 · Failed Jobs #175 · Event Bus #182 · Logger #225 · Health Check #232 · Audit Trail #238

## 🧪 تست

سناریوی دموی `main.go` به‌ترتیب اجرا می‌شود: ثبت‌نام (سالم، نامعتبر 422، تکراری 409) → ساخت مقاله (نقش کم → 403، بدون توکن → 401) → انتشار و مشاهده (draft → 404 قبل از انتشار) → لایک و دیدگاه (pending دیده نمی‌شود) → moderate (نویسنده → 403، مدیر → 200) → ویرایش/حذف با Policy → داشبورد → 404 مسیر ناشناخته → خروج و 401. در پایان: ردپای Audit، جدول لاگ درخواست‌ها (متد/مسیر/وضعیت/زمان) و فهرست «سیستم‌های فعال» چاپ می‌شود.

## 🔁 ادامه‌ی Development (نگاشت به ۱۰ مرحله‌ی فایل زمینه)

- **مرحله ۵:** در `core/middleware.go` فایل‌آپلود اضافه کنید (#151).
- **مرحله ۶:** پکیج `commerce/` بسازید (Cart/Order) با الگوی `cms/`.
- **مرحله ۷:** Scheduler با `time.Ticker` در `core/events.go`.
- **مرحله ۸:** `CacheStore` با TTL و اتصال به Repository.
- **مرحله ۱۰:** تست با `go test` برای Validator و Router (فایل‌های `_test.go`).

استاندارد پیاده‌سازی: هر سیستم = فایل مستقل در پکیج مناسب + ثبت در Container (بوت main) + رویداد مشخص.
