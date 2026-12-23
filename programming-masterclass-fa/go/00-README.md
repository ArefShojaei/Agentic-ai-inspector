# بستهٔ آموزشی زبان Go — نسخهٔ فارسی

> یک مسیر کامل و پروژه‌محور برای یادگیری زبان Go از مبانی تا موضوعات پیشرفته؛ به زبان فارسی روان و با اصطلاحات فنی استاندارد.

## این بسته برای کیست؟

اگر برنامه‌نویس هستید، حداقل یک زبان دیگر (مثل Python، Java یا C++) بلدید و می‌خواهید Go را **عمیق و اصولی** یاد بگیرید، این بسته برای شماست. فرض ما این نیست که مبتدی هستید؛ فرض ما این است که می‌خواهید «Go را به سبک Go» بنویسید، نه اینکه الگوهای زبان قبلی‌تان را به Go منتقل کنید.

## ساختار بسته

```
go/
├── 00-README.md              ← همین فایل؛ نقشهٔ کل مسیر
├── 01-tutorial/
│   ├── README.md             ← آموزش جامع ۱۲ فصلی (فارسی)
│   └── examples/             ← ~۲۰ فایل مستقل قابل اجرا با go run
└── 02-projects/
    ├── project1-basic-taski/      ← TODO CLI با JSON persistence و تست
    ├── project2-intermediate-restapi/  ← REST API + داشبورد وب + middleware
    └── project3-advanced-gosh/    ← یک shell کامل با pipeline و redirect
```

## مسیر پیشنهادی یادگیری

| مرحله | محتوا | زمان تقریبی |
|---|---|---|
| ۱ | فصل‌های ۱ تا ۴ آموزش + اجرای مثال‌های ch01 تا ch04 | ۳–۴ ساعت |
| ۲ | فصل‌های ۵ تا ۹ (composite types، interface، GC، خطا) | ۴–۵ ساعت |
| ۳ | فصل ۱۰ (concurrency — قلب Go) + مثال‌ها | ۳ ساعت |
| ۴ | فصل‌های ۱۱ و ۱۲ (تست و idiom ها) | ۲ ساعت |
| ۵ | پروژهٔ ۱: taski | ۲–۳ ساعت |
| ۶ | پروژهٔ ۲: restapi | ۴–۶ ساعت |
| ۷ | پروژهٔ ۳: gosh | ۶–۸ ساعت |

## پیش‌نیاز نصب

```bash
# اگر Go نصب نیست (لینوکس، amd64):
wget https://go.dev/dl/go1.22.linux-amd64.tar.gz
sudo rm -rf /usr/local/go && sudo tar -C /usr/local -xzf go1.22.linux-amd64.tar.gz
export PATH=/usr/local/go/bin:$PATH
go version
```

## قواعد اجرای مثال‌ها

هر فایل در `01-tutorial/examples/` **مستقل** (standalone) است:

```bash
cd 01-tutorial/examples
go run ch01_hello.go
```

هیچ وابستگی خارجی وجود ندارد؛ همهٔ کدها فقط با **standard library** نوشته شده‌اند تا آفلاین هم build و تست شوند.

## قواعد اجرای پروژه‌ها

```bash
# پروژهٔ ۱
cd 02-projects/project1-basic-taski
go run ./cmd/taski
go test ./...

# پروژهٔ ۲
cd 02-projects/project2-intermediate-restapi
go run ./cmd/server
go test ./...

# پروژهٔ ۳
cd 02-projects/project3-advanced-gosh
go build -o gosh ./cmd/gosh
./gosh
```

## فهرست فصل‌های آموزش

۱. Go چیست و فلسفهٔ آن — نصب، ابزارها، hello world
۲. متغیرها، انواع داده، const و iota، رشته‌ها
۳. کنترل جریان — if، for، switch، defer
۴. توابع — مقادیر بازگشتی چندگانه، closure، init
۵. انواع ترکیبی — slice و رازهای درونی، map، struct
۶. متدها — value/pointer receiver و method sets
۷. interface ها — رضایت ضمنی و دام nil
۸. مدل حافظه و Garbage Collector
۹. مدیریت خطا — error به‌عنوان مقدار
۱۰. **Concurrency** — goroutine، channel، context
۱۱. تست و ساختار پروژه
۱۲. Idiom ها و الگوهای طراحی در Go

## نکات نگارشی این بسته

- اصطلاحات فنی پرکاربرد به‌صورت لاتین حفظ شده‌اند: goroutine، channel، GC، stack، heap و…
- کامنت‌های کد ترکیبی‌اند: توضیح آموزشی/کلیدی به فارسی + نکات تکنیکال کوتاه به انگلیسی.
- همهٔ کدها با `gofmt` قالب‌بندی شده‌اند و با `go vet` بررسی شده‌اند.
