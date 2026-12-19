# 🗺️ نقشه کلی مسیر (۱۰ فاز)

```
فاز 0: راه‌اندازی و درک JVM          → Hello.java روی JVM
فاز 1: مبانی زبان                     → شمارنده ورود ناموفق، اعتبارسنجی شماره موبایل
فاز 2: OOP واقعی                     → سیستم Auth (پروژه فولدربندی‌شده)
فاز 3: Collections و Generics        → مدل داده اینستاگرام + LRU Cache
فاز 4: Java مدرن                     → Notification Service با Pattern Matching
فاز 5: فایل و I/O                    → دیتابیس فایل‌محور اعلان‌ها
فاز 6: Concurrency و Virtual Threads ⭐ → ارسال‌کننده اعلان همزمان
فاز 7: شبکه: Socket و HTTP          ⭐ → سرور چت تلگرام‌مانند
فاز 8: امنیت و Auth عمیق             → JWT دستی + Rate Limiter
فاز 9: قدرت‌های پنهان                ⭐ → Reflection، Bytecode، GC، پلاگین
فاز 10: اخلاق                        → ethics.md
پروژه نهایی: MiniTelegram
```

## در هر فاز چه چیزی را باید «بگیری»؟

- **فاز 0:** فرق JDK/JRE/JVM، کامپایل و اجرا، دیدن بایت‌کد با `javap -c`.
- **فاز 1:** Static typing، Immutable بودن String، `==` در برابر `.equals()`.
- **فاز 2:** کپسولاسیون، وراثت، Polymorphism، Dependency Injection دستی، Record و Sealed.
- **فاز 3:** `computeIfAbsent`، `TreeSet` با Comparator، LRU Cache با `LinkedHashMap`، Generics محدودشده.
- **فاز 4:** Pattern Matching روی Sealed interface (کامپایلر حالت جاافتاده را می‌گیرد)، Streams، `Optional` فقط برای return type.
- **فاز 5:** `Files.lines` با try-with-resources برای فایل چندگیگابایتی، Serialization، WatchService.
- **فاز 6:** Virtual Thread به‌ازای هر کار، Semaphore برای سقف هم‌زمانی، `ConcurrentHashMap.merge`، ساخت Race Condition واقعی و دیدن خرابی‌اش.
- **فاز 7:** ServerSocket، broadcast، پیام خصوصی `@user`، HttpClient توکار JDK، `System.Logger`.
- **فاز 8:** HMAC، مقایسه timing-safe با `MessageDigest.isEqual`، Refresh Token، secret از Environment Variable.
- **فاز 9:** Annotation سفارشی + Reflection (جادوی Spring بدون Spring)، Bytecode، WeakReference، ابزارهای `jps/jstack/jmap/jstat`، ClassLoader برای سامانه پلاگین.

## 📅 برنامه زمانی (با فرض اینکه برنامه‌نویسی بلدی)

| هفته | فاز | خروجی |
|---|---|---|
| 1 | 0-1 | Hello.java + تمرین شماره موبایل + تسلط بر javac/java/javap |
| 2-3 | 2 | سیستم Auth کامل با Record و sealed |
| 4 | 3 | مدل فید اینستاگرام + LRU Cache |
| 5 | 4 | Notification Service با Pattern Matching |
| 6 | 5 | استور فایل‌محور + تمرین فایل بزرگ |
| 7-8 | 6 | تمرین Race Condition + ParallelNotifier با 200 کاربر (و بعد 100k!) |
| 9-10 | 7 | سرور چت دو نفره در حال کار + HTTP Client |
| 11-12 | 8 | JWT + Rate Limiter کامل |
| 13-14 | 9 | MiniRouter + بازی با jstack و GC |
| 15-18 | نهایی | MiniTelegram کامل (چک‌لیست در پوشه خودش) |

**قاعده یادگیری:** هر روز کد بنویس، حتی ۳۰ دقیقه. بعد از هر فاز، قبل از رفتن به فاز بعد، تمرینش را کامل کن.

## منابع تکمیلی (رایگان)

- dev.java — سایت رسمی آموزش جاوا
- InsideJava.dev — بلاگ تیم جاوا، قابلیت‌های جدید
- Baeldung — مرجع تمرین‌های عملی جاوا خالص
- یک پروژه open-source جاوایی در گیت‌هاب پیدا کن و از فاز 6 به بعد کدش را بخوان.
