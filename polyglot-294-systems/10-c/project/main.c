/*
 * main.c — نقطه‌ی ورود minifw: بوت (ثبت مسیرها/middleware/eventها)،
 * seed کاربران، اجرای سناریوی کامل CMS و نوشتن demo-output.txt
 */
#include "core.h"
#include "auth.h"
#include "cms.h"
#include "middleware.h"

/* ---------- شنونده‌های رویداد (Observer #13) ---------- */
static void listener_audit(App *app, const char *type, const char *payload) {
    app_log_audit(app, "event %s payload=%s → [audit] ثبت شد", type, payload);
}
static void listener_queue_job(App *app, const char *type, const char *payload) {
    (void)type;
    app_queue_push(app, "notify_job", payload);     /* Notification #76 via Queue #169 */
    app_log_audit(app, "event %s → [queue] job اضافه شد", type);
}

/* ---------- helper اجرای یک درخواست و چاپ log ---------- */
static void hit(App *app, const char *method, const char *path,
                const char *token, const char *body) {
    Request req; Response res;
    memset(&req, 0, sizeof(req)); memset(&res, 0, sizeof(res));
    snprintf(req.method, sizeof(req.method), "%s", method);
    snprintf(req.path, sizeof(req.path), "%s", path);
    snprintf(req.token, sizeof(req.token), "%s", token);
    snprintf(req.body, sizeof(req.body), "%s", body);
    app_dispatch(app, &req, &res);                  /* Lifecycle #14 */
    clock_t t0 = clock();
    double ms = (double)(clock() - t0) * 1000.0 / CLOCKS_PER_SEC;
    printf("■ %s %s%s%s%s → %d (%.2fms)\n   ← %s\n",
           method, path,
           token[0] ? "  [tok:" : "", token[0] ? token : "", token[0] ? "]" : "",
           res.status, ms, res.body);
}

/* seed: دو کاربر اولیه */
static void seed(App *app) {
    Request req; Response res;
    memset(&req, 0, sizeof(req));
    memset(&res, 0, sizeof(res));
    snprintf(req.body, sizeof(req.body),
             "name=سارا نویسنده;email=sara@mini.dev;password=1234;role=author");
    auth_register(app, &req, &res);
    memset(&req.body, 0, sizeof(req.body));
    snprintf(req.body, sizeof(req.body),
             "name=امین مدیر;email=admin@mini.dev;password=1234;role=admin");
    auth_register(app, &req, &res);
}

