# 🚀 مسیر کامل یادگیری کاربردی جاوا — نسخه پروژه‌محور

این پروژه همراهِ سند آموزشی توست. همه فازها با کد کامل و قابل اجرا هستند.

## ساختار پوشه‌ها

```
java-journey/
├── README.md                      ← همین فایل (شروع از اینجا)
├── ROADMAP.md                     ← نقشه راه کامل، برنامه هفتگی، تمرین‌ها
├── capabilities.md                ⭐ قابلیت‌های جاوا با مثال + مزایا/معایب + موقعیت‌های کاربرد
├── ethics.md                      ← اخلاق و مرزهای قانونی (فصل مستقل)
├── phase01-basics/                ← مبانی + اولین اجرا روی JVM
├── phase02-oop-auth/              ← سیستم Auth با OOP، Record، Sealed
├── phase03-instagram-model/       ← مدل داده اینستاگرام + LRU Cache
├── phase04-modern-java/           ← Notification Service با Pattern Matching و Streams
├── phase05-notification-store/    ← ذخیره‌سازی فایل‌محور اعلان‌ها
├── phase06-concurrency/           ⭐ Virtual Threads و ارسال موازی اعلان
├── phase07-telegram-server/       ⭐ سرور چت تلگرام‌مانند با Socket خام
├── phase08-auth-security/         ← JWT دستی + Rate Limiter اینستاگرام‌مانند
├── phase09-hidden-powers/         ⭐ Reflection، Bytecode، GC، ابزارهای JDK
└── final-project-minitelegram/    ← پروژه نهایی: چک‌لیست و ساختار
```

## چطور اجرا کنم؟

نیاز: **JDK 21 یا بالاتر** (چون Virtual Threads از 21 رسمی شده). از adoptium.net نصب کن.

```bash
# هر فایل تک‌فایلی:
javac Hello.java && java Hello

# فازهایی که package دارند، از ریشه src اجرا کن:
cd phase02-oop-auth/src
javac auth/Main.java
java auth.Main

# سرور چت: یک ترمینال سرور، دو ترمینال کلاینت
cd phase07-telegram-server/src
javac server/ChatServer.java client/ChatClient.java
java server.ChatServer      # ترمینال ۱
java client.ChatClient      # ترمینال ۲ و ۳ → بینشان چت کن!
```

## ترتیب مطالعه

همان ترتیب شماره فازها: 0→1→2→…→9، بعد پروژه نهایی.
هر فاز یک تمرین دارد — قبل از رفتن به فاز بعد، تمرین را کامل کن.
