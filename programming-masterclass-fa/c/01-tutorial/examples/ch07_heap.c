/* فصل ۷ — stack vs heap: malloc/calloc/realloc/free و باگ‌های کلاسیک
 * کامپایل: gcc -Wall -Wextra -g ch07_heap.c -o ch07 && ./ch07
 * تست حافظه (توصیه‌شده):
 *   valgrind --leak-check=full ./ch07
 *   gcc -fsanitize=address -g ch07_heap.c -o ch07_asan && ./ch07_asan
 */
#include <stdio.h>
#include <stdlib.h>

int main(void)
{
    printf("== stack: خودکار، سریع، محدود ==\n");
    int on_stack = 10;                    /* dies when main returns */
    printf("on_stack=%d, address=%p (high in memory)\n\n",
           on_stack, (void *)&on_stack);

    printf("== heap: دستی، بزرگ، مسئولیت شما ==\n");
    int *v = malloc(5 * sizeof *v);       /* uninitialized bytes */
    if (!v) {
        perror("malloc");
        return 1;
    }
    printf("v=%p (low in memory, near the heap break)\n\n", (void *)v);

    for (int i = 0; i < 5; i++)
        v[i] = i * i;
    printf("v = %d %d %d %d %d\n\n", v[0], v[1], v[2], v[3], v[4]);

    printf("== calloc: صفر + چک overflow ==\n");
    int *z = calloc(5, sizeof *z);
    if (!z) { perror("calloc"); free(v); return 1; }
    printf("z = %d %d %d %d %d (zeroed)\n\n", z[0], z[1], z[2], z[3], z[4]);

    printf("== realloc: ممکن است بلوک را جابه‌جا کند! ==\n");
    printf("old v=%p\n", (void *)v);
    int *tmp = realloc(v, 100 * sizeof *v);   /* temp first — the safe idiom */
    if (!tmp) {
        perror("realloc");
        free(v);                          /* v is still valid if realloc failed */
        free(z);
        return 1;
    }
    v = tmp;                              /* commit only on success */
    printf("new v=%p (moved? %s), v[99]=%d (old contents preserved)\n\n",
           (void *)v, (void *)v != (void *)tmp ? "?" : "?", v[4]);

    printf("== dangling pointer: free و بعد از NULL ==\n");
    free(v);  v = NULL;                   /* defensive: avoid use-after-free */
    free(z);  z = NULL;
    free(v);                             /* free(NULL) — legal no-op */
    printf("double-free avoided via NULL assignment\n\n");

    printf("== آشنایی با تله‌ها ==\n");
    printf("leak    : malloc بدون free → برای سرویس بلندمدت مرگ خاموش\n");
    printf("dangling: استفاده بعد از free → UB (ASan می‌گیرد)\n");
    printf("overflow: نوشتن بیرون بلوک → خرابی heap metadata\n");
    printf("\nاین برنامه هیچ leak ندارد — با valgrind/ASan خودتان تستش کنید.\n");
    return 0;
}
