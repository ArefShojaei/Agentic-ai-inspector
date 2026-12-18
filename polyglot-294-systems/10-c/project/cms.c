/*
 * cms.c — منطق CMS: CRUD مقاله، دیدگاه با moderate، لایک، داشبورد
 * Repository = آرایه‌ی داینامیک + Soft Delete با flag (#128, #147)
 */
#include "cms.h"
#include "auth.h"

Article *cms_find_article(App *app, int id) {
    for (int i = 0; i < app->articles_len; i++)
        if (app->articles[i].id == id && app->articles[i].status != ST_DELETED)
            return &app->articles[i];
    return NULL;
}

Comment *cms_find_comment(App *app, int id) {
    for (int i = 0; i < app->comments_len; i++)
        if (app->comments[i].id == id) return &app->comments[i];
    return NULL;
}

/* ---------- handlers ---------- */

void cms_home(App *app, Request *req, Response *res) {
    (void)req;
    res_json(res, 200, "{\"app\": \"minifw-c\", \"lang\": \"C\", \"routes\": %d}", app->route_count);
}

/* GET /articles — فقط منتشرشده‌ها + صفحه‌بندی #138 */
void cms_articles_index(App *app, Request *req, Response *res) {
    (void)req;
    int total = 0;
    for (int i = 0; i < app->articles_len; i++)
        if (app->articles[i].status == ST_PUBLISHED) total++;
    char list[192] = "";
    size_t used = 0;
    int shown = 0;
    for (int i = 0; i < app->articles_len && shown < 3; i++) {   /* page=1 با per_page=3 */
        if (app->articles[i].status != ST_PUBLISHED) continue;
        int n = snprintf(list + used, sizeof(list) - used,
                         "%s{\"id\": %d, \"title\": \"%s\", \"views\": %d}",
                         shown ? ", " : "", app->articles[i].id, app->articles[i].title, app->articles[i].views);
        if (n < 0 || (size_t)n >= sizeof(list) - used) break;
        used += (size_t)n;
        shown++;
    }
    res_json(res, 200, "{\"data\": [%s], \"meta\": {\"total\": %d, \"page\": 1, \"per_page\": 3}}",
             list, total);
}

/* GET /articles/{id} — draft برای دیگران 404 است؛ بازدید++
 * اینجا و در بقیه‌ی handlerها current_user = 401، policy = 403، validation = 422 */
void cms_article_show(App *app, Request *req, Response *res) {
    Article *a = cms_find_article(app, req->id);
    if (a == NULL) { res_error(res, 404, "مقاله یافت نشد"); return; }
    if (a->status == ST_DRAFT) { res_error(res, 404, "مقاله هنوز منتشر نشده"); return; }
    a->views++;
    res_json(res, 200, "{\"id\": %d, \"title\": \"%s\", \"slug\": \"%s\", \"author_id\": %d, \"views\": %d, \"likes\": %d}",
             a->id, a->title, a->slug, a->author_id, a->views, a->likes);
}

/* POST /articles — auth + نقش author/admin (#22, #35) */
void cms_article_create(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    if (u->role == ROLE_READER) { res_error(res, 403, "نقش شما اجازه‌ی نوشتن ندارد"); return; }

    char title[64];
    const char *tv = req_body_get(req, "title", title, sizeof(title));
    if (!tv || title[0] == '\0') {
        app_log_audit(app, "validation_failed article: عنوان الزامی");
        res_error(res, 422, "عنوان مقاله الزامی است");
        return;
    }
    if (app->articles_len == app->articles_cap) {                /* رشد آرایه #128 */
        app->articles_cap *= 2;
        Article *tmp = realloc(app->articles, (size_t)app->articles_cap * sizeof(Article));
        if (!tmp) { res_error(res, 500, "خطای حافظه"); return; }
        app->articles = tmp;
    }
    Article *a = &app->articles[app->articles_len++];
    memset(a, 0, sizeof(*a));
    a->id = app->next_article_id++;
    a->author_id = u->id;
    snprintf(a->title, sizeof(a->title), "%s", title);
    slugify(title, a->slug, sizeof(a->slug));                    /* Slug #72 */
    a->status = ST_DRAFT;                                       /* Draft #69 */
    a->created_at = time(NULL);
    app_log_audit(app, "article_created id=%d by user=%d slug=%s", a->id, u->id, a->slug);
    app_emit(app, "article.created", a->slug);
    res_json(res, 200, "{\"id\": %d, \"slug\": \"%s\", \"status\": \"draft\"}", a->id, a->slug);
}

/* PUT /articles/{id} — Policy: نویسنده‌ی خودش یا admin (#37) */
void cms_article_update(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    Article *a = cms_find_article(app, req->id);
    if (a == NULL) { res_error(res, 404, "مقاله یافت نشد"); return; }
    if (!policy_can_edit_article(app, u, a)) {                  /* Policy #37 */
        app_log_audit(app, "policy_denied user=%d edit article=%d", u->id, a->id);
        res_error(res, 403, "اجازه‌ی ویرایش این مقاله را ندارید");
        return;
    }
    char title[64];
    const char *tv = req_body_get(req, "title", title, sizeof(title));
    if (!tv || title[0] == '\0') { res_error(res, 422, "عنوان خالی است"); return; }
    snprintf(a->title, sizeof(a->title), "%s", title);
    slugify(title, a->slug, sizeof(a->slug));
    char pub[8];
    const char *pv = req_body_get(req, "publish", pub, sizeof(pub));
    if (pv && strcmp(pub, "1") == 0 && a->status == ST_DRAFT) {  /* Publish #70 */
        a->status = ST_PUBLISHED;
        app_log_audit(app, "article_published id=%d", a->id);
        app_emit(app, "article.published", a->slug);
    } else {
        app_log_audit(app, "article_updated id=%d", a->id);
    }
    res_json(res, 200, "{\"id\": %d, \"title\": \"%s\", \"status\": \"%s\"}",
             a->id, a->title, ARTICLE_STATUS_NAMES[a->status]);
}

