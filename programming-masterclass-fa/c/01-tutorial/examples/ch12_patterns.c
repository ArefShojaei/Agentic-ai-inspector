/* فصل ۱۲ — الگوها: ownership، xmalloc، cleanup ساخت‌یافته، assert
 * کامپایل: gcc -Wall -Wextra -g ch12_patterns.c -o ch12 && ./ch12
 * نسخهٔ release: gcc -Wall -Wextra -DNDEBUG -O2 ch12_patterns.c -o ch12r
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <errno.h>
#include <assert.h>

/* ---- helper: die + xmalloc — ابزارهای هر پروژهٔ C جدی ---- */
static void die(const char *msg)
{
    fprintf(stderr, "fatal: %s (%s)\n", msg, strerror(errno));
    exit(1);
}

static void *xmalloc(size_t n)
{
    void *p = malloc(n);
    if (!p)
        die("xmalloc");
    return p;
}

/* ---- ownership: سازنده برمی‌گرداند، مصرف‌کننده آزاد می‌کند ---- */
/* Returns newly allocated string — CALLER OWNS it and must free(). */
static char *dup_upper(const char *s)
{
    size_t n = strlen(s);
    char *out = xmalloc(n + 1);
    for (size_t i = 0; i < n; i++)
        out[i] = (char)((s[i] >= 'a' && s[i] <= 'z') ? s[i] - 32 : s[i]);
    out[n] = '\0';
    return out;
}

/* ---- container ownership: ساختار صاحب داده‌هاست و همه را آزاد می‌کند ---- */
typedef struct bag {
    char **items;
    size_t  n, cap;
} bag_t;

static void bag_add(bag_t *b, const char *s)
{
    if (b->n == b->cap) {                  /* grow geometrically — not +1 */
        b->cap = b->cap ? b->cap * 2 : 4;
        char **tmp = realloc(b->items, b->cap * sizeof *tmp);
        if (!tmp) die("realloc");
        b->items = tmp;                    /* commit on success only */
    }
    b->items[b->n++] = dup_upper(s);       /* bag owns the copies */
}

static void bag_destroy(bag_t *b)          /* single cleanup path for the whole tree */
{
    for (size_t i = 0; i < b->n; i++)
        free(b->items[i]);
    free(b->items);
    b->items = NULL;
    b->n = b->cap = 0;
}

int main(void)
{
    printf("== assert: فقط باگ برنامه‌نویس را می‌گیرد (با -DNDEBUG حذف می‌شود) ==\n");
    int positive = 5;
    assert(positive > 0);                  /* contract: never negative here */
    printf("assert passed\n\n");

    printf("== xmalloc/die: خطا در نقطهٔ تخصیص گزارش می‌شود ==\n");
    void *scratch = xmalloc(1000);
    printf("xmalloc(1000) = %p\n", scratch);
    free(scratch);                         /* one alloc, one free */
    printf("\n");

    printf("== caller-owns pattern ==\n");
    char *u = dup_upper("hello ownership");
    printf("dup_upper → \"%s\"\n", u);
    free(u);                               /* exactly one free — the owner's job */
    printf("\n");

    printf("== container-owns pattern (RAII-like) ==\n");
    bag_t bag = {0};
    bag_add(&bag, "alpha");
    bag_add(&bag, "beta");
    bag_add(&bag, "gamma");
    for (size_t i = 0; i < bag.n; i++)
        printf("bag[%zu]=%s\n", i, bag.items[i]);
    bag_destroy(&bag);                     /* one call frees everything */
    printf("bag destroyed — no leaks (check with valgrind)\n");
    return 0;
}
