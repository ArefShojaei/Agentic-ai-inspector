/*
 * core.h — هسته‌ی مینی‌فریم‌ورک minifw (C)
 * شامل: Request/Response، Router، Middleware، Container دستی،
 *       Validation، Repository داینامیک، Event/Queue، Logger.
 * این هدر «قرارداد» کل پروژه است: فقط اعلان‌ها اینجا هستند.
 */
#ifndef MINIFW_CORE_H
#define MINIFW_CORE_H

#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <time.h>

/* ---------- ثابت‌ها (Config #9) ---------- */
#define MW_MAX_ROUTES   32
#define MW_MAX_USERS    64
#define MW_MAX_MIDDLE   8
#define MW_MAX_EVENTS   8
#define MW_MAX_LISTENERS 8
#define MW_MAX_QUEUE    32
#define MW_MAX_AUDIT    128
#define MW_RATE_LIMIT   5      /* حداکثر درخواست‌های متوالی قبل از 429 */

/* ---------- enumها ---------- */
typedef enum { ROLE_READER = 0, ROLE_AUTHOR = 1, ROLE_ADMIN = 2 } Role;
typedef enum { ST_DRAFT, ST_PUBLISHED, ST_DELETED } ArticleStatus;   /* SoftDelete #147 */
typedef enum { CM_PENDING, CM_APPROVED, CM_REJECTED } CommentStatus;  /* Moderation #66 */

extern const char *ROLE_NAMES[3];
extern const char *ARTICLE_STATUS_NAMES[3];
extern const char *COMMENT_STATUS_NAMES[3];

/* ---------- Request (#3) / Response (#4) ---------- */
typedef struct {
    char method[8];
    char path[64];
    int  id;                       /* پارامتر {id} مسیر */
    char token[40];                /* Authorization token */
    char body[256];                /* body ساده به‌صورت key=value;key=value */
} Request;

typedef struct {
    int  status;
    char body[256];
} Response;

void res_json(Response *res, int status, const char *fmt, ...);
void res_error(Response *res, int status, const char *msg);
const char *req_body_get(const Request *req, const char *key, char *out, size_t outsz);

/* ---------- مدل‌های CMS ---------- */
typedef struct {
    int  id;
    char name[32];
    char email[32];
    char password[24];            /* ساده — فقط آموزش */
    Role role;
    char token[20];               /* token فعال کاربر (Token #28) */
} User;

typedef struct {
    int            id;
    int            author_id;
    char           title[64];
    char           slug[64];       /* Slug #72 */
    ArticleStatus  status;         /* Draft #69 / Publish #70 / SoftDelete #147 */
    int            views;
    int            likes;
    time_t         created_at;
} Article;

typedef struct {
    int           id;
    int           article_id;
    int           user_id;
    char          text[128];
    CommentStatus status;
    time_t        created_at;
} Comment;

/* ---------- App: هسته‌ی اپلیکیشن (Container/DI دستی) ---------- */
typedef struct App App;

struct App {
    /* Repository #128 — آرایه‌های داینامیک */
    User     *users;      int users_len,      users_cap;
    Article  *articles;   int articles_len,   articles_cap;
    Comment  *comments;   int comments_len,  comments_cap;
    int       next_user_id, next_article_id, next_comment_id;

    /* Middleware #5 */
    struct { char name[16]; void (*fn)(App *, Request *, Response *, int *stop); } middle[MW_MAX_MIDDLE];
    int middle_count;

    /* Routes #1 */
    struct { char method[8]; char pattern[48]; void (*handler)(App *, Request *, Response *); } routes[MW_MAX_ROUTES];
    int route_count;

    /* Event #11-13 */
    struct { char type[24]; struct { const char *name; void (*fn)(App *, const char *type, const char *payload); } listeners[MW_MAX_LISTENERS]; int count; } events[MW_MAX_EVENTS];
    int event_channel_count;

    /* Queue #169 / Job #170 / Retry #174 */
    struct { char name[24]; char payload[48]; int tries; int done; } queue[MW_MAX_QUEUE];
    int queue_len;

    /* Audit / Logger */
    struct { char line[160]; } audit[MW_MAX_AUDIT];
    int audit_count;
    int request_log_count;        /* برای rate limiter ساده (#39) */
    int blocked_count;            /* چند بار 429 دادیم */
};

/* ---------- lifecycle ---------- */
void     app_init(App *app);
void     app_route(App *app, const char *method, const char *pattern,
                   void (*handler)(App *, Request *, Response *));
void     app_use(App *app, const char *name,
                void (*mw)(App *, Request *, Response *, int *stop));
void     app_emit(App *app, const char *type, const char *payload);
void     app_on(App *app, const char *type, const char *name,
               void (*fn)(App *, const char *type, const char *payload));
void     app_log_audit(App *app, const char *fmt, ...);
void     app_queue_push(App *app, const char *job, const char *payload);
void     app_queue_work(App *app);
void     app_dispatch(App *app, Request *req, Response *res);
void     app_free(App *app);

/* helpers */
void  slugify(const char *src, char *dst, size_t dstsz);
void  token_generate(char *dst, size_t dstsz);
Role  role_from_string(const char *s);

#endif /* MINIFW_CORE_H */
