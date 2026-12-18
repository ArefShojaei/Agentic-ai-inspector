/*
 * auth.c — ثبت‌نام/ورود/توکن/Policy
 * token تولیدی = hex تصادفی ساده (بدون کتابخانه خارجی؛ Token #28)
 */
#include "auth.h"

User *auth_find_user_by_email(App *app, const char *email) {
    for (int i = 0; i < app->users_len; i++)
        if (strcmp(app->users[i].email, email) == 0) return &app->users[i];
    return NULL;
}

User *auth_current_user(App *app, const Request *req) {
    if (req->token[0] == '\0') return NULL;
    for (int i = 0; i < app->users_len; i++)
        if (strcmp(app->users[i].token, req->token) == 0 && app->users[i].token[0] != '\0')
            return &app->users[i];
    return NULL;
}

/* Validation #134 دستی: خالی نبودن و طول ایمیل/رمز */
static int validate_register(App *app, const char *name, const char *email, const char *pw, char *err, size_t errsz) {
    if (name[0] == '\0')            { snprintf(err, errsz, "نام الزامی است"); return 0; }
    if (strchr(email, '@') == NULL) { snprintf(err, errsz, "ایمیل نامعتبر است"); return 0; }
    if (strlen(pw) < 4)             { snprintf(err, errsz, "رمز باید حداقل ۴ نویسه باشد"); return 0; }
    if (auth_find_user_by_email(app, email) != NULL) { snprintf(err, errsz, "ایمیل قبلاً ثبت شده"); return 0; }
    return 1;
}

void auth_register(App *app, Request *req, Response *res) {
    char name[32], email[32], pw[24], role[16];
    req_body_get(req, "name", name, sizeof(name));
    req_body_get(req, "email", email, sizeof(email));
    req_body_get(req, "password", pw, sizeof(pw));
    const char *role_in = req_body_get(req, "role", role, sizeof(role));
    if (!role_in) snprintf(role, sizeof(role), "reader");

    char err[64];
    if (!validate_register(app, name, email, pw, err, sizeof(err))) {
        app_log_audit(app, "validation_failed register email=%s: %s", email, err);
        res_error(res, 422, err);
        return;
    }
    if (app->users_len >= MW_MAX_USERS) { res_error(res, 500, "ظرفیت کاربران پر است"); return; }
    if (app->users_len == app->users_cap) {                     /* آرایه‌ی رشدپذیر #128 */
        app->users_cap *= 2;
        User *tmp = realloc(app->users, (size_t)app->users_cap * sizeof(User));
        if (!tmp) { res_error(res, 500, "خطای حافظه"); return; }
        app->users = tmp;
    }
    User *u = &app->users[app->users_len++];
    memset(u, 0, sizeof(*u));
    u->id = app->next_user_id++;
    snprintf(u->name, sizeof(u->name), "%s", name);
    snprintf(u->email, sizeof(u->email), "%s", email);
    snprintf(u->password, sizeof(u->password), "%s", pw);      /* در پروژه واقعی hash کنید */
    u->role = role_from_string(role);
    app_log_audit(app, "user_registered id=%d email=%s role=%s", u->id, u->email, ROLE_NAMES[u->role]);
    res_json(res, 200, "{\"message\": \"ثبت‌نام موفق\", \"user\": {\"id\": %d, \"name\": \"%s\", \"role\": \"%s\"}}",
             u->id, u->name, ROLE_NAMES[u->role]);
}

void auth_login(App *app, Request *req, Response *res) {
    char email[32], pw[24];
    req_body_get(req, "email", email, sizeof(email));
    req_body_get(req, "password", pw, sizeof(pw));
    User *u = auth_find_user_by_email(app, email);
    if (u == NULL || strcmp(u->password, pw) != 0) {
        app_log_audit(app, "login_failed email=%s", email);
        res_error(res, 401, "ایمیل یا رمز اشتباه است");
        return;
    }
    token_generate(u->token, sizeof(u->token));                 /* Token #28 */
    app_log_audit(app, "user_login id=%d token=%s", u->id, u->token);
    res_json(res, 200, "{\"token\": \"%s\", \"user\": {\"id\": %d, \"name\": \"%s\", \"role\": \"%s\"}}",
             u->token, u->id, u->name, ROLE_NAMES[u->role]);
}

void auth_me(App *app, Request *req, Response *res) {
    User *u = auth_current_user(app, req);
    if (u == NULL) { res_error(res, 401, "ابتدا وارد شوید"); return; }
    res_json(res, 200, "{\"id\": %d, \"name\": \"%s\", \"email\": \"%s\", \"role\": \"%s\"}",
             u->id, u->name, u->email, ROLE_NAMES[u->role]);
}

/* Policy #37: نویسنده‌ی خودش یا admin */
int policy_can_edit_article(App *app, const User *u, const Article *a) {
    (void)app;
    if (u == NULL) return 0;
    if (u->role == ROLE_ADMIN) return 1;
    return a->author_id == u->id;
}
