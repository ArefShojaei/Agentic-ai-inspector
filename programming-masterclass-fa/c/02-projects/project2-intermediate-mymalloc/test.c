/* test.c — تست‌های الگوریتمی برای mymalloc
 * هر تست چاپ می‌کند و در پایان PASS/FAIL می‌دهد؛ خروجی غیرصفر = شکست.
 * کامپایل با Makefile: make && ./test
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>

#include "mymalloc.h"

static int g_failed = 0;

#define CHECK(cond, msg)                                                  \
    do {                                                                  \
        if (cond) { printf("  ok  : %s\n", msg); }                        \
        else      { printf("  FAIL: %s\n", msg); g_failed++; }            \
    } while (0)

/* ---- 1: تخصیص و آزادسازی پایه + شمارنده‌ها ---- */
static void test_basic(void)
{
    printf("[test 1] basic alloc/free + counters\n");
    my_reset();
    size_t before = my_alloc_count();

    void *p = my_malloc(100);
    CHECK(p != NULL, "my_malloc(100) returns non-NULL");
    CHECK(my_alloc_count() == before + 1, "alloc counter incremented");

    my_free(p);
    CHECK(my_alloc_count() == before, "free counter decremented");

    my_free(NULL);                        /* باید no-op باشد */
    CHECK(my_alloc_count() == before, "free(NULL) is a no-op");
}

/* ---- 2: calloc صفر می‌کند + چک overflow ---- */
static void test_calloc(void)
{
    printf("[test 2] calloc zeroing + overflow guard\n");
    my_reset();
    unsigned char *p = my_calloc(64, 1);
    CHECK(p != NULL, "my_calloc(64,1) returns non-NULL");
    int all_zero = 1;
    for (int i = 0; i < 64; i++)
        if (p[i] != 0) { all_zero = 0; break; }
    CHECK(all_zero, "calloc memory is zeroed");
    my_free(p);

    void *bad = my_calloc((size_t)-1, (size_t)-1);   /* SIZE_MAX*SIZE_MAX wraps */
    CHECK(bad == NULL, "calloc detects overflow and returns NULL");
}

/* ---- 3: split — تخصیص کوچک از بلوک بزرگ آزاد ---- */
static void test_split(void)
{
    printf("[test 3] splitting a big block\n");
    my_reset();                          /* heap تمیز ⇒ تست‌ها deterministic */
    char *big = my_malloc(100000);        /* forces a region; splits nothing yet */
    CHECK(big != NULL, "my_malloc(100000) succeeds");

    char *small = my_malloc(100);         /* must split the remainder */
    CHECK(small != NULL, "my_malloc(100) after big succeeds");
    CHECK(my_mmap_calls() == 1, "only ONE region used (split worked, no new mmap)");

    memset(big, 'A', 100000);
    memset(small, 'B', 100);
    CHECK(big[99999] == 'A' && small[99] == 'B', "blocks don't overlap");

    my_free(big);
    my_free(small);
    CHECK(my_alloc_count() == 0, "all freed");
}

/* ---- 4: coalesce — آزادسازی دوتایی باید همسایه‌ها را ادغام کند ---- */
static void test_coalesce(void)
{
    printf("[test 4] coalescing adjacent free blocks\n");
    my_reset();
    char *a = my_malloc(100);
    char *b = my_malloc(100);
    char *c = my_malloc(100);
    CHECK(a && b && c, "three allocations succeed");

    my_free(b);                           /* middle block freed first */
    my_free(a);                           /* a merges with b's free space */
    my_free(c);                           /* c merges with the merged space */
    CHECK(my_mmap_calls() == 1, "one region is still enough");
    CHECK(my_alloc_count() == 0, "counters back to zero");

    /* بعد از ادغام کامل، یک تخصیص بزرگ باید جا شود — بدون region جدید */
    char *d = my_malloc(200000);
    CHECK(d != NULL && my_mmap_calls() == 1,
          "200KB fits after full coalesce (no second region)");
    my_free(d);
}

/* ---- 5: realloc — بزرگ‌نمایی با جابه‌جایی و بدون از دست رفتن داده ---- */
static void test_realloc(void)
{
    printf("[test 5] realloc grow/shrink preserves data\n");
    my_reset();
    char *p = my_malloc(16);
    CHECK(p != NULL, "my_malloc(16)");
    strcpy(p, "0123456789AB");

    p = my_realloc(p, 4096);              /* grow — likely moves or absorbs */
    CHECK(p != NULL, "my_realloc(p, 4096) succeeds");
    CHECK(strcmp(p, "0123456789AB") == 0, "contents preserved after grow");

    p = my_realloc(p, 32);                /* shrink in place */
    CHECK(p != NULL, "my_realloc(p, 32) succeeds");
    CHECK(strncmp(p, "0123456789AB", 12) == 0, "contents preserved after shrink");

    void *n = my_realloc(NULL, 64);       /* realloc(NULL) == malloc */
    CHECK(n != NULL, "my_realloc(NULL,64) acts as malloc");
    my_free(n);

    char *z = my_realloc(p, 0);           /* realloc(p,0) == free */
    CHECK(z == NULL, "my_realloc(p,0) acts as free");
    CHECK(my_alloc_count() == 0, "no live allocations left");
}

/* ---- 6: تخصیص پشت‌سرهم + leak detector با شمارنده ---- */
static void test_many_and_leakcheck(void)
{
    printf("[test 6] many allocations + leak check\n");
    my_reset();
    enum { N = 500, SZ = 128 };
    static char *ptrs[N];

    for (int i = 0; i < N; i++) {
        ptrs[i] = my_malloc(SZ);
        if (!ptrs[i]) { CHECK(0, "allocation failed"); return; }
        ptrs[i][0] = (char)i;             /* touch the memory */
    }
    CHECK(my_alloc_count() == N, "500 live allocations counted");

    for (int i = 0; i < N; i += 2)        /* آزادسازی درهم — تست fragmentation */
        my_free(ptrs[i]);
    CHECK(my_alloc_count() == N / 2, "250 freed (even indices)");

    for (int i = 1; i < N; i += 2)
        my_free(ptrs[i]);
    CHECK(my_alloc_count() == 0, "leak check: counter is zero after freeing all");

    my_heap_walk();                       /* نمایش وضعیت نهایی heap */
}

/* ---- 7: double-free باید گزارش شود (نه کرش خاموش) ---- */
static void test_double_free(void)
{
    printf("[test 7] double free is reported, not silent\n");
    my_reset();
    void *p = my_malloc(64);
    my_free(p);
    my_free(p);                           /* باید پیام DOUBLE FREE چاپ کند */
    CHECK(my_alloc_count() == 0, "counters still consistent");
    printf("  (بالا باید پیام «DOUBLE FREE detected» دیده شود)\n");
}

/* ---- 8: my_malloc(0) هم pointer یکتا می‌دهد ---- */
static void test_zero_size(void)
{
    printf("[test 8] malloc(0) returns a unique pointer\n");
    my_reset();
    void *a = my_malloc(0);
    void *b = my_malloc(0);
    CHECK(a != NULL && b != NULL, "both non-NULL");
    CHECK(a != b, "they are distinct");
    my_free(a);
    my_free(b);
}

int main(void)
{
    test_basic();
    test_calloc();
    test_split();
    test_coalesce();
    test_realloc();
    test_many_and_leakcheck();
    test_double_free();
    test_zero_size();

    printf("\n%s: %d failure(s)\n", g_failed ? "RESULT: FAIL" : "RESULT: PASS",
           g_failed);
    return g_failed ? 1 : 0;
}
