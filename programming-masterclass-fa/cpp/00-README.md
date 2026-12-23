# بستهٔ آموزشی جامع ++C مدرن (C++17/20)

[English below]

این بستهٔ آموزشی کامل برای یادگیری **++C مدرن** به زبان فارسی طراحی شده است. مخاطب آن برنامه‌نویسی است که حداقل یک زبان دیگر (مثل Python، Java یا C) را بلد است و می‌خواهد به سطح متوسط/پیشرفتهٔ ++C برسد.

## ساختار بسته

```
cpp/
├── 00-README.md                 ← همین فایل (نقشهٔ راه)
├── 01-tutorial/
│   ├── README.md                ← آموزش جامع ۱۲ فصلی (فارسی)
│   └── examples/                ← ۲۴ فایل نمونهٔ قابل اجرا (ch01 ... ch12)
└── 02-projects/
    ├── project1-basic-bankpp/       ← سیستم بانکی CLI (وراثت + STL + RAII)
    ├── project2-intermediate-jsonlite/  ← کتابخانهٔ JSON کامل (parser + variant)
    └── project3-advanced-toycc/     ← کامپایلر + VM زبان Toy (800+ خط)
```

## مسیر پیشنهادی مطالعه

| مرحله | محتوا | زمان تقریبی |
|---|---|---|
| ۱ | فصل‌های ۱ تا ۴ آموزش + اجرای exampleهای هر فصل | ۲-۳ روز |
| ۲ | فصل‌های ۵ تا ۸ (کلاس، RAII، Move، Polymorphism) | ۳-۴ روز |
| ۳ | فصل‌های ۹ تا ۱۲ (Templates، STL، Errors، Concurrency) | ۳-۴ روز |
| ۴ | پروژهٔ ۱ (bankpp) | ۲ روز |
| ۵ | پروژهٔ ۲ (jsonlite) | ۳ روز |
| ۶ | پروژهٔ ۳ (toycc) | ۵+ روز |

## کامپایل exampleها

```bash
cd 01-tutorial/examples
g++ -Wall -Wextra -std=c++20 ch01_hello.cpp -o ch01
./ch01
```

هر ۲۴ فایل با `-Wall -Wextra -std=c++20` بدون هیچ هشداری کامپایل و با موفقیت اجرا شده‌اند.

## کامپایل پروژه‌ها

هر پروژه Makefile دارد:

```bash
cd 02-projects/project1-basic-bankpp
make && ./bankpp
```

---

# Complete Persian Educational Package for Modern C++

This package teaches **modern C++ (C++17/20)** in fluent Persian. Target audience: programmers who already know another language. It contains:

- **12-chapter deep tutorial** (~1000+ lines, Persian, with code in every chapter)
- **~20 runnable example files** (`g++ -Wall -Wextra -std=c++20`)
- **3 full projects** with Persian READMEs and Makefiles:
  1. `bankpp` — CLI bank system (inheritance, STL, RAII)
  2. `jsonlite` — complete JSON library (recursive-descent parser, `std::variant`)
  3. `toycc` — compiler + stack VM for a Toy language (~1000+ LOC, closures, classes, GC)
