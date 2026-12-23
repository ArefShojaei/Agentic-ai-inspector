/* bench.c — benchmark سادهٔ my_malloc در برابر malloc سیستم
 * الگوی کاری: تخصیص‌های تصادفی اندازه‌دار + آزادسازی درهم (fragmentation واقعی)
 * کامپایل: make && ./bench
 */
#define _POSIX_C_SOURCE 200809L   /* clock_gettime با -std=c11 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <time.h>

#include "mymalloc.h"

/* اندازه‌گیری زمان با clock_gettime (nanosecond resolution) */
static double now_ms(void)
{
    struct timespec ts;
    clock_gettime(CLOCK_MONOTONIC, &ts);
    return ts.tv_sec * 1000.0 + ts.tv_nsec / 1e6;
}

/* اندازه‌های «واقعی»: اکثراً کوچک، گاهی متوسط، به‌ندرت بزرگ */
static size_t rand_size(unsigned *seed)
{
    *seed = *seed * 1664525u + 1013904223u;   /* LCG — deterministic */
    unsigned r = *seed >> 16;
    if (r % 100 < 70)  return 16 + (r % 112);       /* 70%: 16..128 bytes */
    if (r % 100 < 95)  return 512 + (r % 2048);     /* 25%: 512..2560 */
    return 16384 + (r % 32768);                     /* 5%: 16KB..48KB */
}

enum { ROUNDS = 3, OPS = 40000, MAX_LIVE = 2000 };

typedef struct {
    void  *ptr;
    size_t size;
} slot_t;

static slot_t slots[MAX_LIVE];

/* یک دور الگو: نیمی از عملیات تخصیص، نیمی آزادسازی تصادفیِ occupied slot */
static double run_round(int use_mine, unsigned seed)
{
    double t0 = now_ms();
    size_t live = 0;

    for (int op = 0; op < OPS; op++) {
        if ((op & 1) && live > 0) {
            /* free a random live slot */
            size_t idx = (seed = seed * 1664525u + 1013904223u, (seed >> 16)) % live;
            if (use_mine) my_free(slots[idx].ptr); else free(slots[idx].ptr);
            slots[idx] = slots[live - 1];
            live--;
        } else if (live < MAX_LIVE) {
            size_t sz = rand_size(&seed);
            void *p = use_mine ? my_malloc(sz) : malloc(sz);
            if (p) {
                slots[live].ptr = p;
                slots[live].size = sz;
                live++;
            }
        }
    }
    /* drain */
    for (size_t i = 0; i < live; i++)
        if (use_mine) my_free(slots[i].ptr); else free(slots[i].ptr);

    return now_ms() - t0;
}

int main(void)
{
    printf("== mymalloc benchmark: %d ops/round, up to %d live blocks ==\n\n",
           OPS, MAX_LIVE);
    printf("%-6s %-12s %-12s %-10s\n", "round", "malloc (ms)", "my_malloc", "ratio");

    double sys_total = 0, mine_total = 0;
    for (int r = 0; r < ROUNDS; r++) {
        unsigned seed = 42u + (unsigned)r;  /* همان seed برای هر دو → مقایسهٔ منصفانه */
        double t_sys  = run_round(0, seed);
        double t_mine = run_round(1, seed);
        sys_total  += t_sys;
        mine_total += t_mine;
        printf("%-6d %-12.2f %-12.2f %-10.2fx\n",
               r + 1, t_sys, t_mine, t_sys > 0 ? t_mine / t_sys : 0.0);
    }

    printf("\n%-6s %-12.2f %-12.2f %-10.2fx\n",
           "total", sys_total, mine_total,
           sys_total > 0 ? mine_total / sys_total : 0.0);

    printf("\nنکات تفسیری:\n");
    printf("- این الگوی کاریِ ساده، my_malloc را «برنده» می‌کند: free-list کوتاه،\n");
    printf("  بدون thread-cache و بدون قفل — در حالی که glibc سربار bins/tcache دارد.\n");
    printf("- در الگوهای پیچیده (اندازه‌های متنوع‌تر، چندنخی، عمر طولانی) معمولاً\n");
    printf("  glibc جلو می‌زند؛ first-fit خطی ما O(n) است، اضافه‌شدن ۱۶ بایت header\n");
    printf("  و عدم بازگرداندن region خالی به کرنل (no munmap on idle) هزینه‌های ما هستند.\n");
    printf("- my_mmap_calls=%zu — هر region یک syscall mmap است (هزینهٔ جدی).\n",
           my_mmap_calls());
    return 0;
}
