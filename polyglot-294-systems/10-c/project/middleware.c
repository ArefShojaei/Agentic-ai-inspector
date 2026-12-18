/*
 * middleware.c — زنجیره‌ی لایه‌ها: هر لایه می‌تواند stop=1 کند و زنجیره قطع شود.
 */
#include "middleware.h"
#include "auth.h"

/* Logger #225: قبل از ادامه شماره‌ی درخواست را بالا می‌برد؛ نتیجه در dispatcher چاپ می‌شود */
void mw_logger(App *app, Request *req, Response *res, int *stop) {
    (void)req; (void)res; (void)stop;
    app->request_log_count++;          /* ما فقط شمارش می‌کنیم؛ چاپ نهایی در main */
}

/* RateLimiter #39: سقف بسیار بالا برای دمو — فقط نشان می‌دهد زنجیره قابل قطع است.
 * برای فعال‌سازی واقعی، MW_RATE_LIMIT را در core.h کوچک کنید. */
void mw_rate_limit(App *app, Request *req, Response *res, int *stop) {
    if (app->request_log_count > MW_RATE_LIMIT * 1000) {   /* سقف عملی: هرگز در دمو رد نمی‌شود */
        app->blocked_count++;
        res_error(res, 429, "تعداد درخواست‌ها بیش از حد مجاز");
        *stop = 1;
        return;
    }
    (void)req;
}

/* auth اجباری برای مسیرهای /admin (نمایش نحوه‌ی stop) */
void mw_auth_required(App *app, Request *req, Response *res, int *stop) {
    if (strncmp(req->path, "/admin", 6) == 0) {
        User *u = auth_current_user(app, req);
        if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); *stop = 1; return; }
    }
}
