// درس ۱۹: الگوی Router در C — جدول مسیرها با function pointer (Routing #1)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_19 examples/19_router.c && /tmp/ex_19
//
// قلب هر فریم‌ورک: جدولی از (متد، مسیر، تابع هندلر). هندلرها «function pointer» هستند
// و router فقط جدول را می‌گردد و تابع درست را صدا می‌زند.

#include <stdio.h>
#include <stdlib.h>   // atoi
#include <string.h>

// درخواست و پاسخِ ساده (Request #3 / Response #4):
typedef struct {
    char method[8];
    char path[64];
    int  id;                 // پارامتر مسیر مثل /articles/42
} Request;

typedef struct {
    int  status;
    char body[128];
} Response;

// امضای هندلر: ورودی درخواست، خروجی پاسخ (Controller #6)
typedef void (*Handler)(const Request *req, Response *res);

// ---- هندلرها (کنترلرها) ----
static void h_home(const Request *req, Response *res) {
    (void)req;
    res->status = 200;
    snprintf(res->body, sizeof(res->body), "{\"msg\": \"صفحه‌ی اصلی\"}");
}
static void h_articles_index(const Request *req, Response *res) {
    (void)req;
    res->status = 200;
    snprintf(res->body, sizeof(res->body), "{\"articles\": [1, 2, 3]}");
}
static void h_article_show(const Request *req, Response *res) {
    res->status = 200;
    snprintf(res->body, sizeof(res->body), "{\"article\": {\"id\": %d}}", req->id);
}
static void h_not_found(const Request *req, Response *res) {
    (void)req;
    res->status = 404;
    snprintf(res->body, sizeof(res->body), "{\"error\": \"مسیر یافت نشد\"}");
}

// ---- Router: جدول مسیرها ----
typedef struct {
    const char *method;
    const char *pattern;      // مثل "/articles/:id"
    Handler     handler;
} Route;

// جدول مسیرها — افزودن مسیر یعنی یک سطر به این جدول اضافه کنید:
static Route routes[] = {
    { "GET",  "/",                 h_home           },
    { "GET",  "/articles",         h_articles_index },
    { "GET",  "/articles/:id",     h_article_show   },
};
#define ROUTE_COUNT (sizeof(routes) / sizeof(routes[0]))

// تطبیق مسیر با پارامتر :id — «۱۱» ساده: فقط یک پارامتر پشتیبانی می‌شود
static int match(const char *pattern, const char *path, int *out_id) {
    *out_id = 0;
    const char *colon = strchr(pattern, ':');
    if (colon == NULL) return strcmp(pattern, path) == 0;
    size_t prefix = (size_t)(colon - pattern);
    if (strncmp(pattern, path, prefix) != 0) return 0;
    int id = atoi(path + prefix);          // /articles/42 → 42
    if (id <= 0) return 0;
    *out_id = id;
    return 1;
}

// توزیع درخواست (dispatch):
static void dispatch(Request *req, Response *res) {
    for (size_t i = 0; i < ROUTE_COUNT; i++) {
        int id = 0;
        if (strcmp(routes[i].method, req->method) == 0 &&
            match(routes[i].pattern, req->path, &id)) {
            req->id = id;
            routes[i].handler(req, res);   // ← فراخوانی از راه function pointer
            return;
        }
    }
    h_not_found(req, res);                 // مسیر ناشناخته → 404
}

int main(void) {
    // شبیه‌سازی چند درخواست:
    const char *tests[][2] = {
        {"GET", "/"}, {"GET", "/articles"}, {"GET", "/articles/42"},
        {"GET", "/articles/7"}, {"POST", "/articles"}, {"GET", "/unknown"},
    };
    for (size_t t = 0; t < sizeof(tests) / sizeof(tests[0]); t++) {
        Request req;
        snprintf(req.method, sizeof(req.method), "%s", tests[t][0]);
        snprintf(req.path, sizeof(req.path), "%s", tests[t][1]);
        req.id = 0;

        Response res = {0, ""};
        dispatch(&req, &res);
        printf("%-4s %-18s → %d  %s\n", req.method, req.path, res.status, res.body);
    }
    return 0;
}
