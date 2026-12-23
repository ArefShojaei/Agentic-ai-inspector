/* mymalloc.c — پیاده‌سازی allocator حافظه روی mmap
 *
 * ساختار:
 *   - یک region بزرگ با mmap می‌گیریم و همهٔ allocation ها را داخل آن می‌گذاریم.
 *   - هر بلوک: header (magic, size, flags) + payload.
 *   - free-list: لیست پیوندی (داخل payload بلوک‌های آزاد!) بلوک‌های آزاد.
 *   - my_malloc: first-fit از free-list، در صورت نیاز split؛ اگر نبود، region جدید.
 *   - my_free: mark آزاد + coalesce با همسایه‌ها (adjoining blocks merge).
 *
 * مباحث آموزشی مستقیم از فصل‌های ۶ و ۷: pointer arithmetic، alignment،
 * header layout، ownership. کامنت‌های آموزشی فارسی، تکنیکال انگلیسی.
 */
#include "mymalloc.h"

#include <stdio.h>
#include <string.h>
#include <errno.h>
#include <stdint.h>
#include <sys/mman.h>

/* ============================ block layout ============================ */

#define MAGIC       0x4D594D41u          /* "MYMA" — integrity check */
#define ALIGNMENT   16u                  /* malloc guarantees this for basic types */
#define REGION_SIZE (1u << 20)           /* 1 MiB per mmap region (demo scale) */
#define MIN_BLOCK   (ALIGNMENT)          /* smallest splittable payload */

typedef struct block_header {
    uint32_t magic;                      /* MAGIC for live, MAGIC_FREE when free */
    uint32_t flags;                      /* bit 0: free; bit 1: last-in-region */
    size_t   size;                       /* payload size in bytes (aligned) */
    struct block_header *next_free;      /* free-list link (valid only when free) */
} hdr_t;

/* payload comes right after the header, aligned */
#define HDR_SIZE     (sizeof(hdr_t))
#define HDR_SIZE_AL  ((HDR_SIZE + ALIGNMENT - 1) & ~(size_t)(ALIGNMENT - 1))

static hdr_t *payload_to_hdr(void *p)    { return (hdr_t *)((char *)p - HDR_SIZE_AL); }
static void  *hdr_to_payload(hdr_t *h)   { return (char *)h + HDR_SIZE_AL; }

/* ============================ global state ============================ */

typedef struct region {
    size_t      size;                    /* total bytes of this region */
    struct region *next;
} region_t;

static region_t *g_regions   = NULL;
static hdr_t    *g_free_list = NULL;     /* singly-linked list of free blocks */

static size_t g_alloc_count   = 0;       /* live allocations */
static size_t g_bytes_in_use  = 0;       /* live payload bytes */
static size_t g_mmap_calls    = 0;

/* ============================ internal helpers ============================ */

static int is_free(const hdr_t *h)  { return (h->flags & 1u) != 0; }
static void set_free(hdr_t *h, int v)
{
    if (v) h->flags |= 1u; else h->flags &= ~1u;
}

/* align a size up to ALIGNMENT */
static size_t align_up(size_t n)
{
    return (n + ALIGNMENT - 1) & ~(size_t)(ALIGNMENT - 1);
}

/* end of a block = address just past its payload */
static hdr_t *next_block_phys(const hdr_t *h)
{
    return (hdr_t *)((char *)h + HDR_SIZE_AL + h->size);
}

/* allocate a fresh 1MiB region holding one big free block */
static region_t *new_region(void)
{
    size_t total = REGION_SIZE;
    char *mem = mmap(NULL, total, PROT_READ | PROT_WRITE,
                     MAP_PRIVATE | MAP_ANONYMOUS, -1, 0);
    if (mem == MAP_FAILED) {
        errno = ENOMEM;
        return NULL;
    }
    g_mmap_calls++;

    region_t *r = (region_t *)mem;       /* region bookkeeping lives at the head */
    r->size = total;
    r->next = g_regions;
    g_regions = r;

    hdr_t *b = (hdr_t *)(mem + align_up(sizeof(region_t)));
    b->magic     = MAGIC;
    b->flags     = 1u | 2u;              /* free + last-in-region */
    b->size      = total - align_up(sizeof(region_t)) - HDR_SIZE_AL;
    b->next_free = NULL;

    /* push onto free-list */
    b->next_free = g_free_list;
    g_free_list  = b;
    return r;
}

