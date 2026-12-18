/*
 * cms.h — مسیرهای CMS: مقاله، دیدگاه، لایک، مدیریت (Article #57, Comment #60,
 *          Like #61, Moderation #66, Dashboard #55, Pagination #138)
 */
#ifndef MINIFW_CMS_H
#define MINIFW_CMS_H

#include "core.h"

Article *cms_find_article(App *app, int id);       /* حذف‌شده‌ها را پیدا نمی‌کند (SoftDelete #147) */
Comment *cms_find_comment(App *app, int id);

void cms_articles_index(App *app, Request *req, Response *res);       /* GET /articles */
void cms_article_show(App *app, Request *req, Response *res);          /* GET /articles/{id} */
void cms_article_create(App *app, Request *req, Response *res);        /* POST /articles */
void cms_article_update(App *app, Request *req, Response *res);        /* PUT /articles/{id} */
void cms_article_delete(App *app, Request *req, Response *res);       /* DELETE /articles/{id} */
void cms_comment_create(App *app, Request *req, Response *res);        /* POST /articles/{id}/comments */
void cms_comment_moderate(App *app, Request *req, Response *res);      /* PATCH /comments/{id}/moderate */
void cms_article_like(App *app, Request *req, Response *res);          /* POST /articles/{id}/like */
void cms_admin_dashboard(App *app, Request *req, Response *res);       /* GET /admin/dashboard */
void cms_home(App *app, Request *req, Response *res);                  /* GET / */

#endif /* MINIFW_CMS_H */
