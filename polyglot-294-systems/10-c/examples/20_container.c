// درس ۲۰: الگوی «Service Container» در C — جدول سرویس‌های ثبت‌شده (Container #7 / DI #8)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_20 examples/20_container.c && /tmp/ex_20
//
// Container یعنی: «کارخانه‌ی متمرکز ساخت اشیا». هر سرویس یک بار ساخته/ثبت می‌شود و
// بقیه‌ی برنامه با «اسم» آن را برمی‌دارند. در C این را با آرایه‌ی struct + factory
// function pointer می‌سازیم. تزریق وابستگی (DI) هم یعنی: سرویس‌ها وابستگی‌شان را
// «از container بگیرند» نه اینکه خودشان بسازند.

#include <stdio.h>
#include <stdlib.h>
#include <string.h>

// دو سرویس نمونه: Logger و UserRepository (شبیه‌سازی شده با آرایه)
typedef struct {
    int  count;
} Logger;

typedef struct {
    Logger *logger;          // ← وابستگی تزریق‌شده
    char   names[4][16];
    int    count;
} UserRepository;

// «کارخانه‌ی» هر سرویس: ساخت + وابستگی‌ها را از container می‌گیرد:
typedef void *(*ServiceFactory)(void **resolved, int n);

// سرویس در container:
typedef struct {
    const char    *name;
    ServiceFactory factory;      // تابع سازنده (function pointer)
    void          *instance;     // singleton ساخته‌شده
    const char    *deps[4];      // اسم وابستگی‌ها
} ServiceEntry;

typedef struct {
    ServiceEntry entries[8];
    int          count;
} Container;

static void *make_logger(void **resolved, int n) {
    (void)resolved; (void)n;
    Logger *l = calloc(1, sizeof(Logger));
    return l;
}

static void *make_user_repo(void **resolved, int n) {
    UserRepository *r = calloc(1, sizeof(UserRepository));
    if (r == NULL) return NULL;
    if (n >= 1) r->logger = resolved[0];     // تزریق Logger
    return r;
}

// ثبت سرویس در container:
static void container_bind(Container *c, const char *name, ServiceFactory f, const char **deps, int ndeps) {
    ServiceEntry *e = &c->entries[c->count++];
    e->name = name; e->factory = f; e->instance = NULL;
    for (int i = 0; i < ndeps && i < 4; i++) e->deps[i] = deps[i];
}

// حل (resolve) سرویس با اسم — به‌صورت singleton (یک بار می‌سازد):
static void *container_resolve(Container *c, const char *name) {
    for (int i = 0; i < c->count; i++) {
        ServiceEntry *e = &c->entries[i];
        if (strcmp(e->name, name) == 0) {
            if (e->instance != NULL) return e->instance;      // قبلاً ساخته شده
            void *resolved[4] = {0};
            int n = 0;
            for (; e->deps[n] != NULL && n < 4; n++)          // اول وابستگی‌ها
                resolved[n] = container_resolve(c, e->deps[n]);
            e->instance = e->factory(resolved, n);            // حالا خودِ سرویس
            return e->instance;
        }
    }
    return NULL;   // سرویس ثبت نشده
}

int main(void) {
    Container c = {0};

    // بایند کردن سرویس‌ها (مثل Service Provider #18):
    container_bind(&c, "logger", make_logger, NULL, 0);
    const char *deps[] = {"logger", NULL};
    container_bind(&c, "user_repo", make_user_repo, deps, 1);

    // resolve — اولین بار می‌سازد، دفعه‌ی بعد همان را می‌دهد (singleton):
    UserRepository *repo = container_resolve(&c, "user_repo");
    if (repo == NULL || repo->logger == NULL) { printf("خطای ساخت سرویس\n"); return 1; }
    repo->logger->count++;                      // استفاده از سرویس تزریق‌شده
    snprintf(repo->names[repo->count++], 16, "sara");
    repo->logger->count++;
    snprintf(repo->names[repo->count++], 16, "amin");

    UserRepository *same = container_resolve(&c, "user_repo");
    printf("آیا singleton است؟ %s (هر دو = %p)\n",
           same == repo ? "بله" : "نه", (void *)repo);

    Logger *lg = container_resolve(&c, "logger");
    printf("همان Logger از راه دیگری: %p (تزریق شده در repo: %p)\n",
           (void *)lg, (void *)repo->logger);

    printf("کاربران (%d) و %d لاگ:\n", repo->count, lg->count);
    for (int i = 0; i < repo->count; i++) printf("  - %s\n", repo->names[i]);

    void *missing = container_resolve(&c, "cache");
    printf("resolve سرویس ثبت‌نشده → %s\n", missing == NULL ? "NULL (خطای صحیح)" : "؟!");

    free(repo); free(lg);
    return 0;
}
