# 🚀 MiniFW-TS — مینی‌فریم‌ورک CMS با تایپ‌های کامل

> پروژه پایانی بسته TypeScript: همان مینی‌فریم‌ورک بسته‌ی JavaScript، اما با **قراردادهای تایپ‌دار** برای هر سیستم — نشان می‌دهد TS چطور معماری ۲۹۴ سیستمی فایل زمینه را «قفل در زمان کامپایل» می‌کند.

## ⚡ اجرا

```bash
# روش ۱ — Node 24+ (اجرای مستقیم TS با type stripping):
node project/src/main.ts

# روش ۲ — کامپایل کامل با tsc (پیشنهادی؛ type-check کامل):
cd project
npx tsc                # خروجی در dist/
node dist/main.js

# فقط بررسی تایپ بدون خروجی:
npx tsc --noEmit
```

**tsconfig از typeRoots خارج از پروژه استفاده می‌کند** (`/home/z/my-project/toolchain/node_modules/@types`) چون بسته نباید پوشه‌ی node_modules داشته باشد. اگر پروژه را جای دیگری بردید، `npm i -D typescript @types/node` بگیرید و آن خط را از `tsconfig.json` حذف کنید.

خروجی دمو: سناریوی کامل CMS (ثبت‌نام/ورود/دسته/مقاله/انتشار/لایک/دیدگاه/مدیریت/خطاها) + لاگ‌ها + تاریخچه‌ی رویدادها. همچنین در `demo-output.txt` ذخیره می‌شود.

## 🏛️ معماری

```
project/
├── package.json · tsconfig.json · .env
├── src/
│   ├── main.ts            ← دموی end-to-end
│   ├── types.ts           ← 🎯 همه‌ی قراردادها: Request/Response/Middleware/IRepository/EventMap/Role/Errors
│   ├── container.ts       ← Service Container تایپ‌دار (#7) + DI (#8)
│   ├── container-keys.ts  ← کلیدهای شناخته‌شده‌ی Container (مستندسازی)
│   ├── config.ts          ← Config (#9) + Env (.env) (#10)
│   ├── events.ts          ← EventDispatcher با EventMap تایپ‌دار (#11..13)
│   ├── router.ts          ← Routing (#1) — HttpMethod literal union
│   ├── pipeline.ts        ← Middleware Pipeline (#5)
│   ├── middlewares.ts     ← Logger · RateLimiter · CORS · SecurityHeaders · Auth · RoleGuard
│   ├── repository.ts      ← InMemoryRepository<T> generic (#128) + SoftDelete (#147)
│   ├── validation.ts      ← Validator + Rule فارسی (#134)
│   ├── auth.ts            ← Auth + Role/Permission/Policy/Gate (#21..#40)
│   ├── queue.ts           ← Queue/Job/Retry/Failed/Priority (#169..#176)
│   ├── cms.ts             ← Article/Category/Comment/Like (#57..#72)
│   ├── controllers.ts     ← Controller System (#6) + Service Provider (#18)
│   └── application.ts     ← هسته: handle() + Exception Handler (#15) + Lifecycle (#14)
```

## 🎯 نکات تایپ‌دارِ این پروژه (تفاوت با نسخه JS)

| سیستم | تایپ کلیدی | سود |
|-------|------------|-----|
| Routing #1 | `type HttpMethod = "GET"\|"POST"\|...` | method نامعتبر = خطای کامپایل |
| Events #11 | `interface EventMap` + `dispatch<K extends keyof EventMap>` | payload اشتباه در رویداد = خطای کامپایل |
| Container #7 | `resolve<T>(key)` | بدون cast — تایپ واقعی سرویس |
| Repository #128 | `IRepository<T extends Identifiable>` | کلید filter ناشناخته = خطای کامپایل |
| Auth #35 | `type Role`, `Record<Role, Permission[]>` | نقش جعلی قابل ساختن نیست |
| Middleware #5 | `interface Middleware` + `Next` | امضای الزامی next() |
| Errors #15 | `AppError`/`ValidationError` + instanceof | هندلر خطا همیشه تایپ‌دار |

## 📐 جریان درخواست

```
Request → Router.match() → [CORS → SecurityHeaders → Logger → RateLimiter → (auth) → (roleGuard)] → Controller
   Controller → Validator(422?) → Service → Repository → data
   Service → EventDispatcher.dispatch("article.published", {articleId, title})   ← payload تایپ‌چک می‌شود
   Controller → Queue.push("email.welcome", ...)  ← کار پس‌زمینه
   خروجی: MiniResponse.json() → ResponseShape → Exception Handler در صورت خطا
```

## 🗺️ API (همان بسته‌ی JS)

`/health` · `/register` · `/login` · `/logout` · `/me` · `/articles` (GET/POST) · `/articles/:id` (GET/PUT/DELETE) · `/articles/:id/publish` · `/articles/:id/like` · `/articles/:id/comments` (GET/POST) · `/comments/:id/moderate` (PATCH) · `/categories` (GET/POST) · `/admin/dashboard` · `/admin/comments/pending`

## 🧪 تست انجام‌شده

- `tsc --noEmit` با `strict: true` → **صفر خطا**
- `tsc` (build) + `node dist/main.js` → دموی کامل با همه‌ی سناریوها: 200/401/403/404/422
- سناریوهای تأییدشده: ثبت‌نام → ورود → دسته‌سازی → مقاله (draft) → 404 عمومی → انتشار → بازدید → لایک toggle → دیدگاه pending → لیست خالی → moderation با admin → نمایش → خطاها

## 🔁 ادامه‌ی مسیر (مراحل ۵ تا ۱۰ فایل زمینه)

همان تمرین‌های بسته‌ی JS، این‌بار با مزیت TS: هر سیستم جدید اول **interface** بگیرد (مثلاً `IUploadStorage`)، بعد پیاده‌سازی — کامپایلر سازگاری با قرارداد را تضمین می‌کند.
