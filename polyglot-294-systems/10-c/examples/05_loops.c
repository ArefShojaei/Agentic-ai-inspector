// درس ۵: حلقه‌ها — for / while / do-while / break / continue
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_05 examples/05_loops.c && /tmp/ex_05

#include <stdio.h>

int main(void) {
    // ۱) for کلاسیک: مقدار اولیه؛ شرط ادامه؛ گام
    int sum = 0;
    for (int i = 1; i <= 10; i++) sum += i;
    printf("مجموع ۱ تا ۱۰ = %d\n", sum);

    // ۲) حلقه با گام دلخواه:
    for (int i = 10; i >= 0; i -= 5) printf("i=%d ", i);
    printf("← شمارش معکوس\n");

    // ۳) while: تا وقتی شرط درست است
    int n = 1;
    while (n < 100) n *= 2;
    printf("اولین توان ۲ بعد از ۱۰۰: %d\n", n);

    // ۴) do-while: حداقل یک بار اجرا می‌شود (شرط در انتهاست)
    int choice = 9;
    do {
        printf("گزینه %d پردازش شد\n", choice);
        choice -= 4;
    } while (choice > 0);

    // ۵) continue: رد شدن از این دور
    printf("عددهای فرد ۱..۱۰: ");
    for (int i = 1; i <= 10; i++) {
        if (i % 2 == 0) continue;
        printf("%d ", i);
    }
    printf("\n");

    // ۶) break: خروج از حلقه
    int data[8] = {4, 7, 9, 0, 3, 8, 1, 5};
    printf("مقدار ۰ در اندیس: ");
    for (int i = 0; i < 8; i++) {
        if (data[i] == 0) { printf("%d\n", i); break; }
    }

    // ۷) جدول ضرب با دو حلقه‌ی تو در تو:
    printf("   |  3  5  7\n---+---------\n");
    for (int r = 1; r <= 3; r++) {
        printf(" %d |", r);
        for (int col = 3; col <= 7; col += 2) printf(" %2d ", r * col);
        printf("\n");
    }

    // ۸) حلقه‌ی بی‌نهایتِ کنترل‌شده با break — الگوی رایج «منوی برنامه»:
    int menu = 3;
    for (;;) {                      // for بدون شرط = تا ابد
        if (menu == 0) { printf("خروج از منو\n"); break; }
        printf("اجرای آیتم منو %d\n", menu);
        menu--;
    }

    return 0;
}
