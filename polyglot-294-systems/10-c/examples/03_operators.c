// درس ۳: عملگرها و اولویت (precedence)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_03 examples/03_operators.c && /tmp/ex_03

#include <stdio.h>

int main(void) {
    int a = 10, b = 3;

    // عملگرهای حسابی:
    printf("%d + %d = %d\n", a, b, a + b);
    printf("%d - %d = %d\n", a, b, a - b);
    printf("%d * %d = %d\n", a, b, a * b);
    printf("%d / %d = %d   ← تقسیم صحیح: اعشار حذف می‌شود!\n", a, b, a / b);
    printf("%d %% %d = %d  ← باقیمانده (modulo)\n", a, b, a % b);

    // برای تقسیم اعشاری، یکی از طرفین باید اعشاری باشد:
    printf("تقسیم اعشاری: %.4f\n", (double)a / b);   // cast

    // اولویت عملگرها — پرانتز حرف اول را می‌برد:
    printf("2 + 3 * 4   = %d  (اول ضرب)\n", 2 + 3 * 4);
    printf("(2 + 3) * 4 = %d  (با پرانتز)\n", (2 + 3) * 4);

    // عملگرهای مقایسه‌ای: نتیجه ۰ یا ۱
    printf("(a > b) = %d , (a == b) = %d , (a != b) = %d\n", a > b, a == b, a != b);

    // منطقی: && (و) , || (یا) , ! (نقیض) — با short-circuit:
    int x = 0;
    int r = (x != 0) && (10 / x > 1);   // به‌خاطر short-circuit، تقسیم بر صفر رخ نمی‌دهد
    printf("short-circuit نتیجه: %d (بدون crash)\n", r);

    // عملگرهای ترکیبی و افزایش/کاهش:
    int c = 5;
    c += 3;  printf("c += 3 → %d\n", c);
    c -= 2;  printf("c -= 2 → %d\n", c);
    c *= 4;  printf("c *= 4 → %d\n", c);
    c /= 5;  printf("c /= 5 → %d\n", c);
    c++;
    printf("c++ → بعد از افزایش: %d\n", c);    // postfix: مقدار قبلی برگردانده می‌شد
    printf("++c → %d\n", ++c);           // تفاوت prefix و postfix

    // بیتی (bitwise) — C زبان نزدیک به سخت‌افزار است:
    int m = 0x0F;                      // 00001111
    printf("m & 0x06 = 0x%02X , m | 0x30 = 0x%02X , m ^ 0xFF = 0x%02X\n",
           m & 0x06, m | 0x30, m ^ 0xFF);
    printf("m << 2 = %d , m >> 1 = %d\n", m << 2, m >> 1);   // شیفت بیتی = ضرب/تقسیم بر توان ۲

    // عملگر سه‌تایی (ternary):
    int max = (a > b) ? a : b;
    printf("بزرگ‌تر: %d\n", max);

    return 0;
}
