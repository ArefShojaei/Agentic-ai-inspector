/* فصل ۵ — آرایه‌ها: 1D/2D، layout حافظه، decay
 * کامپایل: gcc -Wall -Wextra -g ch05_arrays.c -o ch05 && ./ch05
 */
#include <stdio.h>

/* آرایه در signature به pointer تبدیل می‌شود — اندازه را جدا بدهید */
static long sum_1d(const int *a, size_t n)
{
    long s = 0;
    for (size_t i = 0; i < n; i++)
        s += a[i];
    return s;
}

/* آرایهٔ ۲بعدی: عرض باید در نوع باشد */
static void print_2d(const int m[][3], size_t rows)
{
    for (size_t i = 0; i < rows; i++) {
        for (size_t j = 0; j < 3; j++)
            printf("%3d ", m[i][j]);
        printf("\n");
    }
}

int main(void)
{
    printf("== 1D array ==\n");
    int a[6] = {10, 20, 30};              /* 0-init بقیه */
    for (size_t i = 0; i < 6; i++)
        printf("a[%zu]=%d ", i, a[i]);
    printf("\nsum=%ld, len=%zu\n\n", sum_1d(a, 6), sizeof a / sizeof a[0]);

    printf("== 2D array: row-major, contiguous ==\n");
    int m[2][3] = {{1, 2, 3}, {4, 5, 6}};
    print_2d(m, 2);

    /* نمایش خطی بودن حافظه: cast به pointer تخت */
    const int *flat = &m[0][0];
    printf("linear view: ");
    for (size_t i = 0; i < 6; i++)
        printf("%d ", flat[i]);
    printf("\nm[1][2] == flat[1*3+2] == %d\n\n", flat[1 * 3 + 2]);

    printf("== sizeof vs decay ==\n");
    printf("sizeof(m)      = %zu (whole 2D array)\n", sizeof m);
    printf("sizeof(m[0])   = %zu (one row)\n", sizeof m[0]);
    printf("sizeof(m[0][0])= %zu (one int)\n\n", sizeof m[0][0]);

    printf("== VLA (C99): runtime-sized, با احتیاط ==\n");
    size_t n = 4;
    int vla[n];                           /* size known at runtime only */
    for (size_t i = 0; i < n; i++)
        vla[i] = (int)(i * i);
    printf("vla[3]=%d, sizeof(vla)=%zu (runtime sizeof!)\n", vla[3], sizeof vla);

    printf("\n== classic bug: writing out of bounds ==\n");
    printf("a[100] on a 6-element array compiles fine — and is UB.\n");
    printf("the length is YOUR job in C; the array will not remember it.\n");
    return 0;
}
