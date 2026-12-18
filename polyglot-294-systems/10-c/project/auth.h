/*
 * auth.h — سیستم احراز هویت و سطح دسترسی (Auth #21-25, Role #35, Permission #36, Policy #37)
 */
#ifndef MINIFW_AUTH_H
#define MINIFW_AUTH_H

#include "core.h"

User *auth_find_user_by_email(App *app, const char *email);
User *auth_current_user(App *app, const Request *req);       /* از روی token (#28) */
void  auth_register(App *app, Request *req, Response *res);  /* POST /register (#24) */
void  auth_login(App *app, Request *req, Response *res);      /* POST /login (#23) */
void  auth_me(App *app, Request *req, Response *res);        /* GET /me */
/* Policy #37: آیا کاربر جاری مالک/ادمین است؟ */
int   policy_can_edit_article(App *app, const User *u, const Article *a);

#endif /* MINIFW_AUTH_H */
