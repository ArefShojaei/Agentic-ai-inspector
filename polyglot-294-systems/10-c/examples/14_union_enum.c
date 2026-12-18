// درس ۱۴: union و enum — انواع ترکیبی و شمارشی
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_14 examples/14_union_enum.c && /tmp/ex_14

#include <stdio.h>

// enum: لیست ثابت‌های عددی با اسم — «وضعیت» و «نقش» را مدل می‌کند
enum Role   { ROLE_READER = 0, ROLE_AUTHOR = 1, ROLE_ADMIN = 2 };
enum Status { ST_DRAFT, ST_PUBLISHED, ST_ARCHIVED, ST_DELETED };  // خودکار 0,1,2,3

// نام‌های نقش برای چاپ (آرایه‌ی موازی):
static const char *role_names[] = {"reader", "author", "admin"};
static const char *status_names[] = {"draft", "published", "archived", "deleted"};

// typedef برای تمیزتر شدن کد:
typedef enum { SEV_INFO, SEV_WARN, SEV_ERROR } Severity;

// union: همه‌ی فیلدها «یک حافظه‌ی مشترک» را می‌سازند (به‌جای هم، نه بعد از هم)
typedef union {
    int   i;
    float f;
    char  bytes[4];
} RawValue;                     // sizeof = بزرگ‌ترین عضو (اینجا ۴)

int main(void) {
    // --- enum به‌عنوان وضعیت مدل (State) ---
    enum Status st = ST_DRAFT;
    printf("وضعیت شروع: %s (%d)\n", status_names[st], (int)st);
    st = ST_PUBLISHED;
    printf("بعد از انتشار: %s\n", status_names[st]);

    // switch روی enum — هر مقدار معنادار را باید مدیریت کنیم:
    enum Role r = ROLE_AUTHOR;
    switch (r) {
        case ROLE_READER: printf("reader: فقط خواندن\n"); break;
        case ROLE_AUTHOR: printf("author: می‌تواند بنویسد\n"); break;
        case ROLE_ADMIN:  printf("admin: دسترسی کامل\n"); break;
        default:          printf("نقش ناشناخته\n");
    }

    // enum در شرط‌ها (authorization دستی):
    enum Role current = ROLE_AUTHOR;
    if (current == ROLE_ADMIN || current == ROLE_AUTHOR)
        printf("اجازه‌ی نوشتن مقاله: بله\n");
    if (current >= ROLE_ADMIN)
        printf("اجازه‌ی مدیریت: خیر (admin نیست)\n");

    // --- union: یک حافظه، چند تعبیر ---
    RawValue v;
    v.i = 0x41424344;                  // مقدار عددی
    printf("به‌صورت int: %d (0x%08X)\n", v.i, v.i);
    printf("به‌صورت بایت‌ها: %02X %02X %02X %02X (little-endian)\n",
           (unsigned char)v.bytes[0], (unsigned char)v.bytes[1],
           (unsigned char)v.bytes[2], (unsigned char)v.bytes[3]);
    // نوشتن f هم می‌کند ولی i را خراب می‌کند — فقط یکی معتبر است!

    printf("sizeof(RawValue)=%zu , sizeof(struct معادل با ۳ فیلد) ≥ %zu\n",
           sizeof(RawValue), sizeof(int) + sizeof(float) + 4);

    // --- union tagged: الگوی «variant» در C (union + نوع‌دهانه) ---
    typedef struct {
        enum { KIND_INT, KIND_FLOAT, KIND_STR } kind;   // برچسب نوع
        union {
            int   iv;
            float fv;
            char  sv[16];
        } as;
    } Value;
    Value val;
    val.kind = KIND_FLOAT;
    val.as.fv = 3.14f;
    switch (val.kind) {
        case KIND_INT:   printf("int → %d\n", val.as.iv);   break;
        case KIND_FLOAT: printf("float → %.2f\n", val.as.fv); break;
        case KIND_STR:   printf("str → %s\n", val.as.sv);   break;
    }

    // Severity با typedef:
    Severity sev = SEV_WARN;
    printf("لاگ با شدت %d\n", (int)sev);
    (void)role_names; (void)sev;
    return 0;
}
