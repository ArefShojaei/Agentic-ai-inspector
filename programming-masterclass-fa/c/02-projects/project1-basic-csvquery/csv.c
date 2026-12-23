/* csv.c — پیاده‌سازی جدول CSV: بارگذاری با getline + پارس دستی
 * کامنت‌های آموزشی به فارسی؛ الگوریتم‌ها به انگلیسی.
 */
#define _POSIX_C_SOURCE 200809L   /* getline + ssize_t با -std=c11 */
#include "csv.h"

#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <errno.h>

/* ---- representation: dynamic array of row-structs (فصل ۷ و ۸) ---- */
struct csv_table {
    char  **headers;       /* owned copies of column names */
    size_t  ncols;
    csv_row *rows;         /* dynamic array of rows */
    size_t  nrows, cap;
};

/* ---- internal helpers (static ⇒ private, فصل ۴) ---- */

/* split comma-separated line into freshly allocated cell strings.
   returns cell count; *out receives a malloc'd array of malloc'd strings. */
static size_t split_line(const char *line, char ***out)
{
    size_t cap = 8, n = 0;
    char **cells = malloc(cap * sizeof *cells);
    if (!cells)
        return 0;

    const char *p = line;
    while (1) {
        /* find next comma manually (strtok would mutate the line) */
        const char *comma = strchr(p, ',');
        size_t len = comma ? (size_t)(comma - p) : strlen(p);

        /* trim surrounding spaces */
        while (len > 0 && (*p == ' ' || *p == '\t')) { p++; len--; }
        while (len > 0 && (p[len-1] == ' ' || p[len-1] == '\t')) len--;

        char *cell = malloc(len + 1);
        if (!cell)
            break;
        memcpy(cell, p, len);
        cell[len] = '\0';

        if (n == cap) {                       /* geometric growth (فصل ۱۲) */
            cap *= 2;
            char **tmp = realloc(cells, cap * sizeof *tmp);
            if (!tmp) { free(cell); break; }
            cells = tmp;
        }
        cells[n++] = cell;

        if (!comma)
            break;
        p = comma + 1;
    }

    *out = cells;
    return n;
}

static void free_cells(char **cells, size_t n)
{
    for (size_t i = 0; i < n; i++)
        free(cells[i]);
    free(cells);
}

static void row_fini(csv_row *row)
{
    free_cells(row->cells, row->ncells);
    row->cells = NULL;
    row->ncells = 0;
}

/* ---- public API ---- */

csv_table *csv_load(const char *path)
{
    if (!path) {
        errno = EINVAL;
        return NULL;
    }

    FILE *f = fopen(path, "r");
    if (!f)
        return NULL;                       /* errno set by fopen */

    csv_table *t = calloc(1, sizeof *t);   /* zero-init: safe on partial failure */
    if (!t)
        goto fail;

    char *line = NULL;
    size_t lcap = 0;
    ssize_t len;

    /* header row */
    len = getline(&line, &lcap, f);        /* POSIX getline: grows the buffer (فصل ۹) */
    if (len < 0) {
        fprintf(stderr, "csv: file is empty: %s\n", path);
        goto fail;
    }
    while (len > 0 && (line[len - 1] == '\n' || line[len - 1] == '\r'))
        line[--len] = '\0';               /* strip trailing newline / CR (CRLF files) */
    t->ncols = split_line(line, &t->headers);
    if (t->ncols == 0) {
        fprintf(stderr, "csv: bad header row\n");
        goto fail;
    }

    /* data rows */
    while ((len = getline(&line, &lcap, f)) != -1) {
        while (len > 0 && (line[len - 1] == '\n' || line[len - 1] == '\r'))
            line[--len] = '\0';            /* strip newline in place */
        if (len == 0)
            continue;                      /* skip blank lines (defensive) */

        char **cells;
        size_t ncells = split_line(line, &cells);
        if (ncells == 0) {
            fprintf(stderr, "csv: warning: out of memory, stopping early\n");
            break;
        }
        if (ncells != t->ncols)
            fprintf(stderr, "csv: warning: row %zu has %zu cells (header has %zu)\n",
                    t->nrows + 1, ncells, t->ncols);

        if (t->nrows == t->cap) {
            t->cap = t->cap ? t->cap * 2 : 16;
            csv_row *tmp = realloc(t->rows, t->cap * sizeof *tmp);
            if (!tmp) {
                free_cells(cells, ncells);
                fprintf(stderr, "csv: out of memory\n");
                break;
            }
            t->rows = tmp;
        }
        t->rows[t->nrows].cells  = cells;
        t->rows[t->nrows].ncells = ncells;
        t->nrows++;
    }

    free(line);
    fclose(f);
    if (t->nrows == 0)
        fprintf(stderr, "csv: note: no data rows in %s\n", path);
    return t;

fail:                                     /* single cleanup path (فصل ۳/۱۲) */
    free(line);
    if (t) {
        if (t->headers)
            free_cells(t->headers, t->ncols);
        free(t->rows);
        free(t);
    }
    fclose(f);
    return NULL;
}

void csv_destroy(csv_table *t)
{
    if (!t)
        return;
    for (size_t i = 0; i < t->nrows; i++)
        row_fini(&t->rows[i]);
    free(t->rows);
    free_cells(t->headers, t->ncols);
    free(t);
}

size_t csv_ncols(const csv_table *t)  { return t ? t->ncols : 0; }
size_t csv_nrows(const csv_table *t)  { return t ? t->nrows : 0; }

const char *csv_header(const csv_table *t, size_t col)
{
    if (!t || col >= t->ncols)
        return NULL;
    return t->headers[col];
}

csv_row *csv_row_at(const csv_table *t, size_t r)
{
    if (!t || r >= t->nrows)
        return NULL;
    return &t->rows[r];
}

long csv_cell_as_long(const csv_row *row, size_t col, int *ok)
{
    if (ok) *ok = 0;
    if (!row || col >= row->ncells)
        return 0;
    char *end = NULL;
    errno = 0;
    long v = strtol(row->cells[col], &end, 10);
    if (end == row->cells[col] || errno != 0)
        return 0;                          /* not a number — *ok stays 0 */
    if (ok) *ok = 1;
    return v;
}

size_t csv_filter(const csv_table *t, csv_pred pred, void *ud,
                  csv_row **out, size_t cap)
{
    if (!t || !out)
        return 0;
    size_t n = 0;
    for (size_t i = 0; i < t->nrows && n < cap; i++) {
        if (pred == NULL || pred(&t->rows[i], ud))   /* NULL pred = match all */
            out[n++] = &t->rows[i];
    }
    return n;
}

/* qsort wants a plain comparator; we smuggle the extra context via globals.
   (in C you'd pass context with qsort_r — kept simple here for teaching) */
static csv_cmp  g_cmp;
static void    *g_cmp_ud;

static int cmp_thunk(const void *a, const void *b)
{
    /* qsort passes pointers TO the array elements; elements are csv_row* */
    const csv_row *ra = *(csv_row *const *)a;
    const csv_row *rb = *(csv_row *const *)b;
    return g_cmp(ra, rb, g_cmp_ud);
}

void csv_sort(csv_row **rows, size_t n, csv_cmp cmp, void *ud)
{
    if (!rows || n < 2 || !cmp)
        return;
    g_cmp = cmp;
    g_cmp_ud = ud;
    qsort(rows, n, sizeof *rows, cmp_thunk);
}
