// درس ۲۲: الگوی Event Listener در C — آرایه‌ی function pointer ها (Event #11 / Observer #13)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_22 examples/22_event_listener.c && /tmp/ex_22
//
// سیستم رویداد: تابعی رویداد را «منتشر» می‌کند (dispatch) و هر تعداد «شنونده»
// (listener) که قبلاً ثبت شده، آن را دریافت می‌کند. ناشر خبر ندارد چه کسی گوش می‌دهد —
// این همان جداسازی مسئولیت است که فریم‌ورک‌ها را انعطاف‌پذیر می‌کند.

#include <stdio.h>
#include <string.h>

// داده‌ی رویداد: نوع + بار (payload به‌صورت رشته)
typedef struct {
    char type[32];
    char payload[64];
} Event;

typedef struct {
    char name[16];            // شنونده برای ردگیری
    void (*fn)(const Event *); // function pointer — رفتار شنونده
} Listener;

typedef struct {
    char     type[32];        // روی چه رویدادی گوش می‌دهد
    Listener listeners[8];
    int      count;
} EventChannel;

typedef struct {
    EventChannel channels[8];
    int          count;
} EventEmitter;

// ثبت شنونده:
static void emitter_on(EventEmitter *em, const char *type, const char *name, void (*fn)(const Event *)) {
    EventChannel *ch = NULL;
    for (int i = 0; i < em->count; i++)               // کانال موجود؟
        if (strcmp(em->channels[i].type, type) == 0) { ch = &em->channels[i]; break; }
    if (ch == NULL && em->count < 8) {                // کانال جدید
        ch = &em->channels[em->count++];
        snprintf(ch->type, sizeof(ch->type), "%s", type);
    }
    if (ch != NULL && ch->count < 8) {
        snprintf(ch->listeners[ch->count].name, 16, "%s", name);
        ch->listeners[ch->count].fn = fn;
        ch->count++;
    }
}

// انتشار رویداد به همه‌ی شنونده‌های همان نوع:
static void emitter_emit(EventEmitter *em, const char *type, const char *payload) {
    Event ev;
    snprintf(ev.type, sizeof(ev.type), "%s", type);
    snprintf(ev.payload, sizeof(ev.payload), "%s", payload);
    printf("  ↪ emit \"%s\" payload=%s\n", type, payload);
    for (int i = 0; i < em->count; i++) {
        if (strcmp(em->channels[i].type, type) != 0) continue;
        for (int j = 0; j < em->channels[i].count; j++)
            em->channels[i].listeners[j].fn(&ev);   // ← فراخوانی function pointer
    }
}

// ---- شنونده‌ها (هر کدام یک رفتار مستقل) ----
static void send_welcome_email(const Event *ev) {
    printf("    [email] خوش‌آمد برای \"%s\"\n", ev->payload);
}
static void audit_log(const Event *ev) {
    printf("    [audit] رویداد %s ثبت شد\n", ev->type);
}
static void increment_stats(const Event *ev) {
    (void)ev;
    printf("    [stats] شمارنده‌ی کاربران +۱ شد\n");
}
static void notify_followers(const Event *ev) {
    printf("    [notify] دنبال‌کنندگان از «%s» باخبر شدند\n", ev->payload);
}
static void cache_invalidate(const Event *ev) {
    (void)ev;
    printf("    [cache] کش مقاله‌ها نامعتبر شد\n");
}

int main(void) {
    EventEmitter em = {0};

    // ثبت شنونده‌ها — ناشر خبر ندارد بعداً چه می‌شود:
    emitter_on(&em, "user.registered", "email",  send_welcome_email);
    emitter_on(&em, "user.registered", "audit",  audit_log);
    emitter_on(&em, "user.registered", "stats",  increment_stats);
    emitter_on(&em, "article.published", "notify", notify_followers);
    emitter_on(&em, "article.published", "cache",  cache_invalidate);
    emitter_on(&em, "article.published", "audit",  audit_log);

    printf("رویداد ۱:\n");
    emitter_emit(&em, "user.registered", "sara");
    printf("رویداد ۲:\n");
    emitter_emit(&em, "article.published", "آموزش C");
    printf("رویداد ۳ (بدون شنونده):\n");
    emitter_emit(&em, "unknown.event", "…");

    // نکته: افزودن رفتار جدید = فقط یک emitter_on دیگر؛ کد ناشر دست‌نخورده می‌ماند.
    return 0;
}
