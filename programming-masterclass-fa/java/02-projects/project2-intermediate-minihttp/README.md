# پروژه‌ی ۲ — MiniHTTP: وب‌سرور HTTP/1.1 از صفر با Java

سطح: **متوسط** | فناوری: Java 21 خالص، `ServerSocket`، `ExecutorService` | حجم کد: ~۷۰۰ خط جاوا

## معرفی

MiniHTTP یک وب‌سرور HTTP/1.1 **بدون هیچ فریم‌ورکی** است — نه Spring، نه Jetty، فقط JDK. هدف: دیدنِ آنچه زیر همه‌ی فریم‌ورک‌ها می‌گذرد. وقتی `curl` به سرور می‌زنید، این اتفاق می‌افتد: TCP accept → خواندن درخواست تا header های خالی → parse خط اول و header ها → تطبیق با route ها → اجرای middleware ها → handler → serialize پاسخ → نوشتن روی socket.

قابلیت‌ها:
- **Thread pool** با `ExecutorService` برای پردازش همزمان request ها
- **Parse/Serialize** کامل HTTP/1.1: متد، مسیر، query string، header ها (case-insensitive)، body با `Content-Length`، **keep-alive**
- **Router** با تطبیق متد+مسیر و **پارامتر مسیر** (`/api/notes/:id`)
- **سرو فایل استاتیک** با تشخیص MIME و پیش‌فرض `index.html`
- **JSON API** با serializer/parser دست‌ساز (بدون کتابخانه!)
- **Middleware**: لاگ، CORS، اندازه‌گیری زمان
- **Graceful shutdown** با ShutdownHook و `awaitTermination`
- **اپ دمو**: «دفترچه‌ی یادداشت» — API + رابط HTML

## معماری

```
accept-loop (Server)
   └── ThreadPool (ExecutorService, 16 thread)
        └── ConnectionHandler (keep-alive loop)
             ├── HttpRequest.parse()   ← از InputStream خام
             ├── Middleware chain: logging → timing → CORS
             ├── Router.match(method, path)
             │     ├── StaticFileHandler  ← GET / , /app.js , ...
             │     └── GalleryApp routes  ← /api/notes ...
             └── HttpResponse.write()   ← serialize روی OutputStream
```

```
src/com/minihttp/
├── Main.java              ← پیکربندی + راه‌اندازی + shutdown hook
├── Server.java            ← accept loop + thread pool + graceful stop
├── http/HttpRequest.java  ← parser درخواست (request line + headers + body)
├── http/HttpResponse.java ← builder پاسخ + serialize
├── router/Router.java     ← جدول route ها + تطبیق :param
├── router/Handler.java    ← functional interface (req, res) -> void
├── middleware/Middleware.java ← ترکیب middleware ها (chain)
├── json/Json.java         ← serializer + parser دستی JSON
├── staticfiles/StaticFileHandler.java
└── demo/NotesApp.java     ← اپ دمو: API یادداشت‌ها + HTML
webroot/
├── index.html             ← رابط کاربری دمو (fetch به API)
└── app.js
```

## مفاهیم آموزشی مرتبط

| مفهوم | کجا؟ |
|---|---|
| Socket/TCP | `Server` — accept و خواندن خام |
| Thread pool | `Executors.newFixedThreadPool` + صف داخلی |
| Graceful shutdown | `shutdown()` + `awaitTermination` + ShutdownHook |
| Functional interface / lambda | `Handler` و `Middleware` — chain ساختمان |
| Producer/Consumer سبک | pipeline درخواست→پاسخ |
| String parsing | `HttpRequest` (HTTP) و `Json` (JSON) |
| Concurrency | state مشترک یادداشت‌ها با `ConcurrentHashMap` |

## پیش‌نیاز

- JDK 21 و `curl`:
```bash
java -version && curl --version
```

## Build و Run (لینوکس)

```bash
cd 02-projects/project2-intermediate-minihttp

# کامپایل همه‌ی سورس‌ها به پوشه‌ی out
javac -encoding UTF-8 -d out $(find src -name '*.java')

# اجرا (پیش‌فرض: پورت 8080، ریشه‌ی استاتیک webroot/)
java -cp out com.minihttp.Main

# با پورت دلخواه:
java -cp out com.minihttp.Main --port 9090
```

## تست با curl (QA)

