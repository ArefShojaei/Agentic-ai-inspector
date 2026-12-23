/* csv.h — public API برای جدول CSV
 * پروژهٔ ۱ از بستهٔ آموزشی C: ابزار CLI پرس‌وجو از CSV
 *
 * الگو: opaque struct (فصل ۸) — مصرف‌کننده فقط با pointer کار می‌کند.
 * ownership (فصل ۱۲): جدول مالک همهٔ رشته‌ها/سطرهاست؛ csv_destroy همه را آزاد می‌کند.
 */
#ifndef CSV_H
#define CSV_H

#include <stddef.h>

/* opaque handle: تعریف struct فقط در csv.c است */
typedef struct csv_table csv_table;

typedef struct csv_row {
    char **cells;      /* array of borrowed pointers into row strings */
    size_t ncells;
} csv_row;

/* ساخت/آزادسازی */
csv_table *csv_load(const char *path);          /* NULL on error (see errno) */
void       csv_destroy(csv_table *t);

/* دسترسی */
size_t        csv_ncols(const csv_table *t);
size_t        csv_nrows(const csv_table *t);
const char   *csv_header(const csv_table *t, size_t col);   /* NULL if bad col */
csv_row      *csv_row_at(const csv_table *t, size_t r);     /* NULL if bad row */
long          csv_cell_as_long(const csv_row *row, size_t col, int *ok);

/* فیلتر و مرتب‌سازی — با function pointer (پلی‌مورفیسم C) */
typedef int (*csv_pred)(const csv_row *row, void *userdata);       /* شرط */
typedef int (*csv_cmp)(const csv_row *a, const csv_row *b,
                       void *userdata);                            /* مقایسه */

size_t csv_filter(const csv_table *t, csv_pred pred, void *ud,
                  csv_row **out, size_t cap);      /* تعداد سطرهای منطبق */
void   csv_sort(csv_row **rows, size_t n, csv_cmp cmp, void *ud);  /* qsort wrapper */

#endif /* CSV_H */