/* try to shrink a free block to fit `need`, splitting the remainder */
static void split_block(hdr_t *h, size_t need)
{
    if (h->size < need + HDR_SIZE_AL + MIN_BLOCK)
        return;                           /* remainder too small — keep it internal */

    /* build the remainder block after the payload */
    hdr_t *rest = (hdr_t *)((char *)hdr_to_payload(h) + need);
    rest->magic     = MAGIC;
    rest->flags     = 1u;                 /* free */
    rest->size      = h->size - need - HDR_SIZE_AL;
    rest->next_free = g_free_list;
    g_free_list     = rest;

    h->size = need;                       /* shrink the allocated part */

    /* inherit last-in-region flag */
    if (h->flags & 2u) {
        h->flags &= ~2u;
        rest->flags |= 2u;
    }
}

/* find block in free-list that fits; unlinks and returns it */
static hdr_t *take_first_fit(size_t need)
{
    hdr_t **pp = &g_free_list;
    for (hdr_t *cur = g_free_list; cur; cur = cur->next_free) {
        if (cur->size >= need) {
            *pp = cur->next_free;         /* unlink from free-list */
            cur->next_free = NULL;
            split_block(cur, need);
            return cur;
        }
        pp = &cur->next_free;
    }
    return NULL;
}

/* coalesce a freed block with its physical neighbours, both inside one region.
   we re-link the merged block into the free-list. */
static void coalesce(hdr_t *h)
{
    /* merge with NEXT physical block if it is free and not last-of-region... */
    if (!(h->flags & 2u)) {
        hdr_t *nb = next_block_phys(h);
        if (nb->magic == MAGIC && is_free(nb)) {
            /* unlink nb from free-list */
            for (hdr_t **pp = &g_free_list; *pp; pp = &(*pp)->next_free) {
                if (*pp == nb) {
                    *pp = nb->next_free;
                    break;
                }
            }
            h->size += HDR_SIZE_AL + nb->size;
            if (nb->flags & 2u)
                h->flags |= 2u;
        }
    }
    /* push merged block onto the free-list head */
    h->next_free = g_free_list;
    g_free_list  = h;
}

/* ============================ public API ============================ */

void *my_malloc(size_t size)
{
    if (size == 0)
        size = 1;                         /* malloc(0) must return a unique ptr */
    size_t need = align_up(size);

    hdr_t *h = take_first_fit(need);
    if (!h) {
        if (!new_region())
            return NULL;                  /* errno = ENOMEM already set */
        h = take_first_fit(need);
        if (!h) {                         /* bigger than a whole region */
            errno = ENOMEM;
            return NULL;
        }
    }

    set_free(h, 0);                       /* live block */
    g_alloc_count++;
    g_bytes_in_use += h->size;

    void *p = hdr_to_payload(h);
    return p;
}

void my_free(void *ptr)
{
    if (!ptr)
        return;                           /* free(NULL) is a no-op */

    hdr_t *h = payload_to_hdr(ptr);
    if (h->magic != MAGIC) {
        fprintf(stderr, "mymalloc: CORRUPTION: bad magic on %p "
                        "(double free or not my pointer?)\n", ptr);
        return;
    }
    if (is_free(h)) {
        fprintf(stderr, "mymalloc: DOUBLE FREE detected on %p\n", ptr);
        return;
    }

    set_free(h, 1);
    g_alloc_count--;
    g_bytes_in_use -= h->size;
    coalesce(h);
}

void *my_calloc(size_t nmemb, size_t size)
{
    /* overflow check first — the classic reason calloc exists */
    if (size != 0 && nmemb > SIZE_MAX / size) {
        errno = ENOMEM;
        return NULL;
    }
    size_t total = nmemb * size;
    void *p = my_malloc(total);
    if (p)
        memset(p, 0, total);
    return p;
}

