/* csvquery.c — ابزار CLI پرس‌وجو از فایل CSV
 *
 * استفاده:
 *   ./csvquery data.csv
 *   ./csvquery data.csv --where "age>30"
 *   ./csvquery data.csv --where "age>30" --select name,age
 *   ./csvquery data.csv --sort age --stats
 *
 * مفاهیم آموزشی: dynamic array of structs، function pointer، qsort،
 * parsing دستی رشته‌ها، گزارش خطا با errno (فصل‌های ۵،۶،۸،۱۲ آموزش اصلی).
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <errno.h>

#include "csv.h"

/* ---- context passed to predicate/comparator via void* userdata ---- */

typedef struct pred_ctx {
    size_t col;        /* column index the condition applies to */
    long   value;      /* numeric threshold */
    char   op;         /* '>', '<' */
} pred_ctx;

typedef struct cmp_ctx {
    size_t col;
    int    numeric;    /* 1 = parse as long, 0 = strcmp */
} cmp_ctx;

/* ---- predicates: function pointers in action ---- */

static int pred_gt(const csv_row *row, void *ud)
{
    const pred_ctx *c = ud;
    int ok;
    long v = csv_cell_as_long(row, c->col, &ok);
    return ok && v > c->value;
}

static int pred_lt(const csv_row *row, void *ud)
{
    const pred_ctx *c = ud;
    int ok;
    long v = csv_cell_as_long(row, c->col, &ok);
    return ok && v < c->value;
}

/* ---- comparators for qsort ---- */

static int cmp_numeric(const csv_row *a, const csv_row *b, void *ud)
{
    const cmp_ctx *c = ud;
    int oka, okb;
    long va = csv_cell_as_long(a, c->col, &oka);
    long vb = csv_cell_as_long(b, c->col, &okb);
    if (!oka && !okb) return 0;
    if (!oka) return 1;                    /* non-numeric sorts last */
    if (!okb) return -1;
    return (va > vb) - (va < vb);
}

static int cmp_lexical(const csv_row *a, const csv_row *b, void *ud)
{
    const cmp_ctx *c = ud;
    const char *ca = c->col < a->ncells ? a->cells[c->col] : "";
    const char *cb = c->col < b->ncells ? b->cells[c->col] : "";
    return strcmp(ca, cb);
}

/* ---- small utilities ---- */

static size_t find_col(const csv_table *t, const char *name)
{
    for (size_t i = 0; i < csv_ncols(t); i++)
        if (strcmp(csv_header(t, i), name) == 0)
            return i;
    return (size_t)-1;                     /* sentinel: not found */
}

/* parse "col>value" / "col<value" — manual parsing, no sscanf %s tricks */
static int parse_where(const csv_table *t, const char *expr,
                       pred_ctx *ctx, csv_pred *pred)
{
    const char *op = strpbrk(expr, "<>");
    if (!op) {
        fprintf(stderr, "csvquery: --where expects col>num or col<num\n");
        return -1;
    }
    size_t nlen = (size_t)(op - expr);
    char col[64];
    if (nlen >= sizeof col) {
        fprintf(stderr, "csvquery: column name too long\n");
        return -1;
    }
    memcpy(col, expr, nlen);
    col[nlen] = '\0';

    ctx->col = find_col(t, col);
    if (ctx->col == (size_t)-1) {
        fprintf(stderr, "csvquery: no such column: '%s'\n", col);
        return -1;
    }

    errno = 0;
    char *end = NULL;
    ctx->value = strtol(op + 1, &end, 10);
    if (end == op + 1 || errno != 0 || *end != '\0') {
        fprintf(stderr, "csvquery: --where value must be an integer: '%s'\n", op + 1);
        return -1;
    }
    ctx->op = *op;
    *pred = (*op == '>') ? pred_gt : pred_lt;
    return 0;
}

static void usage(const char *prog)
{
    fprintf(stderr,
        "usage: %s FILE.csv [--where \"col>30\"] [--select c1,c2] [--sort col] [--stats]\n"
        "\n"
        "  --where \"col>N\"   filter rows: numeric > or < (e.g. \"age>30\")\n"
        "  --select a,b     print only these columns\n"
        "  --sort col       sort rows by column (numeric if possible)\n"
        "  --stats          print min/max/sum/mean of every numeric column\n",
        prog);
}

static void print_rows(const csv_row **rows, size_t n, size_t *cols, size_t ncols)
{
    for (size_t r = 0; r < n; r++) {
        for (size_t c = 0; c < ncols; c++) {
            const csv_row *row = rows[r];
            const char *cell = (cols[c] < row->ncells) ? row->cells[cols[c]] : "";
            printf("%s%s", c ? "," : "", cell);
        }
        printf("\n");
    }
}

/* ---- --stats: گزارش آماری همهٔ ستون‌های عددی ---- */
static void print_stats(const csv_table *t)
{
    printf("%-12s %8s %10s %12s %10s\n", "column", "count", "min", "sum", "mean");
    for (size_t c = 0; c < csv_ncols(t); c++) {
        long mn = 0, mx = 0, sum = 0;
        size_t count = 0;
        for (size_t r = 0; r < csv_nrows(t); r++) {
            int ok;
            long v = csv_cell_as_long(csv_row_at(t, r), c, &ok);
            if (!ok)
                continue;                  /* skip non-numeric cells */
            if (count == 0 || v < mn) mn = v;
            if (count == 0 || v > mx) mx = v;
            sum += v;
            count++;
        }
        if (count == 0)
            printf("%-12s %8s %10s %12s %10s\n",
                   csv_header(t, c), "-", "-", "-", "(text)");
        else
            printf("%-12s %8zu %10ld %12ld %10.2f\n",
                   csv_header(t, c), count, mn, sum, (double)sum / (double)count);
    }
}

