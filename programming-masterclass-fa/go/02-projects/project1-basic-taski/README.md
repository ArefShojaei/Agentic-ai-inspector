# پروژهٔ ۱ — taski: مدیر تسک در ترمینال

> اولین پروژهٔ عملی بسته: یک TODO CLI کامل با Go و فقط standard library. هدف این پروژه تثبیت مطالب فصل‌های ۲ تا ۵ و ۱۱ است: struct، slice، map، JSON، flag parsing، جدول خروجی و table-driven tests.

## معرفی

`taski` یک ابزار خط فرمان برای مدیریت تسک‌های شخصی است:

- افزودن تسک با **اولویت** (۱=فوری … ۵=کم) و **تگ‌های دلخواه**
- فهرست با **جدول رنگی**، مرتب‌شده بر اساس وضعیت/اولویت
- علامت‌گذاری انجام (`done`)، حذف (`del`)، **جست‌وجو** (`search`)
- نوار **پیشرفت** (`stats`)
- **ماندگاری کامل** در فایل JSON (`~/.taski.json` یا مسیر `TASKI_FILE`)

## مفاهیم آموزشی مرتبط

| مفهوم | کجا در کد |
|---|---|
| struct و JSON tags (`omitempty`) | `internal/task/task.go` |
| slice و idiom حذف عنصر | `internal/store/store.go` — `Delete` |
| خطاهای sentinel + `errors.Is` | `internal/store/store.go` — `ErrNotFound` |
| `fmt.Errorf` با `%w` | همهٔ خطاهای wrap شده |
| `flag.FlagSet` برای subcommand | `cmd/taski/main.go` |
| قالب‌بندی عرض ثابت (`%-8s`) و رنگ ANSI | `printTable` |
| write-to-temp + rename برای ذخیرهٔ امان | `Store.Save` |
| table-driven tests + `t.TempDir` | `internal/store/store_test.go` |

## معماری

```
project1-basic-taski/
├── go.mod
├── README.md
├── cmd/
│   └── taski/
│       └── main.go        ← فقط UI: پارس فرمان، رنگ، جدول (بدون منطق)
└── internal/
    ├── task/
    │   ├── task.go        ← مدل: Task، Status، مرتب‌سازی، Matches
    │   └── task_test.go
    └── store/
        ├── store.go       ← منطق: CRUD، جست‌وجو، Load/Save JSON
        └── store_test.go
```

جداسازی `cmd` (رابط) از `internal` (منطق) باعث می‌شود منطق بدون ترمینال تست‌پذیر باشد — الگوی استاندارد layout.

## پیش‌نیاز

- Go ≥ 1.22 (برای `for range n` و behavior متغیر حلقه)
- هیچ وابستگی خارجی — فقط stdlib

## build و run (لینوکس)

```bash
cd 02-projects/project1-basic-taski

# اجرای سریع بدون ساخت binary
go run ./cmd/taski add "تمرین اول" -p 2 -tags "go"

# ساخت binary و استفادهٔ روزمره
go build -o taski ./cmd/taski
./taski add "خواندن فصل concurrency" -p 1 -tags "go,آموزش"

# فایل دادهٔ دلخواه (پیش‌فرض: ~/.taski.json)
export TASKI_FILE=/tmp/my-tasks.json

# تست و بررسی کیفیت
go test ./...            # همهٔ تست‌ها
go test -v -cover ./...  # جزئیات + پوشش
go vet ./...
gofmt -l .               # باید خروجی خالی بدهد
```

## دستورها

```text
taski add "عنوان" [-p 1..5] [-tags "a,b"]   افزودن
taski list [-a] [-tag تگ]                   فهرست (-a شامل انجام‌شده‌ها)
taski done <id>                             علامت انجام
taski del <id>                              حذف
taski search <متن>                          جست‌وجو در عنوان/تگ
taski stats                                 نوار پیشرفت
```

نمونهٔ خروجی `list`:

```
 ID   وضعیت  اولویت   عنوان
────────────────────────────────────────────────────
   2  باز    P1       یادگیری فصل concurrency [go,آموزش]
   1  انجام  P4       خرید شیر [خوراک]

خلاصه: 1/2 انجام‌شده
```

## توضیح کد (نقاط کلیدی)

**۱) مدل جداست از ذخیره.** `internal/task` فقط «چیزی که یک تسک است» را می‌داند؛ `internal/store` «چطور نگهش داریم» را. برای همین تست task حتی بدون فایل هم معنا دارد.

**۲) JSON tags.** فیلد `DoneAt *time.Time` با tag `json:"done_at,omitempty"` تا وقتی nil است در فایل نیاید — `omitempty` روی pointer یعنی حذف کامل کلید.

**۳) حذف از slice** (idiom استاندارد):

```go
s.tasks = append(s.tasks[:i], s.tasks[i+1:]...)
```

**۴) خطاها:** `ErrNotFound` یک sentinel است؛ خطاهای واقعی با `fmt.Errorf("%w: id=%d", ErrNotFound, id)` wrap می‌شوند تا caller با `errors.Is` چک کند.

**۵) Save امان:** به فایل موقت می‌نویسیم و `os.Rename` می‌کنیم؛ اگر وسط نوشتن برق قطع شود، فایل اصلی سالم می‌ماند (rename روی یک filesystem اتمی است).

**۶) پرچم‌ها هر جا بایستند:** چون `flag.Parse` روی اولین آرگومان غیر-flag متوقف می‌شود، تابع `reorderFlags` پرچم‌ها را به ابتدا می‌آورد تا `taski add "متن" -p 1` هم کار کند.

**۷) جدول:** با `fmt.Printf("%4d %-8s %s")` عرض ستون‌ها ثابت می‌شود؛ رنگ‌ها escape sequence های ANSI هستند (`\033[31m` … `\033[0m`).

## ساختار تست‌ها

- `TestAdd` و `TestParseID` — **table-driven**: جدولی از cases با نام، ورودی، خروجیِ انتظاری.
- `TestMarkAndPersistence` — رفتار state + ذخیره/بارگذاری واقعی با `t.TempDir()` (پوشهٔ موقت منحصربه‌فرد هر تست — خودکار پاک می‌شود).
- `TestNotFound` — `errors.Is` روی زنجیرهٔ wrap.
- `TestSearch` — رفتار جست‌وجو فارسی/انگلیسی/case-insensitive.

## تمرین‌ها (۵+)

1. **فرمان `edit`**: تغییر عنوان/اولویت تسک موجود (`taski edit 3 -p 1 -title "..."`).
2. **فرمان `archive`**: انتقال به status `archived` (enum آماده است!) و نمایش فقط با `-a`.
3. **ذخیرهٔ backup خودکار**: قبل از هر `Save`، نسخهٔ قبلی را به `tasks.json.bak` کپی کن.
4. **خروجی JSON برای pipe شدن**: `taski list -json` که با `json.Encoder` لیست را JSON چاپ کند تا در `jq` قابل استفاده باشد.
5. **فرمان `note`**: فیلد یادداشت متنی چندخطی روی تسک و نمایش آن در `taski show <id>`.
6. **مرتب‌سازی دلخواه**: پرچم `-sort created|priority|title` برای `list`.
7. **تست بیشتر**: یک table-driven test برای `task.Less` بنویسید تا ترتیب مرتب‌سازی را قفل کنید.
