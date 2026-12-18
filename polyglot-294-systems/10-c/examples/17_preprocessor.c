// درس ۱۷: پیش‌پردازنده — #define / macro / #include / header file (.h و .c جدا)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_17 examples/17_preprocessor.c math17.h && /tmp/ex_17
// (این درس دو فایل دارد: examples/17_preprocessor.c و examples/math17.h)
//
// پیش‌پردازنده قبل از کامپایل اجرا می‌شود و فقط «متن» را جایگزین می‌کند.
// header file (.h) = اعلان‌ها (prototypeها) که فایل‌های دیگر include می‌کنند.
// فایل .c = پیاده‌سازی. جداسازی .h/.c پایه‌ی پروژه‌های چند‌فایلی است.

#include <stdio.h>
#include "math17.h"      // اعلان‌های ما — با " " چون کنار همین فایل است

// ثابت‌ها با #define (بدون ; و بدون =)
#define MAX_USERS  100
#define APP_NAME   "minifw"
#define VERSION    1.0

// macro با پارامتر — حتماً پارامترها و کل عبارت را پرانتز بگذارید!
#define SQUARE(x)        ((x) * (x))
#define MAX2(a, b)       ((a) > (b) ? (a) : (b))
#define SWAP_INT(a, b)   do { int _t = (a); (a) = (b); (b) = _t; } while (0)

// macro روی رشته‌ها — قدرتمند برای پیام‌های یکسان:
#define GREET(who)   printf("سلام %s!\n", who)

// شرط کامپایل (#ifdef): کد فقط در «حالت دیباگ» کامپایل شود
#define DEBUG 1
#define LOGD(...) do { if (DEBUG) { printf("[DEBUG] " __VA_ARGS__); } } while (0)
// __VA_ARGS__ = macro با تعداد آرگومان متغیر (درس ۱۸ varargs را کامل می‌کند)

int main(void) {
    printf("%s نسخه %.1f — ظرفیت کاربر: %d\n", APP_NAME, VERSION, MAX_USERS);

    printf("SQUARE(5) = %d\n", SQUARE(5));
    printf("SQUARE(2+3) = %d  ← بدون پرانتزِ اضافی غلط می‌شد (2*2+3*3=13)!\n", SQUARE(2 + 3));
    printf("MAX2(3, 9) = %d\n", MAX2(3, 9));

    int a = 4, b = 9;
    SWAP_INT(a, b);
    printf("بعد از SWAP: a=%d b=%d\n", a, b);

    GREET("دنیا");
    LOGD("این فقط در حالت DEBUG چاپ می‌شود — n=%d\n", 42);

    // توابع از math17.h (پیاده‌سازی در همین فایل پایین):
    printf("add17(2, 3) = %d\n", add17(2, 3));
    printf("factorial17(5) = %ld\n", factorial17(5));

    // include guard: در .h هست — از تعریف دوباره جلوگیری می‌کند.
    // کد زیر نشان می‌دهد دوبار include کردن math17.h بی‌خطر است:
    // (عملاً در math17.h داخل #ifndef/#endif است)

    return 0;
}

// پیاده‌سازی توابعی که در math17.h اعلان شده‌اند:
int add17(int a, int b) {
    return a + b;
}

long factorial17(int n) {
    if (n <= 1) return 1;
    return n * factorial17(n - 1);
}
