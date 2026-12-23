/* mymalloc.h — یک تخصیص‌گر حافظه (heap allocator) روی mmap
 * پروژهٔ ۲ از بستهٔ آموزشی C
 *
 * API سازگار با malloc/free/realloc/calloc تا جایی که ممکن است:
 *   my_malloc / my_free / my_calloc / my_realloc
 * به‌علاوه ابزار دیباگ: my_heap_walk و شمارنده‌های آماری.
 */
#ifndef MYMALLOC_H
#define MYMALLOC_H

#include <stddef.h>

/* ---- allocation API (malloc-compatible semantics) ---- */
void *my_malloc(size_t size);
void  my_free(void *ptr);
void *my_calloc(size_t nmemb, size_t size);
void *my_realloc(void *ptr, size_t newsize);

/* ---- debug/introspection ---- */
void   my_heap_walk(void);                /* چاپ همهٔ بلوک‌ها + free-list */
size_t my_alloc_count(void);              /* تعداد allocation های فعال */
size_t my_bytes_in_use(void);             /* مجموع payload فعال */

/* ---- for tests/bench ---- */
void   my_reset(void);                    /* پاک‌سازی کامل: munmap همهٔ region ها */
void   my_reset_counters(void);
size_t my_mmap_calls(void);               /* تعداد mmap های انجام‌شده */

#endif /* MYMALLOC_H */
