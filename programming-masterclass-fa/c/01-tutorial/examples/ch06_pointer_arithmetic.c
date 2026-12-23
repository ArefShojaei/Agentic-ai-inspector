/* فصل ۶ — pointer arithmetic: چگونه فکر کردن به‌صورت «عنصر» نه «بایت»
 * کامپایل: gcc -Wall -Wextra -g ch06_pointer_arithmetic.c -o ch06b && ./ch06b
 */
#include <stdio.h>

int main(void)
{
    printf("== اندازهٔ گام pointer بستگی به نوع دارد ==\n");
    int    ia[4] = {1000, 2000, 3000, 4000};
    double da[4] = {1.5, 2.5, 3.5, 4.5};
    printf("int step:    %p → %p  (+%zu bytes)\n",
           (void *)ia, (void *)(ia + 1), sizeof(int));
    printf("double step: %p → %p  (+%zu bytes)\n\n",
           (void *)da, (void *)(da + 1), sizeof(double));

    printf("== پیمایش با pointer به‌جای ایندکس ==\n");
    for (int *p = ia; p < ia + 4; p++)    /* classic C idiom */
        printf("%d ", *p);
    printf("\n\n");

    printf("== تفریق دو pointer: فاصلهٔ «عنصری» ==\n");
    int *first = ia, *last = ia + 3;
    printf("last - first = %td elements (ptrdiff_t)\n", last - first);
    printf("byte diff    = %td\n\n", (char *)last - (char *)first);

    printf("== one-past-the-end: مجاز برای مقایسه، ممنوع برای deref ==\n");
    int *end = ia + 4;                    /* legal: points one past the last */
    printf("end-ia = %td elements; *end would be UB!\n\n", end - ia);

    printf("== pointer به آرایهٔ کامل (نه اولین عنصر) ==\n");
    int (*row)[4] = &ia;                  /* type: pointer-to-array-of-4-int */
    printf("(*row)[2] = %d\n", (*row)[2]);
    printf("&ia vs ia: same value, different types (int(*)[4] vs int*)\n\n");

    printf("== جدول آرایه pointer ها: argv-like ==\n");
    const char *names[] = {"Ali", "Sara", "Omid"};
    const char **it = names;
    for (size_t i = 0; i < sizeof names / sizeof names[0]; i++)
        printf("names[%zu]=%s ", i, it[i]);
    printf("\n(* (names+1)) is '%s' — a pointer to a pointer to char\n\n", *(names + 1));

    printf("== تله: عملیات نامعتبر ==\n");
    printf("void* arithmetic is a GCC extension, NOT standard C\n");
    printf("comparing unrelated pointers, or *(ia-1), is UB\n");
    printf("always keep the array + its length together — C trusts you\n");
    return 0;
}
