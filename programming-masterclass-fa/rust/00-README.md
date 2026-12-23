# بستهٔ آموزشی زبان برنامه‌نویسی Rust (فارسی)

به بستهٔ آموزشی جامع Rust خوش آمدید! این بسته برای کسانی طراحی شده که برنامه‌نویسی را بلدند و می‌خواهند Rust را از پایه تا سطح متوسط–پیشرفته یاد بگیرند. همهٔ متن‌ها به فارسی روان نوشته شده‌اند و اصطلاحات فنی پرکاربرد (ownership، borrow، lifetime، trait و…) به شکل لاتین حفظ شده‌اند تا با مستندات رسمی و جامعهٔ Rust سازگار باشید.

## ساختار بسته

```
rust/
├── 00-README.md                        ← همین فایل: نقشهٔ کلی بسته
├── 01-tutorial/
│   ├── README.md                       ← آموزش جامع ۱۲ فصلی (Rust 2021 edition)
│   └── examples/                       ← ~۲۰ فایل کد مستقل (ch01 تا ch12)
├── 02-projects/
│   ├── project1-basic-todors/          ← اپ todo-cli فقط با std (مبتدی)
│   ├── project2-intermediate-rush/     ← mini-shell کامل فقط با std (متوسط)
│   └── project3-advanced-rustos/       ← هستهٔ OS کوچک x86_64 با no_std (پیشرفته)
```

## مسیر پیشنهادی یادگیری

| مرحله | محتوا | زمان تقریبی |
|---|---|---|
| ۱ | فصل‌های ۱ تا ۴ tutorial + اجرای مثال‌های ch01 تا ch04 | ۴–۶ ساعت |
| ۲ | فصل‌های ۵ و ۶ (ownership و lifetime — قلب Rust) | ۳–۵ ساعت |
| ۳ | فصل‌های ۷ تا ۱۰ (trait، collections، خطا، الگوها) | ۴–۶ ساعت |
| ۴ | فصل‌های ۱۱ و ۱۲ (concurrency، closures، iterators) | ۳–۵ ساعت |
| ۵ | پروژهٔ ۱: todo-cli | ۲–۴ ساعت |
| ۶ | پروژهٔ ۲: rush mini-shell | ۶–۱۰ ساعت |
| ۷ | پروژهٔ ۳: هستهٔ OS (اختیاری/پیشرفته) | ۸+ ساعت |

## پیش‌نیازها

- آشنایی با حداقل یک زبان برنامه‌نویسی (C/C++/Java/Python/Go و…)
- سیستم‌عامل لینوکس (یا macOS) با ترمینال
- Rust نصب‌شده از طریق [rustup](https://rustup.rs):

```bash
curl --proto '=https' --tlsv1.2 -sSf https://sh.rustup.rs | sh
source "$HOME/.cargo/env"
rustc --version   # باید بالای 1.70 باشد
```

## چطور از این بسته استفاده کنم؟

### مثال‌های tutorial

مثال‌ها عمداً **بدون cargo** و مستقل (standalone) هستند تا ساده باشند:

```bash
cd 01-tutorial/examples
rustc -A dead_code ch01_hello.rs    # کامپایل
./ch01_hello                        # اجرا
```

گزینهٔ `-A dead_code` فقط برای این است که کامپایلر دربارهٔ توابع کمکیِ استفاده‌نشده هشدار ندهد.

### پروژه‌ها

هر پروژهٔ یک `README.md` فارسی کامل دارد (معرفی، معماری، build/run، تمرین). پروژه‌های ۱ و ۲ فقط با **std** نوشته شده‌اند — هیچ crate خارجی ندارند تا وابستگی به شبکه نداشته باشید:

```bash
cd 02-projects/project1-basic-todors
cargo run -- help
cargo test
```

پروژهٔ ۳ (OS) تنها پروژه‌ای است که به nightly toolchain و crateهای `bootloader` و `bootimage` نیاز دارد — جزئیات در README خودش.

## فهرست فصل‌های tutorial

1. Rust چیست و فلسفهٔ آن — cargo و hello world
2. متغیرها، mutability و انواع پایه
3. Data types: tuple، array، slice، String و struct و enum
4. کنترل جریان و قدرت match
5. **Ownership و Borrowing** (قلب Rust)
6. **Lifetime‌ها**
7. Structهای پیشرفته و Traitها
8. Collections: Vec، String، HashMap
9. مدل خطا: panic! و Result و ?
10. Ownership عملی: Rc، Arc، Box، RefCell
11. **Concurrency**: threadها، channelها، Mutex
12. Closures، Iterators و idioms

## قراردادهای نوشتاری

- نقل‌قول‌ها با «» نوشته می‌شوند.
- اصطلاحات فنی رایج لاتین باقی می‌مانند (ownership، borrow checker، trait bound و…).
- کامنت‌های کد ترکیبی‌اند: بخش آموزشی/کلیدی فارسی + بخش تکنیکال کوتاه انگلیسی.
- همهٔ کدها با Rust 2021 edition و rustc تست شده‌اند.

موفق باشید! 🦀
