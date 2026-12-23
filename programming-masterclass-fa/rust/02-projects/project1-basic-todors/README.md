# پروژهٔ ۱ — «todors»: اپ مدیریت کارها (todo CLI) 🦀

| | |
|---|---|
| سطح | مبتدی (پس از فصل‌های ۱–۹ tutorial) |
| حجم کد | ~۹۰۰ خط (با تست‌ها و کامنت‌ها) |
| وابستگی | **فقط std** — هیچ crate خارجی نداریم! |
| مفاهیم تمرین‌شده | struct/enum، ownership، Result و `?`، ماژول‌بندی، JSON دستی، ANSI colors، unit test |

## معرفی

«todors» یک اپ خط فرمانی برای مدیریت کارهاست مثل `todo.txt` ولی کوچک و آموزشی. هدف این پروژه این است که ببینید **فقط با کتابخانهٔ استاندارد Rust** می‌شود یک اپ واقعی ساخت: پارس آرگومان، ذخیرهٔ داده، خروجی رنگی، تست — همه بدون حتی یک crate خارجی.

جالب‌ترین بخش پروژه: **serializer JSON دستی**. عمداً از `serde` استفاده نکردیم تا خودتان escape کردن رشته‌ها، پارس بازگشتی و مدیریت خطا را بنویسید و بفهمید.

## مفاهیم مرتبط (از tutorial)

- فصل ۳: struct و enum با داده (`Priority`)
- فصل ۵: ownership — move آرگومان‌ها به `Command`، قرض `&[Todo]`
- فصل ۷: impl، associated functions، trait استاندارد (`Display`)
- فصل ۹: `Result`، `?`، `From` برای تبدیل خطا، `AppError` یکپارچه
- فصل ۱۲: iteratorها در فیلتر/نمایش (`iter().filter().map()`)

## معماری

```
src/
├── main.rs       ← لایهٔ نازک ورودی: env → parse → load → execute → exit code
├── lib.rs        ← قلب منطق: execute() + AppError + تست‌های integration منطق
├── todo.rs       ← مدل داده: Todo، Priority، Filter + چاپ رنگی ANSI
├── cmd.rs        ← پارس آرگومان → enum Command (رشتهٔ خام → داده ساخت‌یافته)
└── storage.rs    ← ذخیره JSON: serialize() و deserialize() کاملاً دستی
```

جریان داده:

```
argv: Vec<String> ──(cmd::parse)──▶ Command ──(lib::execute)──▶ تغییر Vec<Todo>
                                              │                        │
todos.json ◀──(storage::save/load)────────────┘◀───── چاپ رنگی (todo::print_todos)
```

چرا `main.rs` جدا از `lib.rs`؟ چون `cargo test` فقط lib را تست می‌کند؛ هرچه منطق در lib باشد، تست‌پذیرتر است. `main.rs` فقط «چسب» است.

### نکات آموزشی کلیدی در کد

| فایل | الگو |
|---|---|
| `cmd.rs` | enum `Command` به‌عنوان «نمای ساخت‌یافتهٔ ورودی کاربر» — به‌جای if/else روی رشته‌ها |
| `storage.rs` | recursive descent parser کوچک + escape handling + `\uXXXX` |
| `storage.rs` | نوشتن اتمیک (اول `.tmp` بعد `rename`) تا خرابی وسط نوشتن فایل را از بین ببرد |
| `todo.rs` | ANSI escape codes برای رنگ (`\x1b[32m`…) |
| `lib.rs` | `impl From<io::Error> for AppError` → `?` خودش تبدیل می‌کند |

## پیش‌نیاز

- Rust نصب‌شده (rustup) — نسخهٔ 1.70 به بالا
- لینوکس/macOS (ANSI codes در ویندوز cmd قدیمی کار نمی‌کند)

## build و run (لینوکس)

```bash
cd project1-basic-todors
cargo build              # بیلد debug
cargo run -- help        # راهنما
cargo test               # اجرای ۲۷ تست
cargo build --release    # بیلد بهینه
```

