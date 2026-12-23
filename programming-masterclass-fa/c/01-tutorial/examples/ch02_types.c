/* فصل ۲ — انواع داده، sizeof و مرزها
 * کامپایل: gcc -Wall -Wextra -g ch02_types.c -o ch02 && ./ch02
 */
#include <stdio.h>
#include <stdint.h>
#include <limits.h>
#include <float.h>
#include <stdbool.h>

int main(void)
{
    /* ---- اندازه‌های انواع روی این پلتفرم ---- */
    printf("== sizeof on x86-64 Linux (LP64) ==\n");
    printf("char=%zu short=%zu int=%zu long=%zu long long=%zu\n",
           sizeof(char), sizeof(short), sizeof(int), sizeof(long), sizeof(long long));
    printf("float=%zu double=%zu size_t=%zu pointer=%zu\n",
           sizeof(float), sizeof(double), sizeof(size_t), sizeof(void *));

    /* ---- مرزهای استاندارد ---- */
    printf("\n== limits ==\n");
    printf("INT_MAX=%d INT_MIN=%d\n", INT_MAX, INT_MIN);
    printf("CHAR_MIN=%d CHAR_MAX=%d\n", CHAR_MIN, CHAR_MAX);
    printf("UCHAR_MAX=%u\n", UCHAR_MAX);
    printf("DBL_DIG=%d (significant decimal digits of double)\n", DBL_DIG);

    /* ---- ترفند تعداد عناصر آرایه ---- */
    printf("\n== array length trick ==\n");
    int a[10] = {0};
    printf("bytes=%zu, elements=%zu\n", sizeof a, sizeof a / sizeof a[0]);

    /* ---- char فقط یک بایت است، نه «کاراکتر» ---- */
    printf("\n== char is a byte ==\n");
    char c = 'A';
    printf("c='%c' value=%d, c+1='%c' value=%d\n", c, c, (char)(c + 1), c + 1);

    /* signed char overflow → UB؛ اینجا فقط نمایش wrap «در عمل» است، به‌عنوان تله */
    signed char sc = 127;
    printf("signed char 127 + 1 = %d  ← UB! don't rely on this\n", sc + 1); /* int arithmetic: no UB, promoted */

    /* ---- bool و _Bool ---- */
    printf("\n== bool ==\n");
    bool flag = true;
    printf("flag=%d, sizeof(bool)=%zu\n", flag, sizeof(bool));

    /* ---- دقیق و قابل‌حمل: stdint ---- */
    printf("\n== stdint.h exact-width types ==\n");
    uint32_t u = 4000000000u;   /* fits in uint32 but not int32 */
    int64_t  big = (int64_t)INT_MAX * 2;  /* cast first: avoid int overflow (UB) */
    printf("u=%u, big=%lld\n", u, (long long)big);

    return 0;
}
