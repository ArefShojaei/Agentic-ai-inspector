/*
 * core.c — پیاده‌سازی هسته‌ی minifw
 * Request/Response، Router (جدول مسیرها)، Middleware (زنجیره)،
 * Event/Queue، Audit logger و حافظه‌ی داینامیک Repositoryها.
 */
#include "core.h"
#include <stdarg.h>

const char *ROLE_NAMES[3] = {"reader", "author", "admin"};
const char *ARTICLE_STATUS_NAMES[3] = {"draft", "published", "deleted"};
const char *COMMENT_STATUS_NAMES[3] = {"pending", "approved", "rejected"};

/* ---------- Response helpers ---------- */
void res_json(Response *res, int status, const char *fmt, ...) {
    va_list args;
    va_start(args, fmt);
    vsnprintf(res->body, sizeof(res->body), fmt, args);
    va_end(args);
    res->status = status;
}

void res_error(Response *res, int status, const char *msg) {
    snprintf(res->body, sizeof(res->body), "{\"error\": \"%s\"}", msg);
    res->status = status;
}

/* body ساده: key=value;key2=value2 */
const char *req_body_get(const Request *req, const char *key, char *out, size_t outsz) {
    const char *p = req->body;
    size_t klen = strlen(key);
    out[0] = '\0';
    while (*p != '\0') {
        const char *semi = strchr(p, ';');
        size_t seg = semi ? (size_t)(semi - p) : strlen(p);
        if (strncmp(p, key, klen) == 0 && p[klen] == '=') {
            size_t vlen = seg - klen - 1;
            if (vlen >= outsz) vlen = outsz - 1;
            memcpy(out, p + klen + 1, vlen);
            out[vlen] = '\0';
            return out;
        }
        p += seg;
        if (*p == ';') p++;
    }
    return NULL;
}

/* ---------- helpers ---------- */
void slugify(const char *src, char *dst, size_t dstsz) {
    size_t j = 0;
    for (size_t i = 0; src[i] != '\0' && j + 1 < dstsz; i++) {
        unsigned char c = (unsigned char)src[i];
        if ((c >= 'a' && c <= 'z') || (c >= '0' && c <= '9')) dst[j++] = (char)c;
        else if (c >= 'A' && c <= 'Z') dst[j++] = (char)(c - 'A' + 'a');
        else if (c == ' ' || c == '-' || c == '_') {
            if (j == 0 || dst[j - 1] != '-') dst[j++] = '-';   /* بدون تکرار '-' */
        }
        /* بایت‌های فارسی UTF-8 حذف می‌شوند (slug انگلیسی) */
    }
    while (j > 0 && dst[j - 1] == '-') j--;
    dst[j] = '\0';
    if (j == 0) snprintf(dst, dstsz, "item");
}

void token_generate(char *dst, size_t dstsz) {
    static const char hexchars[] = "0123456789abcdef";
    static unsigned int seed = 0;
    if (seed == 0) seed = (unsigned int)time(NULL) ^ 0x9e3779b9u;
    seed = seed * 1103515245u + 12345u;
    size_t n = dstsz - 1;
    if (n > 18) n = 18;
    for (size_t i = 0; i < n; i++) {
        seed = seed * 1103515245u + 12345u;
        dst[i] = hexchars[(seed >> 16) % 16];
    }
    dst[n] = '\0';
}

Role role_from_string(const char *s) {
    if (strcmp(s, "admin") == 0)  return ROLE_ADMIN;
    if (strcmp(s, "author") == 0) return ROLE_AUTHOR;
    return ROLE_READER;
}

/* ---------- lifecycle ---------- */
void app_init(App *app) {
    memset(app, 0, sizeof(*app));
    app->users_cap = 8;   app->users    = calloc((size_t)app->users_cap, sizeof(User));
    app->articles_cap = 8; app->articles = calloc((size_t)app->articles_cap, sizeof(Article));
    app->comments_cap = 8; app->comments = calloc((size_t)app->comments_cap, sizeof(Comment));
    if (!app->users || !app->articles || !app->comments) {
        fprintf(stderr, "خطای تخصیص حافظه در بوت\n");
        exit(1);
    }
    app->next_user_id = app->next_article_id = app->next_comment_id = 1;
}

void app_free(App *app) {
    free(app->users); free(app->articles); free(app->comments);
    app->users = NULL; app->articles = NULL; app->comments = NULL;
}

void app_route(App *app, const char *method, const char *pattern,
               void (*handler)(App *, Request *, Response *)) {
    if (app->route_count >= MW_MAX_ROUTES) return;
    struct { char method[8]; char pattern[48]; void (*handler)(App *, Request *, Response *); } *r =
        (void *)&app->routes[app->route_count];
    snprintf(r->method, sizeof(r->method), "%s", method);
    snprintf(r->pattern, sizeof(r->pattern), "%s", pattern);
    r->handler = handler;
    app->route_count++;
}

