/* فصل ۴ — الگوی .h/.c در یک فایل: include guard + prototype + static impl
 * کامپایل: gcc -Wall -Wextra -g ch04_headers_demo.c -o ch04b && ./ch04b
 *
 * در پروژهٔ واقعی این سه بخش در سه فایل جدا بودند:
 *   point.h   → فقط public API (prototype ها + include guard)
 *   point.c   → پیاده‌سازی + توابع static خصوصی
 *   main.c    → مصرف‌کنندهٔ API
 * اینجا برای «قابل اجرا در یک فایل بودن» همه با هم‌اند، ولی مرزها با کامنت مشخص‌اند.
 */

/* ================= point.h ================= */
#ifndef POINT_H
#define POINT_H

typedef struct point {
    double x;
    double y;
} point_t;

/* public API — caller only needs these signatures */
double point_dist(const point_t *a, const point_t *b);
double point_dot(const point_t *a, const point_t *b);

#endif /* POINT_H */

/* ================= point.c ================= */
#include <math.h>

/* private helper — static ⇒ linkage داخلی، از بیرون دیده نمی‌شود */
static double sq(double v)
{
    return v * v;
}

double point_dist(const point_t *a, const point_t *b)
{
    return sqrt(sq(a->x - b->x) + sq(a->y - b->y));
}

double point_dot(const point_t *a, const point_t *b)
{
    return a->x * b->x + a->y * b->y;
}

/* ================= main.c ================= */
#include <stdio.h>

int main(void)
{
    point_t p = {.x = 1.0, .y = 2.0};      /* designated initializer */
    point_t q = {.x = 4.0, .y = 6.0};

    printf("p=(%.1f,%.1f) q=(%.1f,%.1f)\n", p.x, p.y, q.x, q.y);
    printf("dist(p,q) = %.4f (3-4-5 triangle)\n", point_dist(&p, &q));
    printf("dot(p,q)  = %.1f\n", point_dot(&p, &q));

    /* struct assignment = کپیِ بایت‌به‌بایت کل struct */
    point_t copy = p;
    copy.x = 99;
    printf("copy=(%.1f,%.1f) — original p=(%.1f,%.1f) untouched\n",
           copy.x, copy.y, p.x, p.y);
    return 0;
}