void *my_realloc(void *ptr, size_t newsize)
{
    if (!ptr)
        return my_malloc(newsize);
    if (newsize == 0) {
        my_free(ptr);
        return NULL;
    }

    hdr_t *h = payload_to_hdr(ptr);
    size_t need = align_up(newsize);

    if (h->size >= need) {
        /* enough room already — shrink in place if the remainder is usable */
        if (h->size >= need + HDR_SIZE_AL + MIN_BLOCK) {
            g_bytes_in_use -= h->size;    /* count before split changes it */
            split_block(h, need);         /* may add the remainder to free-list */
            g_bytes_in_use += h->size;
        }
        return ptr;
    }

    /* try in-place growth by absorbing the next free block */
    if (!(h->flags & 2u)) {
        hdr_t *nb = next_block_phys(h);
        if (nb->magic == MAGIC && is_free(nb) &&
            h->size + HDR_SIZE_AL + nb->size >= need) {
            /* unlink nb from free-list */
            for (hdr_t **pp = &g_free_list; *pp; pp = &(*pp)->next_free) {
                if (*pp == nb) {
                    *pp = nb->next_free;
                    break;
                }
            }
            g_bytes_in_use -= h->size;
            h->size += HDR_SIZE_AL + nb->size;
            if (nb->flags & 2u)
                h->flags |= 2u;
            split_block(h, need);          /* shrink the absorbed block to `need` */
            g_bytes_in_use += h->size;     /* count the FINAL (post-split) size */
            return ptr;
        }
    }

    /* fall back: allocate-copy-free */
    void *np = my_malloc(newsize);
    if (!np)
        return NULL;                      /* original block stays valid! */
    memcpy(np, ptr, h->size);             /* old contents, new home */
    my_free(ptr);
    return np;
}

/* ---- debug helpers ============================ */

/* پاک‌سازی کامل برای تست‌ها: munmap همهٔ region ها و صفر کردن state */
void my_reset(void)
{
    region_t *r = g_regions;
    while (r) {
        region_t *next = r->next;
        munmap(r, r->size);
        r = next;
    }
    g_regions      = NULL;
    g_free_list    = NULL;
    g_alloc_count  = 0;
    g_bytes_in_use = 0;
    g_mmap_calls   = 0;
}

void my_heap_walk(void)
{
    printf("--- heap walk: %zu region(s), %zu live allocs, %zu bytes in use ---\n",
           g_mmap_calls, g_alloc_count, g_bytes_in_use);

    size_t total_blocks = 0, free_blocks = 0;
    for (region_t *r = g_regions; r; r = r->next) {
        size_t rblocks = 0;
        hdr_t *h = (hdr_t *)((char *)r + align_up(sizeof(region_t)));
        printf("region %p (%zu bytes)\n", (void *)r, r->size);
        while (1) {
            /* حداکثر ۱۲ بلوک اول هر region چاپ می‌شود تا خروجی خوانا بماند */
            if (rblocks < 12)
                printf("  block %-14p magic=%08X %-4s size=%-7zu%s\n",
                       (void *)h, h->magic, is_free(h) ? "FREED" : "LIVE",
                       h->size, (h->flags & 2u) ? "  [last]" : "");
            else if (rblocks == 12)
                printf("  ... (more blocks hidden, use a smaller test)\n");
            rblocks++;
            if (is_free(h))
                free_blocks++;
            if (h->flags & 2u)
                break;                    /* end of region */
            h = next_block_phys(h);
        }
        total_blocks += rblocks;
    }
    printf("total blocks: %zu (%zu free)\n", total_blocks, free_blocks);

    /* free-list: خلاصه + ۵ بلوک اول */
    size_t fl_n = 0;
    size_t fl_bytes = 0;
    for (hdr_t *f = g_free_list; f; f = f->next_free) {
        fl_n++;
        fl_bytes += f->size;
    }
    printf("free-list: %zu block(s), %zu bytes total; head:",
           fl_n, fl_bytes);
    hdr_t *f = g_free_list;                /* local cursor — global must not change */
    for (int i = 0; i < 5 && f; i++, f = f->next_free)
        printf(" %p(%zu)", (void *)f, f->size);
    printf(" ...\n");
}

size_t my_alloc_count(void)  { return g_alloc_count; }
size_t my_bytes_in_use(void) { return g_bytes_in_use; }
void   my_reset_counters(void) { g_mmap_calls = 0; }
size_t my_mmap_calls(void)   { return g_mmap_calls; }