void app_use(App *app, const char *name,
             void (*mw)(App *, Request *, Response *, int *stop)) {
    if (app->middle_count >= MW_MAX_MIDDLE) return;
    snprintf(app->middle[app->middle_count].name, sizeof(app->middle[0].name), "%s", name);
    app->middle[app->middle_count].fn = mw;
    app->middle_count++;
}

void app_on(App *app, const char *type, const char *name,
            void (*fn)(App *, const char *type, const char *payload)) {
    for (int i = 0; i < app->event_channel_count; i++)
        if (strcmp(app->events[i].type, type) == 0) {
            if (app->events[i].count < MW_MAX_LISTENERS) {
                app->events[i].listeners[app->events[i].count].name = name;
                app->events[i].listeners[app->events[i].count].fn = fn;
                app->events[i].count++;
            }
            return;
        }
    if (app->event_channel_count >= MW_MAX_EVENTS) return;
    int i = app->event_channel_count++;
    snprintf(app->events[i].type, sizeof(app->events[i].type), "%s", type);
    app->events[i].listeners[0].name = name;
    app->events[i].listeners[0].fn = fn;
    app->events[i].count = 1;
}

void app_emit(App *app, const char *type, const char *payload) {
    for (int i = 0; i < app->event_channel_count; i++)
        if (strcmp(app->events[i].type, type) == 0)
            for (int j = 0; j < app->events[i].count; j++)
                app->events[i].listeners[j].fn(app, type, payload);
}

void app_log_audit(App *app, const char *fmt, ...) {
    if (app->audit_count >= MW_MAX_AUDIT) return;
    va_list args;
    va_start(args, fmt);
    vsnprintf(app->audit[app->audit_count].line, sizeof(app->audit[0].line), fmt, args);
    va_end(args);
    app->audit_count++;
}

void app_queue_push(App *app, const char *job, const char *payload) {
    if (app->queue_len >= MW_MAX_QUEUE) return;
    snprintf(app->queue[app->queue_len].name, sizeof(app->queue[0].name), "%s", job);
    snprintf(app->queue[app->queue_len].payload, sizeof(app->queue[0].payload), "%s", payload);
    app->queue[app->queue_len].tries = 0;
    app->queue[app->queue_len].done = 0;
    app->queue_len++;
}

void app_queue_work(App *app) {
    /* worker #171: job با tries<2 دوباره تلاش می‌شود (Retry #174) */
    for (int i = 0; i < app->queue_len; i++) {
        if (app->queue[i].done) continue;
        app->queue[i].tries++;
        if (app->queue[i].tries >= 2) app->queue[i].done = 1;   /* شبیه‌سازی موفقیت دفعه‌ی دوم */
    }
}

/* ---------- Router: تطبیق مسیر + dispatch ---------- */
static int route_match(const char *pattern, const char *path, int *id) {
    *id = 0;
    const char *brace = strstr(pattern, "{id}");
    if (brace == NULL) return strcmp(pattern, path) == 0;
    size_t prefix = (size_t)(brace - pattern);
    const char *suffix = brace + 4;                       /* بعد از {id} */
    size_t sulen = strlen(suffix);
    if (strncmp(pattern, path, prefix) != 0) return 0;
    if (strncmp(path + prefix + strlen(path + prefix) - sulen, suffix, sulen) != 0) return 0;
    size_t vlen = strlen(path) - prefix - sulen;          /* طول بخش عددی */
    if (vlen == 0 || vlen > 6) return 0;
    char tmp[8];
    memcpy(tmp, path + prefix, vlen);
    tmp[vlen] = '\0';
    for (size_t i = 0; i < vlen; i++)
        if (tmp[i] < '0' || tmp[i] > '9') return 0;
    int v = atoi(tmp);
    if (v <= 0) return 0;
    *id = v;
    return 1;
}

void app_dispatch(App *app, Request *req, Response *res) {
    res->status = 0; res->body[0] = '\0';

    /* Middleware pipeline #5: زنجیره قبل از مسیر */
    int stop = 0;
    for (int i = 0; i < app->middle_count && !stop; i++)
        app->middle[i].fn(app, req, res, &stop);
    if (stop) return;                       /* زنجیره قطع شد (مثل 401/429) */

    /* Route table #1 */
    for (int i = 0; i < app->route_count; i++) {
        int id = 0;
        if (strcmp(app->routes[i].method, req->method) == 0 &&
            route_match(app->routes[i].pattern, req->path, &id)) {
            req->id = id;
            app->routes[i].handler(app, req, res);   /* Controller #6 */
            return;
        }
    }
    res_error(res, 404, "مسیر یافت نشد");   /* Exception #15 به‌صورت دستی */
}
