// درس ۱۸: تعداد آرگومان متغیر — stdarg.h و va_list
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_18 examples/18_varargs.c && /tmp/ex_18
//
// تابعی مثل printf تعداد آرگومان‌هایش متغیر است. با stdarg می‌توانیم خودمان
// چنین تابعی بنویسیم: va_list + va_start + va_arg + va_end.
// برای دانستن تعداد، دو راه رایج هست: شمارنده یا مقدار sentinel (مثل NULL).

#include <stdio.h>
#include <stdarg.h>
#include <string.h>

// ۱) تعداد را خودتان می‌دهید:
int sum(int count, ...) {
    va_list args;              // لیست آرگومان‌ها
    va_start(args, count);     // از کجا شروع کنیم (آخرین پارامتر نام‌دار)
    int total = 0;
    for (int i = 0; i < count; i++)
        total += va_arg(args, int);     // خواندن آرگومان بعدی از نوع int
    va_end(args);              // پاک‌سازی — همیشه!
    return total;
}

// ۲) خواندن تا NULL (sentinel):
int count_names(const char *first, ...) {
    va_list args;
    va_start(args, first);
    int n = 1;
    const char *name = first;
    while (name != NULL) {
        printf("  نام %d: %s\n", n, name);
        name = va_arg(args, const char *);   // نوع = اشاره‌گر به char
        n++;
    }
    va_end(args);
    return n - 1;
}

// ۳) mini-printf خودمان: فرمت %d و %s را پشتیبانی می‌کند:
void log_line(const char *fmt, ...) {
    va_list args;
    va_start(args, fmt);
    fputs("[LOG] ", stdout);
    for (const char *p = fmt; *p != '\0'; p++) {
        if (*p == '%') {
            p++;
            if      (*p == 'd') printf("%d", va_arg(args, int));
            else if (*p == 's') fputs(va_arg(args, const char *), stdout);
            else if (*p == '%') putchar('%');
            else putchar(*p);
        } else {
            putchar(*p);
        }
    }
    va_end(args);
}

// ۴) بیشینه‌ی تعداد نامشخص از doubleها:
double max_of(int count, ...) {
    va_list args;
    va_start(args, count);
    double best = -1e18;
    for (int i = 0; i < count; i++) {
        double v = va_arg(args, double);   // double نه float! (float به double promote می‌شود)
        if (v > best) best = v;
    }
    va_end(args);
    return best;
}

int main(void) {
    printf("sum(3, 10, 20, 30) = %d\n", sum(3, 10, 20, 30));
    printf("sum(5, 1, 2, 3, 4, 5) = %d\n", sum(5, 1, 2, 3, 4, 5));

    printf("لیست نام‌ها:\n");
    int cnt = count_names("سارا", "امین", "مینا", NULL);
    printf("تعداد: %d\n", cnt);

    log_line("کاربر %s با نقش %s وارد شد\n", "sara", "author");
    log_line("خطای %d در ماژول %s\n", 404, "routing");

    printf("max_of(4, 1.5, 9.9, 3.1, 7.7) = %.1f\n", max_of(4, 1.5, 9.9, 3.1, 7.7));
    (void)strlen;
    return 0;
}