/* DELETE /articles/{id} — فقط admin یا نویسنده؛ Soft Delete #147 */
void cms_article_delete(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    Article *a = cms_find_article(app, req->id);
    if (a == NULL) { res_error(res, 404, "مقاله یافت نشد"); return; }
    if (u->role != ROLE_ADMIN && a->author_id != u->id) {
        app_log_audit(app, "policy_denied user=%d delete article=%d", u->id, a->id);
        res_error(res, 403, "حذف فقط توسط admin یا نویسنده");
        return;
    }
    a->status = ST_DELETED;                                     /* flag — داده پاک نمی‌شود #147 */
    app_log_audit(app, "article_soft_deleted id=%d by user=%d", a->id, u->id);
    res_json(res, 200, "{\"deleted\": true, \"id\": %d}", a->id);
}

/* POST /articles/{id}/comments — ثبت pending (#60) */
void cms_comment_create(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    Article *a = cms_find_article(app, req->id);
    if (a == NULL || a->status != ST_PUBLISHED) { res_error(res, 404, "مقاله یافت نشد"); return; }
    char text[128];
    const char *tv = req_body_get(req, "text", text, sizeof(text));
    if (!tv || strlen(text) < 3) { res_error(res, 422, "متن دیدگاه خیلی کوتاه است"); return; }
    if (app->comments_len == app->comments_cap) {
        app->comments_cap *= 2;
        Comment *tmp = realloc(app->comments, (size_t)app->comments_cap * sizeof(Comment));
        if (!tmp) { res_error(res, 500, "خطای حافظه"); return; }
        app->comments = tmp;
    }
    Comment *c = &app->comments[app->comments_len++];
    memset(c, 0, sizeof(*c));
    c->id = app->next_comment_id++;
    c->article_id = a->id;
    c->user_id = u->id;
    snprintf(c->text, sizeof(c->text), "%s", text);
    c->status = CM_PENDING;                                     /* تا تأیید دیده نمی‌شود #66 */
    c->created_at = time(NULL);
    app_log_audit(app, "comment_created id=%d on article=%d by user=%d", c->id, a->id, u->id);
    app_emit(app, "comment.created", c->text);
    res_json(res, 200, "{\"id\": %d, \"status\": \"pending\"}", c->id);
}

/* PATCH /comments/{id}/moderate — فقط admin (#35, #66) */
void cms_comment_moderate(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    if (u->role != ROLE_ADMIN) {
        app_log_audit(app, "forbidden user=%d moderate comment=%d", u->id, req->id);
        res_error(res, 403, "مدیریت دیدگاه فقط برای admin");
        return;
    }
    Comment *c = cms_find_comment(app, req->id);
    if (c == NULL) { res_error(res, 404, "دیدگاه یافت نشد"); return; }
    char action[16];
    const char *av = req_body_get(req, "action", action, sizeof(action));
    if (av && strcmp(action, "reject") == 0) c->status = CM_REJECTED;
    else                                     c->status = CM_APPROVED;
    app_log_audit(app, "comment_moderated id=%d → %s by admin=%d", c->id, COMMENT_STATUS_NAMES[c->status], u->id);
    res_json(res, 200, "{\"id\": %d, \"status\": \"%s\"}", c->id, COMMENT_STATUS_NAMES[c->status]);
}

/* POST /articles/{id}/like (#61) */
void cms_article_like(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    Article *a = cms_find_article(app, req->id);
    if (a == NULL || a->status != ST_PUBLISHED) { res_error(res, 404, "مقاله یافت نشد"); return; }
    a->likes++;
    app_log_audit(app, "article_liked id=%d by user=%d", a->id, u->id);
    app_emit(app, "article.liked", a->slug);
    res_json(res, 200, "{\"id\": %d, \"likes\": %d}", a->id, a->likes);
}

/* GET /admin/dashboard — فقط admin (#54, #55) */
void cms_admin_dashboard(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    if (u->role != ROLE_ADMIN) {
        app_log_audit(app, "forbidden user=%d dashboard", u->id);
        res_error(res, 403, "داشبورد فقط برای admin");
        return;
    }
    int published = 0, drafts = 0, pending = 0, views = 0, likes = 0;
    for (int i = 0; i < app->articles_len; i++) {
        if (app->articles[i].status == ST_PUBLISHED) published++;
        if (app->articles[i].status == ST_DRAFT) drafts++;
        views += app->articles[i].views;
        likes += app->articles[i].likes;
    }
    for (int i = 0; i < app->comments_len; i++)
        if (app->comments[i].status == CM_PENDING) pending++;
    res_json(res, 200,
             "{\"users\": %d, \"articles_published\": %d, \"articles_draft\": %d, "
             "\"comments_pending\": %d, \"views\": %d, \"likes\": %d}",
             app->users_len, published, drafts, pending, views, likes);
}
