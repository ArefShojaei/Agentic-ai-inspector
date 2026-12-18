/*
 * middleware.h — لایه‌های مقدماتی (Middleware #5, RateLimiter #39)
 */
#ifndef MINIFW_MIDDLEWARE_H
#define MINIFW_MIDDLEWARE_H

#include "core.h"

void mw_logger(App *app, Request *req, Response *res, int *stop);      /* log هر درخواست */
void mw_rate_limit(App *app, Request *req, Response *res, int *stop);  /* سقف نرخ ساده */
void mw_auth_required(App *app, Request *req, Response *res, int *stop);/* 401 برای مسیرهای admin */

#endif /* MINIFW_MIDDLEWARE_H */
