// درس ۲: متغیرها و انواع داده + sizeof
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_02 examples/02_variables.c && /tmp/ex_02

#include <stdio.h>
#include <stdbool.h>   // bool در C99 به بعد با این هدر

int main(void) {
    int    age    = 25;          // عدد صحیح (معمولاً ۴ بایت)
    float  price  = 19.99f;      // اعشار تک‌دقت (f یعنی literal از نوع float)
    double pi     = 3.14159265358979;  // اعشار دو‌دقت — برای محاسبات دقیق
    char   grade  = 'A';         // یک کاراکتر — در واقع یک عدد کوچک (کد ASCII)
    bool   active = true;        // true/false فقط با stdbool.h

    // sizeof اندازه‌ی نوع را «به بایت» می‌دهد — روی هر پلتفرمی می‌توانید بررسی کنید:
    printf("sizeof(int)=%zu  sizeof(char)=%zu  sizeof(float)=%zu  sizeof(double)=%zu  sizeof(bool)=%zu\n",
           sizeof(int), sizeof(char), sizeof(float), sizeof(double), sizeof(bool));

    printf("سن: %d | قیمت: %.2f | پی: %.10f | نمره: %c | فعال: %d\n",
           age, price, pi, grade, active);   // bool با %d چاپ می‌شود (۰ یا ۱)

    // کاراکتر در واقع عدد است — این یکی از نکات کلیدی C است:
    printf("کد ASCII حرف %c برابر %d است\n", grade, grade);
    char next = grade + 1;      // محاسبات روی کاراکترها
    printf("حرف بعدی: %c\n", next);

    // محدوده‌ی انواع: signed و unsigned
    unsigned char u = 255;       // بدون علامت: 0 تا 255
    signed   char s = -128;     // با علامت: -128 تا 127
    printf("unsigned char max=%u , signed char min=%d\n", u, s);

    // تبدیل نوع (cast): نوع اعشاری را به صحیح «قطع» می‌کند (گرد نمی‌کند!):
    double d = 7.9;
    int truncated = (int)d;              // 7 — اعشار دور ریخته می‌شود
    printf("(int)7.9 = %d\n", truncated);

    // ثابت‌ها: const یعنی «تغییر ناپذیر»
    const double TAX = 0.09;
    printf("مالیات: %.2f%%\n", TAX * 100);

    return 0;
}
