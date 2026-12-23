/* فصل ۱۰ — پیش‌پردازنده: #define، conditional، macro های کاربردی
 * کامپایل عادی:  gcc -Wall -Wextra -g ch10_preprocessor.c -o ch10 && ./ch10
 * کامپایل debug: gcc -Wall -Wextra -DDEBUG=1 -g ch10_preprocessor.c -o ch10d && ./ch10d
 * خروجی -E را ببینید:  gcc -E ch10_preprocessor.c | tail -30
 */
#include <stdio.h>

#define MAX_LEN 64
#define STR(x)    #x                 /* stringify */
#define XSTR(x)   STR(x)             /* expand-then-stringify (the 2-level trick) */
#define CAT(a, b) a##b               /* token pasting */

/* پرانتز‌گذاری: قانون بقا در macro پارامتردار */
#define BAD_SQUARE(x)  x * x         /* باگ: BAD_SQUARE(1+2) == 5 */
#define GOOD_SQUARE(x) ((x) * (x))   /* درست */

/* macro های «همیشه مفید» */
#define ARRAY_LEN(a)   (sizeof(a) / sizeof((a)[0]))
#define BIT(n)         (1u << (n))

/* LOG واریادیک — فقط در build دیباگ فعال است */
#ifdef DEBUG
#define LOG(fmt, ...) \
    fprintf(stderr, "[debug %s:%d] " fmt "\n", __FILE__, __LINE__, __VA_ARGS__)
#else
#define LOG(fmt, ...) ((void)0)      /* compiles away in release builds */
#endif

/* do-while(0): macro چندخطی مثل یک statement رفتار می‌کند */
#define REPEAT_3(body)                       \
    do {                                     \
        for (int _i = 0; _i < 3; _i++)       \
            { body; }                        \
    } while (0)

int main(void)
{
    printf("== constants and operators ==\n");
    printf("MAX_LEN=%d, as string: \"%s\"\n", MAX_LEN, XSTR(MAX_LEN));
    printf("BIT(3) = %u, BIT(5) = %u\n\n", BIT(3), BIT(5));

    /* token pasting: CAT(max,0) در زمان پیش‌پردازش به یک identifier واحد تبدیل می‌شود */
    int CAT(max, 0) = 77;                /* ← همان int max0 = 77; */
    printf("CAT(max,0) variable = %d\n", max0);

    printf("== macro pitfalls ==\n");
    printf("BAD_SQUARE(1+2)  = %d   ← broken!\n", BAD_SQUARE(1 + 2));
    printf("GOOD_SQUARE(1+2) = %d   ← correct\n\n", GOOD_SQUARE(1 + 2));

    printf("== ARRAY_LEN ==\n");
    int a[] = {5, 6, 7, 8};
    printf("len=%zu (compile-time, works on real arrays only)\n\n",
           ARRAY_LEN(a));

    printf("== LOG: build-dependent ==\n");
    LOG("value of max0 is %d", max0);
    printf("(این خط فقط با -DDEBUG=1 چاپ می‌شود)\n\n");

    printf("== REPEAT_3 ==\n");
    REPEAT_3(printf("tick %d ", _i));
    printf("\n\n");

    printf("== built-in macros ==\n");
    printf("compiled %s at %s, __STDC_VERSION__=%ld (C11=201112)\n",
           __DATE__, __TIME__, __STDC_VERSION__);
    return 0;
}
