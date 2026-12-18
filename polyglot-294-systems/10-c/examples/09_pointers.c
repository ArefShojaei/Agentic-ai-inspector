// درس ۹: اشاره‌گرها (Pointers) — قلب زبان C (درس مفصل)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_09 examples/09_pointers.c && /tmp/ex_09
//
// اشاره‌گر = متغیری که «آدرس حافظه» را نگه می‌دارد.
// چرا مهم است؟ چون در C همه‌ی این کارها فقط با اشاره‌گر ممکن است:
//   ۱) تغییر متغیر تابع دیگر (pass-by-reference دستی)
//   ۲) ساخت داده‌های داینامیک (malloc) و ساختارهای پیوندی (لیست، درخت...)
//   ۳) عبور آرایه/رشته بدون کپی
//   ۴) function pointer (درس ۱۵) → callback و «شی‌گرایی دستی»

#include <stdio.h>

int main(void) {
    // --- پایه: & (آدرس) و * (محتوا) ---
    int age = 25;
    int *p = &age;          // p آدرس age را نگه می‌دارد (int* یعنی «اشاره‌گر به int»)
    printf("مقدار age: %d\n", age);
    printf("آدرس age (&age): %p\n", (void *)&age);
    printf("p برابر است با: %p\n", (void *)p);
    printf("محتوای آدرس (*p): %d\n", *p);   // dereference: خواندن از روی آدرس

    // تغییر از راه اشاره‌گر — متغیر اصلی عوض می‌شود:
    *p = 30;
    printf("بعد از *p=30 → age=%d\n", age);

    // --- اشاره‌گر به اشاره‌گر ---
    int **pp = &p;
    printf("از pp: %d\n", **pp);   // دو بار dereference
    **pp = 50;
    printf("بعد از **pp=50 → age=%d\n", age);

    // --- NULL: اشاره‌گر «تهی» — قبل از مقداردهی همیشه NULL بگذارید ---
    int *q = NULL;
    if (q == NULL) printf("q هنوز به جایی اشاره نمی‌کند — چک کردن NULL خوب است\n");
    // *q را نباید صدا بزنید! (crash) — این را می‌نویسیم اما کامپایل نمی‌کنیم.

    // --- اشاره‌گر به double و char ---
    double price = 9.5;
    double *dp = &price;
    *dp += 0.5;
    printf("price از راه dp: %.2f\n", price);

    char letter = 'C';
    char *cp = &letter;
    printf("حرف: %c\n", *cp);

    // --- اشاره‌گر به‌عنوان پارامتر: جابجایی دو متغیر ---
    int a = 1, b = 2;
    {
        int *pa = &a, *pb = &b;
        int tmp = *pa; *pa = *pb; *pb = tmp;
    }
    printf("a=%d b=%d (جابجا شدند)\n", a, b);

    // --- رشته‌ی literal: اشاره‌گر به کاراکترهای فقط‌خواندنی ---
    const char *msg = "hello";     // حافظه‌ی فقط‌خواندنی؛ *msg = 'x' خطا/crash است
    printf("msg=\"%s\" , حرف اول: %c\n", msg, msg[0]);

    // --- تابع کمکی: شمارش با اشاره‌گر (همان strlen دستی) ---
    const char *s = "minifw";
    int len = 0;
    while (s[len] != '\0') len++;   // آرایه و اشاره‌گر اینجا یکی هستند (درس ۱۰)
    printf("طول \"%s\" = %d\n", s, len);

    // --- خطای رایج: اشاره‌گر محلی تابع را return نکنید! ---
    // int *bad(void){ int x=5; return &x; }  ← x با پایان تابع می‌میرد (dangling pointer)

    return 0;
}