```bash
# صفحه‌ی استاتیک
curl -s http://localhost:8080/ | head -5

# فایل JS با MIME درست
curl -si http://localhost:8080/app.js | head -4

# فهرست یادداشت‌ها (JSON)
curl -s http://localhost:8080/api/notes

# افزودن یادداشت
curl -s -X POST http://localhost:8080/api/notes \
     -H 'Content-Type: application/json' \
     -d '{"title":"خرید","body":"شیر، نان، عسل"}'

# جزئیات یک یادداشت (پارامتر مسیر)
curl -s http://localhost:8080/api/notes/1

# حذف
curl -s -X DELETE http://localhost:8080/api/notes/1

# آمار
curl -s http://localhost:8080/api/stats

# CORS header ها را ببینید
curl -si -H 'Origin: http://example.com' http://localhost:8080/api/notes | head -8

# مسیر ۴۰۴
curl -si http://localhost:8080/چیز-غایب | head -3

# graceful shutdown: Ctrl+C بزنید — لاگ «shutting down» را می‌بینید
```

## توضیح کد (نکات کلیدی)

### ۱) Parse درخواست — HTTP سطر-محور است

```
POST /api/notes HTTP/1.1\r\n
Host: localhost:8080\r\n
Content-Type: application/json\r\n
Content-Length: 35\r\n
\r\n
{"title":"خرید","body":"..."}
```
پروتکل = خطوط متنی تا یک خط خالی (فقط `\r\n`)، سپس body به اندازه‌ی `Content-Length`. `HttpRequest.parse` همین را با `BufferedReader` (برای خطوط) + `InputStream` (برای body دقیق) می‌خواند.

### ۲) Keep-alive — اتصال گران را دوباره استفاده کن

HTTP/1.1 پیش‌فرض connection را باز نگه می‌دارد؛ worker در حلقه می‌ماند تا client بنشیند یا timeout شود. با header `Connection: close` (یا HTTP/1.0) حلقه می‌شکند.

### ۳) Router با :param

```java
router.get("/api/notes/:id", (req, res) -> {
    long id = Long.parseLong(req.pathParam("id"));
    ...
});
```
تطبیق قطعه‌به‌قطه: اگر قطعه با `:` شروع شد، مقدارش در `pathParams` ذخیره می‌شود.

### ۴) Middleware — پیازِ composition

```java
Handler pipeline = Middleware.logging().around(Middleware.timing().around(router::dispatch));
```
هر middleware «دور» باقی زنجیره را می‌پوشاند — همان الگویی که Express/Koa هم دارند. CORS header ها **قبل** از اجرای handler اضافه می‌شوند؛ لاگ، **بعد** از پایان کار، کل زمان را چاپ می‌کند.

### ۵) Thread pool و graceful shutdown

accept در `ServerSocket` بلاک می‌شود؛ برای توقف باید `close()` شود تا `accept` با exception بیدار شود. سپس `pool.shutdown()` + `awaitTermination(5s)` به worker ها فرصت تمام‌کار می‌دهد. `ShutdownHook` این‌ها را روی Ctrl+C اجرا می‌کند.

### ۶) چرا کلاس‌های wrapper ما «بدون فریم‌ورک» کار می‌کنند؟

چون HTTP فقط متن روی TCP است. هر framework (Tomcat، Netty، Spring) همین منطق را با بهینه‌سازی (buffer مستقیم، event loop، HTTP/2) پیچیده‌تر کرده است.

## تمرین‌ها (۵+)

1. **chunked transfer-encoding:** خواندن body بدون Content-Length (چالش واقعی!).
2. **محدود کردن سایز body:** درخواست‌های بزرگ‌تر از ۱MB را با 413 رد کنید.
3. **middleware احراز هیئت:** header `Authorization: Bearer secret` را الزامی کنید برای `/api/*`.
4. **rate limit ساده:** با `ConcurrentHashMap<String, AtomicLong>` هر IP حداکثر N request در دقیقه (429 برگردانید).
5. **تغییر به virtual thread:** pool را با `Executors.newVirtualThreadPerTaskExecutor()` عوض کنید و تفاوت را با `ab -n 5000` بسننجید.
6. **پشتیبانی HEAD:** مثل GET ولی بدون body (Content-Length حفظ شود).
7. **persistent store:** یادداشت‌ها را در فایل JSON ذخیره کنید (از `Json` همین پروژه استفاده کنید).
8. **تست خودکار:** اسکریپت bash بنویسید که همه‌ی curl های بالا را اجرا و status code ها را چک کند.
