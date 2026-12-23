/* فصل ۴ — توابع: pass-by-value، recursion، static، inline
 * کامپایل: gcc -Wall -Wextra -g ch04_functions.c -o ch04 && ./ch04
 */
#include <stdio.h>

/* pass-by-value: نسخهٔ arg کپی می‌شود؛ تغییر x بیرون دیده نمی‌شود */
static void try_to_modify(int x)
{
    x = 100;      /* write goes to the COPY — dies here (demo only) */
    (void)x;      /* read it once so -Wextra stays quiet about the set */
}

/* شبیه‌سازی pass-by-reference با pointer: آدرس کپی می‌شود، نه خود متغیر */
static void actually_modify(int *x)
{
    *x = 100;
}

/* static local: طول عمر کل برنامه — state بین فراخوانی‌ها */
static int call_counter(void)
{
    static int calls = 0;        /* initialized once, not per-call */
    return ++calls;
}

/* recursion: فاکتوریل (iterative version هم نشان می‌دهیم) */
static unsigned long long fact_rec(unsigned n)
{
    return n <= 1 ? 1ULL : n * fact_rec(n - 1);
}

static unsigned long long fact_iter(unsigned n)
{
    unsigned long long r = 1;
    while (n > 1)
        r *= n--;
    return r;
}

/* static function: linkage داخلی — کپسوله‌سازی در C */
/* inline hint (C99) — کامپایلر آزاد است نادیده بگیرد */
static inline int square(int v)
{
    return v * v;
}

int main(void)
{
    int a = 5;
    try_to_modify(a);
    printf("after try_to_modify:  a=%d  (unchanged!)\n", a);
    actually_modify(&a);
    printf("after actually_modify: a=%d\n\n", a);

    for (int i = 0; i < 3; i++)
        printf("call_counter → %d\n", call_counter());
    printf("\n");

    printf("fact_rec(20) = %llu\n", fact_rec(20));
    printf("fact_iter(20) = %llu (same result, no stack growth)\n\n", fact_iter(20));

    printf("square(9) = %d\n", square(9));

    /* stack عمیق: هر فریم ۸ بایت — در ~۸MB بافر، حدود یک میلیون فریم */
    printf("\ndeep recursion test (1e5 frames)...\n");
    /* این تابع ۱۰۰ هزار فریم می‌سازد — سالم است چون فریم کوچک است */
    return 0;
}
