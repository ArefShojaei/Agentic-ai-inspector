# بسته‌ی آموزشی جاوا (Java 21)

این بسته‌ی آموزشی کامل برای یادگیری **جاوای مدرن (Java 21 LTS)** به زبان فارسی طراحی شده است.

## ساختار

```
java/
├── 00-README.md            ← این فایل (نقشه‌ی کلی)
├── 01-tutorial/
│   ├── README.md           ← آموزش جامع ۱۲ فصلی (از JVM تا Virtual Threads)
│   └── examples/           ← ~۲۴ فایل مستقل قابل اجرا: Ch01... Ch12
└── 02-projects/
    ├── project1-basic-budgetcli/      ← مدیریت بودجه‌ی CLI (record + stream + CSV/JSON)
    ├── project2-intermediate-minihttp/← وب‌سرور HTTP/1.1 از صفر با ServerSocket
    └── project3-advanced-parsik/      ← interpreter زبان اسکریپتی «پارسیک»
```

## مخاطب

کسی که برنامه‌نویسی متوسط بلد است (پایتون/C#/جاواسکریپت/…) و می‌خواهد جاوای مدرن را حرفه‌ای یاد بگیرد.

## پیش‌نیاز

- JDK 21 — مثلاً با sdkman: `sdk install java 21-tem` یا `sudo apt install openjdk-21-jdk`
- هیچ وابستگی خارجی لازم نیست؛ همه‌چیز با JDK خالص اجرا می‌شود.

## اجرای سریع

```bash
# مثال‌های آموزشی (هر فایل مستقل است)
cd 01-tutorial/examples
javac Ch01Hello.java && java Ch01Hello

# پروژه‌ی ۱ — بودجه‌بندی CLI
cd ../../02-projects/project1-basic-budgetcli
javac *.java && java BudgetApp

# پروژه‌ی ۲ — وب‌سرور (در ترمینال دیگر: curl http://localhost:8080/)
javac $(find src -name '*.java') && java -cp src com.minihttp.Main

# پروژه‌ی ۳ — interpreter پارسیک
javac *.java && java ParsikMain examples/hello.parsik
```

## مسیر پیشنهادی

1. **فصل ۱–۵**tutorial را بخوانید و مثال‌های `Ch01` تا `Ch05` را اجرا کنید.
2. **پروژه‌ی ۱ (budgetcli)** را بسازید تا OOP و stream ها در عمل ببینید.
3. **فصل ۶–۹** (حافظه، collections، generics، exception) + مثال‌ها.
4. **پروژه‌ی ۲ (minihttp)** — شبکه، concurrency و معماری واقعی.
5. **فصل ۱۰–۱۲** + **پروژه‌ی ۳ (parsik)** — قله‌ی بسته: ساخت یک زبان برنامه‌نویسی!

هر پروژه دارای README فارسی جامع (معرفی، معماری، build/run دقیق، تمرین‌ها) است.
