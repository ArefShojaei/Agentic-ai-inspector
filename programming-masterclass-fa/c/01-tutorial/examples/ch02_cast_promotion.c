/* فصل ۲ — تله‌های تبدیل نوع: implicit conversion و integer promotion
 * کامپایل: gcc -Wall -Wextra -g ch02_cast_promotion.c -o ch02b && ./ch02b
 * قبل از اجرا حدس خروجی را بنویسید!
 */
#include <stdio.h>

int main(void)
{
    /* ---- ۱: تقسیم صحیح → truncate ---- */
    printf("7 / 2        = %d\n", 7 / 2);            /* 3  نه 3.5 */
    printf("7.0 / 2      = %f\n", 7.0 / 2);          /* double: 3.5 */
    printf("7 %% 2        = %d\n\n", 7 % 2);         /* 1 — باقی‌مانده فقط برای اعداد صحیح */

    /* ---- ۲: integer promotion — char ها قبل از حساب int می‌شوند ---- */
    char a = 100, b = 100;
    int sum = a + b;               /* both promoted to int: 200 — no char overflow! */
    char c = (char)(a + b);        /* ولی ذخیره در char دوباره truncate می‌کند */
    printf("a+b (int)=%d, back in char=%d\n\n", sum, c);

    /* ---- ۳: signed vs unsigned — منبع خاموش‌ترین باگ‌های C ---- */
    /* cast صریح تا -Wextra ساکت بماند؛ بدون cast همین خط warning می‌گرفت
       (comparison of different signedness) — خودِ warning هم بخشی از درس است */
    int n = -1;
    unsigned int un = 1;
    if ((unsigned int)n < un)        /* n converts to unsigned: 4294967295 < 1 → false! */
        printf("n < un : true\n");
    else
        printf("n < un : FALSE  ← -1 became %u !\n", (unsigned int)n);

    /* ---- ۴: تلهٔ معروف sizeof در مقایسه ---- */
    unsigned char buf[16] = {0};
    int idx = -1;
    if (idx < (int)(sizeof buf / sizeof buf[0]))   /* بدون cast همیشه false بود */
        printf("idx check with cast: true (ok)\n");
    if ((size_t)idx < sizeof buf / sizeof buf[0])  /* این نسخه باگ دارد و false می‌شود */
        printf("unreachable\n");
    else
        printf("unsigned compare: -1 became SIZE_MAX → false\n\n");

    /* ---- ۵: تبدیل صریح (cast) — کاربردهای مشروع ---- */
    double d = 3.99;
    int truncated = (int)d;                    /* عمدی: فقط بخش صحیح */
    printf("d=%f truncated=%d\n", d, truncated);

    int bytes = 7;
    double exact = bytes / 2;                  /* باگ: 3.0 */
    double fixed = bytes / 2.0;                /* درست: 3.5 */
    printf("bytes/2 as double: %f (int division first!), fixed: %f\n", exact, fixed);

    /* ---- ۶: bit-shift روی unsigned — mask گذاری درست ---- */
    unsigned int mask = 1u << 31;              /* 1u: بدون آن (1<<31) روی int → UB */
    printf("1u<<31 = %u (0x%08X)\n", mask, mask);

    return 0;
}
