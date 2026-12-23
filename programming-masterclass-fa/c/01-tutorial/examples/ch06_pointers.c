/* فصل ۶ — pointer ها: & * NULL، pointer به pointer، duality، void*
 * کامپایل: gcc -Wall -Wextra -g ch06_pointers.c -o ch06 && ./ch06
 */
#include <stdio.h>
#include <stdlib.h>

/* خروجی با pointer: تابع «مقدار» را از طریق آدرس می‌نویسد */
static void minmax(const int *a, size_t n, int *out_min, int *out_max)
{
    *out_min = *out_max = a[0];
    for (size_t i = 1; i < n; i++) {
        if (a[i] < *out_min) *out_min = a[i];
        if (a[i] > *out_max) *out_max = a[i];
    }
}

/* pointer-to-pointer: خودِ pointer را عوض می‌کنیم (خروجیِ allocating) */
static int make_copy(const int *src, size_t n, int **dst)
{
    *dst = malloc(n * sizeof **dst);     /* note: sizeof **dst = sizeof(int) */
    if (!*dst)
        return -1;
    for (size_t i = 0; i < n; i++)
        (*dst)[i] = src[i];
    return 0;
}

/* void*: پارامتر ژنریک — مثل callback های qsort */
static void print_any(const void *p, char kind)
{
    switch (kind) {
    case 'i': printf("int:    %d\n", *(const int *)p);  break;
    case 'd': printf("double: %.2f\n", *(const double *)p); break;
    case 's': printf("string: %s\n", (const char *)p);  break;
    default:  printf("unknown kind\n");
    }
}

int main(void)
{
    printf("== & و * ==\n");
    int x = 42;
    int *p = &x;
    printf("x=%d, *p=%d, address=%p\n", x, *p, (void *)p);
    *p = 99;
    printf("after *p=99: x=%d\n\n", x);

    printf("== NULL: pointer بدون مقصد ==\n");
    int *np = NULL;
    printf("np==NULL? %s  (free(NULL) is safe & allowed)\n",
           np == NULL ? "yes" : "no");
    if (np)
        *np = 1;                          /* never reached — the check matters */
    printf("\n");

    printf("== array-pointer duality ==\n");
    int a[5] = {10, 20, 30, 40, 50};
    int *q = a;                            /* == &a[0] — implicit decay */
    printf("a=%p, &a[0]=%p (same)\n", (void *)a, (void *)&a[0]);
    printf("a[2]=%d, *(a+2)=%d, 2[a]=%d (all identical!)\n\n", a[2], *(a + 2), 2[a]);
    printf("sizeof(a)=%zu (array) but sizeof(q)=%zu (pointer)\n\n",
           sizeof a, sizeof q);

    printf("== out-params via pointers ==\n");
    int mn, mx;
    minmax(a, 5, &mn, &mx);
    printf("min=%d max=%d\n\n", mn, mx);

    printf("== pointer to pointer: allocating output ==\n");
    int *copy = NULL;
    if (make_copy(a, 5, &copy) == 0) {
        printf("copy[3]=%d\n", copy[3]);
        free(copy);
        copy = NULL;
    }
    printf("\n");

    printf("== void*: generic pointer ==\n");
    int    iv = 7;
    double dv = 3.14;
    print_any(&iv, 'i');
    print_any(&dv, 'd');
    print_any("hello", 's');

    printf("\n== جدول pointer های دشمن ==\n");
    printf("uninit  → wild pointer  (garbage address)\n");
    printf("NULL    → deref = segfault (the *polite* failure)\n");
    printf("freed   → dangling (UB, silent corruption)\n");
    printf("local var returned → stack frame is gone\n");
    return 0;
}
