// درس ۲۱: الگوی Middleware در C — زنجیره‌ی function pointer ها (Middleware #5)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_21 examples/21_middleware.c && /tmp/ex_21
//
// Middleware یعنی تابعی که «قبل و بعد» از هندلر اصلی اجرا می‌شود؛ می‌تواند درخواست را
// تغییر دهد، پاسخ را دستکاری کند یا کلاً جنجیره را قطع کند (مثل auth که 401 می‌دهد).
// در C چون closure نداریم، زنجیره را با «جدول» می‌سازیم: هر middleware یک index دارد
// و برای ادامه، تابع پیپ‌لاین را با index+1 صدا می‌زند. (پروژه‌ی پایانی همین را کامل می‌کند.)

#include <stdio.h>
#include <string.h>

typedef struct {
    char token[32];
    char body[64];
    int  status;
    char trace[160];          // ردِ عبور برای نمایش ترتیب اجرا
} Ctx;                        // درخواست + پاسخ در یک struct

typedef struct Pipeline Pipeline;
typedef void (*Middleware)(Ctx *ctx, const Pipeline *pipe, int next);

struct Pipeline {
    Middleware  layers[8];
    int         count;
    // تابع «ادامه»: لایه‌ی بعدی یا هندلر نهایی
    void (*proceed)(const Pipeline *pipe, int next, Ctx *ctx);
};

// هندلر نهایی — انتهای زنجیره:
static void endpoint(Ctx *ctx) {
    strcat(ctx->trace, " → endpoint");
    ctx->status = 200;
    snprintf(ctx->body, sizeof(ctx->body), "{\"ok\": true}");
}

static void pipeline_proceed(const Pipeline *pipe, int next, Ctx *ctx) {
    if (next >= pipe->count) { endpoint(ctx); return; }   // تمام شد → هندلر اصلی
    pipe->layers[next](ctx, pipe, next + 1);              // اجرای لایه‌ی بعدی
}

// ---- Middleware ۱: Logger (اول زنجیره) ----
static void mw_logger(Ctx *ctx, const Pipeline *pipe, int next) {
    strcat(ctx->trace, "logger");
    pipeline_proceed(pipe, next, ctx);                    // ادامه
    printf("  [logger] وضعیت نهایی: %d\n", ctx->status);  // کارِ «بعد از» هندلر
}

// ---- Middleware ۲: Auth — می‌تواند زنجیره را قطع کند! ----
static void mw_auth(Ctx *ctx, const Pipeline *pipe, int next) {
    strcat(ctx->trace, " → auth");
    if (strlen(ctx->token) == 0) {
        strcat(ctx->trace, " [متوقف شد]");
        ctx->status = 401;                                // قطع زنجیره
        snprintf(ctx->body, sizeof(ctx->body), "{\"error\": \"unauthorized\"}");
        return;                                           // proceed صدا زده نمی‌شود
    }
    pipeline_proceed(pipe, next, ctx);
}

// ---- Middleware ۳: Header — قبل و بعد از ادامه کار می‌کند ----
static void mw_header(Ctx *ctx, const Pipeline *pipe, int next) {
    strcat(ctx->trace, " → header");
    pipeline_proceed(pipe, next, ctx);
    strcat(ctx->trace, " (+header در پاسخ)");
}

// اجرای کل زنجیره:
static void pipeline_run(const Pipeline *pipe, Ctx *ctx) {
    pipeline_proceed(pipe, 0, ctx);
}

int main(void) {
    Pipeline pipe = {
        .layers  = { mw_logger, mw_auth, mw_header },
        .count   = 3,
        .proceed = pipeline_proceed,
    };

    printf("ترتیب زنجیره: logger → auth → header → endpoint\n\n");

    // سناریو ۱: با توکن — زنجیره کامل تا endpoint می‌رود:
    Ctx ok = {0};
    snprintf(ok.token, sizeof(ok.token), "tok_123");
    pipeline_run(&pipe, &ok);
    printf("سناریوی ۱: status=%d  body=%s\n  trace: %s\n\n", ok.status, ok.body, ok.trace);

    // سناریو ۲: بدون توکن — auth زنجیره را قطع می‌کند و endpoint اجرا نمی‌شود:
    Ctx anon = {0};
    pipeline_run(&pipe, &anon);
    printf("سناریوی ۲: status=%d  body=%s\n  trace: %s\n", anon.status, anon.body, anon.trace);

    return 0;
}