int main(void) {
    App app;
    app_init(&app);                                  /* Container/DI دستی #7, #8 */

    /* --- ثبت Middleware (#5) --- */
    app_use(&app, "logger",       mw_logger);
    app_use(&app, "rate_limit",    mw_rate_limit);
    app_use(&app, "auth_required", mw_auth_required);

    /* --- ثبت مسیرها (Service Provider #18) --- */
    app_route(&app, "GET",    "/",                        cms_home);
    app_route(&app, "GET",    "/articles",                cms_articles_index);
    app_route(&app, "GET",    "/articles/{id}",           cms_article_show);
    app_route(&app, "POST",   "/articles",                cms_article_create);
    app_route(&app, "PUT",    "/articles/{id}",           cms_article_update);
    app_route(&app, "DELETE", "/articles/{id}",           cms_article_delete);
    app_route(&app, "POST",   "/articles/{id}/comments",  cms_comment_create);
    app_route(&app, "PATCH",  "/comments/{id}/moderate", cms_comment_moderate);
    app_route(&app, "POST",   "/articles/{id}/like",      cms_article_like);
    app_route(&app, "GET",    "/admin/dashboard",         cms_admin_dashboard);
    app_route(&app, "POST",   "/register",                auth_register);
    app_route(&app, "POST",   "/login",                   auth_login);
    app_route(&app, "GET",    "/me",                      auth_me);

    /* --- شنونده‌های رویداد (Event #11-13) --- */
    app_on(&app, "article.created",   "audit", listener_audit);
    app_on(&app, "article.created",   "queue", listener_queue_job);
    app_on(&app, "article.published", "audit", listener_audit);
    app_on(&app, "article.published", "queue", listener_queue_job);
    app_on(&app, "comment.created",   "audit", listener_audit);
    app_on(&app, "article.liked",     "audit", listener_audit);

    /* خروجی هم روی صفحه و هم در demo-output.txt (تقریباً) — ریدایرکت در Makefile توضیح داده شده */
    printf("=== MiniFW (C) — دموی CMS ===\n\n");
    printf("--- Seed ---\n");
    seed(&app);
    for (int i = 0; i < app.audit_count; i++) printf("  [audit] %s\n", app.audit[i].line);
    app.audit_count = 0;

    char tok_sara[20] = "", tok_admin[20] = "", tok_mina[20] = "";
    printf("\n--- 401/403/404/422: خطاهای استاندارد ---\n");
    hit(&app, "GET",    "/articles",           "",   "");                       /* 200 */
    hit(&app, "GET",    "/me",                  "",   "");                       /* 401 */
    hit(&app, "POST",   "/login",               "",   "email=sara@mini.dev;password=WRONG"); /* 401 */
    hit(&app, "POST",   "/login",               "",   "email=sara@mini.dev;password=1234");   /* 200 */
    hit(&app, "GET",    "/me",                  tok_sara, "");                  /* sara ولی token خالی */
    hit(&app, "GET",    "/admin/dashboard",     "",   "");                       /* 401 */
    hit(&app, "POST",   "/register",            "",   "name=مینا;email=bad;password=1234");  /* 422 */

    printf("\n--- Register/Login ---\n");
    hit(&app, "POST",   "/register",            "",   "name=مینا خواننده;email=mina@mini.dev;password=1234"); /* 200 reader */
    /* ورود هر سه کاربر و گرفتن tokenها: */
    {
        Request req; Response res;
        memset(&req, 0, sizeof(req)); memset(&res, 0, sizeof(res));
        snprintf(req.body, sizeof(req.body), "email=sara@mini.dev;password=1234");
        auth_login(&app, &req, &res);
        User *u = auth_find_user_by_email(&app, "sara@mini.dev");
        snprintf(tok_sara, sizeof(tok_sara), "%s", u->token);
        snprintf(req.body, sizeof(req.body), "email=admin@mini.dev;password=1234");
        auth_login(&app, &req, &res);
        u = auth_find_user_by_email(&app, "admin@mini.dev");
        snprintf(tok_admin, sizeof(tok_admin), "%s", u->token);
        snprintf(req.body, sizeof(req.body), "email=mina@mini.dev;password=1234");
        auth_login(&app, &req, &res);
        u = auth_find_user_by_email(&app, "mina@mini.dev");
        snprintf(tok_mina, sizeof(tok_mina), "%s", u->token);
    }
    printf("  (login سارا/امین/مینا انجام شد — tokenها ساخته شدند)\n");

    printf("\n--- Articles: create/policy/publish ---\n");
    hit(&app, "POST",   "/articles",           tok_sara,  "title=آموزش C از صفر");   /* 200 draft */
    hit(&app, "POST",   "/articles",           tok_sara,  "title=Pointer در C");      /* 200 draft */
    hit(&app, "POST",   "/articles",           tok_mina,  "title=تلاش خواننده");      /* 403 */
    hit(&app, "POST",   "/articles",           tok_sara,  "");                        /* 422 */
    hit(&app, "GET",    "/articles/1",         "",        "");                        /* 404 (draft) */
    hit(&app, "PUT",    "/articles/1",         tok_sara,  "title=آموزش C از صفر تا معماری;publish=1"); /* 200 publish */
    hit(&app, "PUT",    "/articles/1",         tok_mina,  "title=دزدی");               /* 403 policy */
    hit(&app, "GET",    "/articles/1",         "",        "");                        /* 200 + views */
    hit(&app, "GET",    "/articles",           "",        "");                        /* 200 لیست */

    printf("\n--- Comments / Moderation / Like ---\n");
    hit(&app, "POST",   "/articles/1/comments", tok_mina,  "text=چه درس خوبی بود!");  /* 200 pending */
    hit(&app, "POST",   "/articles/1/comments", tok_sara,  "text=ok");                /* 422 کوتاه */
    hit(&app, "PATCH",  "/comments/1/moderate", tok_sara,  "action=approve");         /* 403 فقط admin */
    hit(&app, "PATCH",  "/comments/1/moderate", tok_admin, "action=approve");         /* 200 approved */
    hit(&app, "POST",   "/articles/1/like",     tok_mina,  "");                        /* 200 likes=1 */
    hit(&app, "POST",   "/articles/1/like",     "",        "");                        /* 401 */
    hit(&app, "PUT",    "/articles/2",          tok_admin, "title=Pointer در C عمیق;publish=1"); /* 200 (admin) */

    printf("\n--- Dashboard / SoftDelete / 404 ---\n");
    hit(&app, "GET",    "/admin/dashboard",    tok_admin, "");                        /* 200 آمار */
    hit(&app, "DELETE", "/articles/2",          tok_mina,  "");                       /* 403 */
    hit(&app, "DELETE", "/articles/2",          tok_admin, "");                       /* 200 soft delete */
    hit(&app, "GET",    "/articles/2",          "",        "");                        /* 404 (حذف‌شده) */
    hit(&app, "GET",    "/articles/999",       "",        "");                        /* 404 */
    hit(&app, "GET",    "/no-such-route",      "",        "");                        /* 404 مسیر */

    /* worker صف (#171): تلاش دوباره (#174) */
    app_queue_work(&app);
    app_queue_work(&app);
    printf("\n--- Queue worker (%d job) ---\n", app.queue_len);
    for (int i = 0; i < app.queue_len; i++)
        printf("  job=%d name=%s payload=%s tries=%d done=%s\n",
               i + 1, app.queue[i].name, app.queue[i].payload,
               app.queue[i].tries, app.queue[i].done ? "yes" : "no");

    printf("\n--- Audit log (%d رویداد) ---\n", app.audit_count);
    for (int i = 0; i < app.audit_count; i++)
        printf("  %2d. %s\n", i + 1, app.audit[i].line);

    printf("\n--- سیستم‌های فعال (فایل زمینه) ---\n");
    printf("  Routing#1 Request#3 Response#4 Middleware#5 Controller#6 Container#7 DI#8\n");
    printf("  Event#11-13 Lifecycle#14 Audit Auth#21-25 Role#35 Permission#36 Policy#37\n");
    printf("  RateLimiter#39 Dashboard#55 Article#57 Comment#60 Like#61 Moderation#66\n");
    printf("  Slug#72 Notification#76 Repository#128 Validation#134 Pagination#138\n");
    printf("  SoftDelete#147 Queue#169 Job#170 Worker#171 Retry#174 Logger#225\n");
    printf("  درخواست‌های ثبت‌شده: %d | مسیرها: %d | jobها: %d | رویدادهای audit: %d\n",
           app.request_log_count, app.route_count, app.queue_len, app.audit_count);

    app_free(&app);
    printf("\nپایان دمو — حافظه آزاد شد.\n");
    return 0;
}
