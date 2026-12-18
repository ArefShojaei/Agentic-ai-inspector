// درس ۱۲: struct و typedef — ساخت داده‌های ترکیبی
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_12 examples/12_structs.c && /tmp/ex_12
//
// struct = چسباندن چند نوع داده به هم تا «یک رکورد» بسازیم (مثل object در JS
// اما بدون متد). C از این به بعد همه‌ی مدل‌های پروژه (Request/Response/User/...)
// را با struct می‌سازد.

#include <stdio.h>
#include <string.h>

// typedef یعنی «اسم جدید برای نوع» — کد را تمیز می‌کند
typedef struct {
    int    id;
    char   title[64];
    double price;
    int    quantity;
} Product;

// struct تودرتو:
typedef struct {
    int  day;
    int  month;
    int  year;
} Date;

typedef struct {
    char   author[32];
    Date   published;      // struct داخل struct
    int    pages;
} Book;

// تابعی که struct «کپی» می‌شود (pass-by-value) — برای بزرگ‌ها pointer بهتر است:
double product_total(const Product *p) {     // const: فقط خواندن
    return p->price * p->quantity;           // p->x مخفف (*p).x است
}

int main(void) {
    // مقداردهی اولیه به ترتیب فیلدها:
    Product p1 = {1, "کتاب C", 120.0, 3};
    printf("id=%d title=%s price=%.1f qty=%d\n", p1.id, p1.title, p1.price, p1.quantity);

    // دسترسی نقطه‌ای و کپی:
    Product p2 = p1;                  // کل struct کپی می‌شود
    p2.id = 2;
    p2.quantity = 5;
    printf("p1.id=%d  p2.id=%d (کپی مستقل)\n", p1.id, p2.id);

    // struct تودرتو با «مقداردهی نام‌دار» (designated initializer — خواناتر):
    Book b = {.author = "K&R", .published = {.day = 1, .month = 1, .year = 1978}, .pages = 272};
    printf("کتاب %s — %d/%d/%d — %d صفحه\n",
           b.author, b.published.day, b.published.month, b.published.year, b.pages);

    // اشاره‌گر به struct → فلش (->) :
    Product *pp = &p2;
    pp->quantity = 7;
    printf("مجموع p2 = %.0f (از راه اشاره‌گر: %d عدد)\n", product_total(pp), pp->quantity);
    printf("(*pp).id هم همان pp->id است: %d\n", (*pp).id);

    // آرایه‌ای از structها — دقیقاً Repository پروژه:
    Product stock[3] = {
        {101, "صندلی", 850.0, 10},
        {102, "میز",   1500.0, 4},
        {103, "چراغ",  320.0, 25}
    };
    printf("\n%-5s %-10s %10s %6s\n", "ID", "نام", "قیمت", "تعداد");
    double grand = 0;
    for (int i = 0; i < 3; i++) {
        printf("%-5d %-10s %10.1f %6d\n", stock[i].id, stock[i].title, stock[i].price, stock[i].quantity);
        grand += product_total(&stock[i]);
    }
    printf("ارزش کل انبار: %.0f\n", grand);

    // تغییر فیلد رشته‌ای با snprintf (strcpy امن):
    snprintf(stock[2].title, sizeof(stock[2].title), "چراغ رومیزی");
    printf("نام تغییر‌یافته: %s\n", stock[2].title);

    // اندازه‌ی struct ممکن است به‌خاطر «alignment» بزرگ‌تر از جمع فیلدها باشد:
    printf("sizeof(Product)=%zu (باید >= جمع فیلدها)\n", sizeof(Product));
    (void)strcmp;   // string.h فقط برای اطمینان لینک شده
    return 0;
}