int main(int argc, char **argv)
{
    if (argc < 2) {
        usage(argv[0]);
        return 2;
    }
    const char *path = argv[1];

    /* ---- parse CLI options (hand-rolled; see getopt_long as the next step) ---- */
    const char *where_expr = NULL;
    const char *select_expr = NULL;
    const char *sort_col = NULL;
    int want_stats = 0;

    for (int i = 2; i < argc; i++) {
        if (strcmp(argv[i], "--where") == 0 && i + 1 < argc) {
            where_expr = argv[++i];
        } else if (strcmp(argv[i], "--select") == 0 && i + 1 < argc) {
            select_expr = argv[++i];
        } else if (strcmp(argv[i], "--sort") == 0 && i + 1 < argc) {
            sort_col = argv[++i];
        } else if (strcmp(argv[i], "--stats") == 0) {
            want_stats = 1;
        } else if (strcmp(argv[i], "--help") == 0) {
            usage(argv[0]);
            return 0;
        } else {
            fprintf(stderr, "csvquery: unknown option: %s\n", argv[i]);
            usage(argv[0]);
            return 2;
        }
    }

    /* ---- load ---- */
    csv_table *t = csv_load(path);
    if (!t) {
        fprintf(stderr, "csvquery: cannot load '%s': %s\n", path, strerror(errno));
        return 1;
    }
    if (csv_nrows(t) == 0 && !want_stats)
        printf("(no data rows)\n");

    /* ---- select columns ---- */
    size_t def_cols[64];
    size_t *cols = def_cols;
    size_t ncols = csv_ncols(t);
    int cols_heap = 0;

    if (select_expr) {
        /* manual split of "a,b,c" — bounded by the 64-slot default buffer */
        ncols = 0;
        const char *p = select_expr;
        while (p && *p && ncols < 64) {
            const char *comma = strchr(p, ',');
            size_t len = comma ? (size_t)(comma - p) : strlen(p);
            char name[64];
            if (len >= sizeof name) len = sizeof name - 1;
            memcpy(name, p, len);
            name[len] = '\0';
            size_t ci = find_col(t, name);
            if (ci == (size_t)-1) {
                fprintf(stderr, "csvquery: --select: no such column '%s'\n", name);
                goto fail;
            }
            def_cols[ncols++] = ci;
            p = comma ? comma + 1 : NULL;
        }
        if (ncols == 0) {
            fprintf(stderr, "csvquery: empty --select\n");
            goto fail;
        }
    } else {
        for (size_t i = 0; i < ncols && i < 64; i++)
            def_cols[i] = i;
        if (ncols > 64) {                  /* rare: fall back to heap buffer */
            cols = malloc(ncols * sizeof *cols);
            if (!cols) { perror("malloc"); goto fail; }
            cols_heap = 1;
            for (size_t i = 0; i < ncols; i++)
                cols[i] = i;
        }
    }

    /* ---- filter ---- */
    csv_row **matches = malloc((csv_nrows(t) ? csv_nrows(t) : 1) * sizeof *matches);
    if (!matches) { perror("malloc"); goto fail; }

    size_t nmatch;
    if (where_expr) {
        pred_ctx ctx;
        csv_pred pred = NULL;
        if (parse_where(t, where_expr, &ctx, &pred) != 0)
            goto fail;
        nmatch = csv_filter(t, pred, &ctx, matches, csv_nrows(t));
    } else {
        nmatch = csv_filter(t, NULL, NULL, matches, csv_nrows(t));
    }

    /* ---- sort ---- */
    if (sort_col) {
        size_t sc = find_col(t, sort_col);
        if (sc == (size_t)-1) {
            fprintf(stderr, "csvquery: --sort: no such column '%s'\n", sort_col);
            goto fail;
        }
        /* numeric if the first row parses as a number, else lexical */
        int numeric = 0;
        if (nmatch) {
            int ok;
            csv_cell_as_long(matches[0], sc, &ok);
            numeric = ok;
        }
        cmp_ctx ctx = {.col = sc, .numeric = numeric};
        csv_sort(matches, nmatch, numeric ? cmp_numeric : cmp_lexical, &ctx);
    }

    /* ---- output ---- */
    if (want_stats) {
        print_stats(t);
    } else {
        /* header line for selected columns */
        for (size_t c = 0; c < ncols; c++)
            printf("%s%s", c ? "," : "", csv_header(t, cols[c]));
        printf("\n");
        print_rows((const csv_row **)matches, nmatch, cols, ncols);
        fprintf(stderr, "csvquery: %zu of %zu rows matched\n", nmatch, csv_nrows(t));
    }

    free(matches);
    if (cols_heap)
        free(cols);
    csv_destroy(t);
    return 0;

fail:                                      /* unified error exit (فصل ۳/۱۲) */
    if (cols_heap)
        free(cols);
    csv_destroy(t);
    return 1;
}