استفادهٔ روزمره (باینری مستقیم):

```bash
./target/debug/todors add "یادگیری ownership" -p high
./target/debug/todors add "خرید نان" -p low
./target/debug/todors list
./target/debug/todors list --all
./target/debug/todors list --done
./target/debug/todors done 2
./target/debug/todors remove 3
```

فایل داده: `todos.json` در پوشهٔ جاری (یا مسیر دلخواه با متغیر محیطی):

```bash
TODORS_FILE=~/.todors.json ./target/debug/todors list
```

کدهای خروج: `0` موفق، `2` خطای کاربرد، `3` خطای داده — برای اسکریپت‌نویسی.

## توضیح کد (گزیده)

### پارس فرمان (cmd.rs)

```rust
pub enum Command {
    Add { title: String, priority: Priority },
    List { all: bool, filter: Filter },
    Done { id: u32 },
    Remove { id: u32 },
    Help,
}
```

ورودی خام به این enum پارس می‌شود؛ بعد هر تکه از برنامه فقط با `Command` کار می‌کند. توجه کنید `title: String` **مالکیت** رشته را دارد — پارس فقط یک بار allocation می‌کند و هیچ cloneی در طول مسیر نیست.

### سریالایزر دستی (storage.rs)

```rust
fn json_escape(s: &str) -> String {
    // " → \"  ،  \ → \\  ،  \n → \\n  ،  کنترلی‌ها → \u00XX
    // حروف فارسی دست‌نخورده می‌مانند — JSON خودش UTF-8 است
}
```

پارس برگشتی یک `Parser` با pointer `pos` است که `read_todo` آبجکت‌ها را یکی‌یکی می‌خورد؛ همهٔ توابع `Result<_, AppError>` برمی‌گردانند تا خطای «فایل خراب» به‌صورت type-safe به بالا منتقل شود.

### ذخیرهٔ اتمیک

```rust
fs::write(&tmp, json.as_bytes())?;   // اول فایل موقت
fs::rename(&tmp, &store.path)?;      // بعد جابه‌جایی اتمیک
```

اگر برنامه وسط نوشتن کرش کند، فایل اصلی سالم می‌ماند — تکنیکی که در اپ‌های واقعی هم استفاده می‌شود.

## تمرین‌ها (۵+)

1. **فرمان `edit`**: `todors edit <id> <عنوان جدید>` — عنوان یک کار را عوض کند. (راهنمایی: `iter_mut().find()`)
2. **مرتب‌سازی**: `list --sort priority|id|title` — با `sort_by_key` روی فیلد دلخواه. اولویت‌ها به ترتیب زیاد > متوسط > کم.
3. **فرمان `clear`**: حذف همهٔ انجام‌شده‌ها — `todos.retain(|t| !t.done)`.
4. **فیلتر متن**: `list --find <عنوان>` — جست‌وجوی زیررشته‌ای (case-insensitive) در عنوان.
5. **فرمت خروجی JSON**: `list --json` — خروجی همان serialize خودمان را چاپ کند (برای pipe به `jq`).
6. **(سخت‌تر) بازگشت تاریخ**: فیلد `created: u64` (timestamp) به Todo اضافه کنید و در JSON ذخیره/بارگذاری کنید — باید هم serializer هم parser و هم تست‌ها را آپدیت کنید.
7. **(چالش) بدون Vec موقت**: در `serialize` بدون ساختن `Vec<String>` واسط، مستقیم در یک `String` با iterator بنویسید (راهنمایی: `fold`).

## شروع سریع برای آزمایش دستی

```bash
cargo test                    # همهٔ تست‌ها سبز باشند
TODORS_FILE=/tmp/t.json cargo run -- add "آزمون" -p high
TODORS_FILE=/tmp/t.json cargo run -- list
cat /tmp/t.json               # JSON دست‌ساز را ببینید!
```
