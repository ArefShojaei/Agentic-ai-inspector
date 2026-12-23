# پروژهٔ ۱ — دفترچهٔ یادداشت CLI (NotesApp)

<div dir="rtl">

دفترچهٔ یادداشت تعاملیِ خط فرمان با **C# 12 / .NET 8** — اولین پروژهٔ عملی این بستهٔ آموزشی. هدف: به‌کارگیریِ هم‌زمانِ record، LINQ، `System.Text.Json`، async I/O و الگوی REPL در یک برنامهٔ واقعی و کوچک (حدود ۵۰۰ خط).

## معرفی

برنامه یک REPL (Read-Eval-Print Loop) است که در آن یادداشت می‌سازید، ویرایش می‌کنید، پین می‌کنید، با تگ دسته‌بندی و با عبارت دلخواه جست‌وجو می‌کنید. داده‌ها به‌صورت JSON در `~/.notesapp.json` (یا مسیر دلخواه) ذخیره می‌شوند.

## مفاهیم آموزشی مرتبط

| مفهوم | کجا در کد | فصل آموزش |
|---|---|---|
| `record` + `with` | ویرایش بدون تخریب در `NoteStore.Update` | فصل ۲ و ۵ |
| Nullable Reference Types | کل پروژه با `<Nullable>enable</Nullable>` | فصل ۲ |
| LINQ (`Where/OrderBy/SelectMany/Aggregate`) | `Search`، `ByTag`، `Stats` | فصل ۷ |
| `System.Text.Json` (serialize/deserialize + options) | `NoteStore.Load/Save` | — |
| async file I/O | `LoadAsync`/`SaveAsync` + ذخیرهٔ atomic با tmp+move | فصل ۱۰ |
| الگوی try-parse | `TryReadId` در REPL | فصل ۹ |
| switch expression روی رشته | dispatch دستورها در `Repl.RunAsync` | فصل ۲ |
| separation of concerns | `Models/` `Services/` `Commands/` | — |
| self-test بدون فریم‌ورک | `Program.cs` → `dotnet run -- test` | فصل ۱۲ |

## معماری

```
┌───────────────┐      فرمان       ┌───────────────┐   LINQ/record    ┌─────────────┐
│   کاربر        │ ───────────────► │  Commands/    │ ───────────────► │  Services/  │
│  (ترمینال)     │ ◄─────────────── │   Repl.cs     │ ◄─────────────── │ NoteStore.cs│
└───────────────┘   خروجی/سؤال      │  I/O و UI     │   نتایج          └──────┬──────┘
                                    └───────────────┘                       │ async
                                                                           ▼
                                                                    ┌─────────────┐
                                                                    │  Models/    │
                                                                    │  Note.cs    │
                                                                    │  (record)   │
                                                                    └──────┬──────┘
                                                                           │ JSON
                                                                           ▼
                                                                    ~/.notesapp.json
```

- **Models** — مدل داده (`Note` record)؛ کاملاً dumb و serialization-friendly.
- **Services** — تمام منطق دامنه؛ واحد تست شدن بدون UI.
- **Commands** — لایهٔ تعامل با کاربر؛ فقط خواندن ورودی/چاپ خروجی.

## پیش‌نیاز

- .NET SDK 8 (راهنمای نصب در `../00-README.md`).
- بدون هیچ پکیج خارجی — فقط BCL.

## build و run (لینوکس)

```bash
cd 02-projects/project1-basic-notesapp

dotnet build               # کامپایل
dotnet run                 # اجرای REPL (ذخیره در ~/.notesapp.json)
dotnet run -- test         # اجرای self-test (۱۳ assertion)
dotnet run -- --file /tmp/my-notes.json   # فایل دلخواه
```

نمونهٔ نشست:

```
notes> add
عنوان: یادداشت خرید
متن: شیر، نان، پنیر
تگ‌ها (با کاما، خالی مجاز): خانه,فوری
✅ یادداشت #1 ساخته شد.

notes> pin
شناسه (#id): 1
📌 یادداشت #1 پین شد.

notes> find خرید
1 نتیجه:
  #1  📌 یادداشت خرید   [خانه,فوری] 2024/05/17 12:30

notes> stats
📊 مجموع: 1 یادداشت | پین‌شده: 1 | تگ‌ها: خانه, فوری | قدیمی‌ترین: 2024/05/17

notes> exit
💾 ذخیره شد. خداحافظ!
```

## توضیح کد (نکات کلیدی)

### ۱) record و ویرایش non-destructive

```csharp
var updated = note with { Title = title ?? note.Title, UpdatedAt = DateTime.Now };
```
`with` کپیِ جدیدی با تغییراتِ خواسته‌شده می‌سازد — اصلِ immutability حفظ می‌شود وhistory اشتباهاتِ mutable state حذف می‌گردد.

### ۲) ذخیرهٔ atomic

```csharp
var tmp = _path + ".tmp";
await using (var stream = File.Create(tmp))
    await JsonSerializer.SerializeAsync(stream, _notes, JsonOpts);
File.Move(tmp, _path, overwrite: true);
```
اگر حین نوشتن process ترکید، فایل اصلی دست‌نخورده می‌ماند. `await using` یعنی `DisposeAsync` تضمینی (فصل ۶ و ۱۰).

### ۳) جست‌وجو با LINQ

`Search` همه‌جا (عنوان/متن/تگ‌ها) با `OrdinalIgnoreCase` جست‌وجو می‌کند، پین‌شده‌ها اول مرتب می‌شوند (`OrderByDescending(n => n.Pinned)`) — ترکیب چند عملگر deferred و در انتها `ToList` برای materialize.

### ۴) dispatch با switch expression

دستورهای کاربر با یک `switch` روی رشته به handler ها می‌روند؛ افزودن دستور جدید فقط یک arm جدید است — بدون زنجیرهٔ `if/else if` — فصل ۲.

### ۵) self-test

`dotnet run -- test` در فایل موقتی، سناریوی کامل (ساخت→ویرایش→پین→ذخیره→بارگذاری→جست‌وجو→حذف) را می‌سنجد؛ الگوی AAA و در پایان cleanup. در پروژهٔ واقعی همین‌ها را با xUnit و `[Fact]` بنویسید (فصل ۱۲).

## تمرین‌ها (۵+)

1. **دستور `export`**: خروجی Markdown از همهٔ یادداشت‌ها در فایلی جدا (`#title\nbody\n#tags`).
2. **پس‌گرفتن حذف**: `del` پشت سر هم با پشتهٔ undo (چه چیز از فصل ۳ کمک می‌کند؟).
3. **یادداشت مهم (important)**: علاوه بر `Pinned` یک سطح اولویت `enum Priority { Low, Normal, High }` اضافه کنید و مرتب‌سازی را تغییر دهید — دقت کنید تغییر schema یعنی migration در Load.
4. **جست‌وجوی تاریخ**: `find --after 2024/01/01` با `TryParseExact` و culture فارسی.
5. **کنترل همزمانی**: دو instance برنامه هم‌زمان باز شوند — با `FileShare` یا قفل فایل، از دست رفتن داده را جلوگیری کنید.
6. **تبدیل تست‌ها به xUnit**: پروژهٔ `dotnet new xunit` بسازید و ۱۳ assertion فعلی را به `[Fact]`/`[Theory]` منتقل کنید.

</div>
