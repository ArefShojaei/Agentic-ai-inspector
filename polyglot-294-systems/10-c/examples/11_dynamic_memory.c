// درس ۱۱: حافظه‌ی داینامیک — malloc / calloc / realloc / free (درس مفصل)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_11 examples/11_dynamic_memory.c && /tmp/ex_11
//
// آرایه‌های معمولی اندازه‌شان هنگام کامپایل ثابت است. malloc اندازه را «هنگام اجرا»
// از heap می‌گیرد و شما مسئول آزاد کردنش با free هستید.
// قوانین طلایی:
//   ۱) هر malloc باید دقیقاً یک free داشته باشد.
//   ۲) خروجی malloc را چک کنید (NULL = حافظه تمام شده).
//   ۳) بعد از free اشاره‌گر را NULL کنید (dangling pointer).
//   ۴) از حافظه‌ی malloc شده بدون مقداردهی نخوانید (garbage).

#include <stdio.h>
#include <stdlib.h>   // malloc, calloc, realloc, free

int main(void) {
    // --- malloc: «بایت» می‌گیرد، محتوا را مقداردهی نمی‌کند ---
    int n = 7;
    int *scores = malloc((size_t)n * sizeof(int));   // ۷ عدد int
    if (scores == NULL) {                            // چک حافظه — همیشه!
        fprintf(stderr, "خطای تخصیص حافظه\n");
        return 1;
    }
    for (int i = 0; i < n; i++) scores[i] = (i + 1) * 10;
    printf("آرایه‌ی داینامیک: ");
    for (int i = 0; i < n; i++) printf("%d ", scores[i]);
    printf("\n");

    // --- calloc: مثل malloc ولی همه را صفر می‌کند ---
    int *zeros = calloc(n, sizeof(int));
    if (zeros == NULL) { free(scores); return 1; }
    printf("calloc[3]=%d (صفر شده)\n", zeros[3]);

    // --- realloc: بزرگ/کوچک کردن آرایه‌ی داینامیک ---
    // این پایه‌ی همه‌ی «آرایه‌های رشد‌پذیر» (vector/dynamic array) است — Repository پروژه همین را استفاده می‌کند.
    int capacity = n;
    scores = realloc(scores, (size_t)(capacity + 3) * sizeof(int));  // +۳ خانه
    if (scores == NULL) { free(zeros); return 1; }
    scores[7] = 80; scores[8] = 90; scores[9] = 100;
    printf("بعد از realloc: ");
    for (int i = 0; i < 10; i++) printf("%d ", scores[i]);
    printf("\n");

    // --- یک «لیست رشد‌پذیر» کوچک (dynamic array) — قلب پروژه‌ی پایانی ---
    int  len = 0;
    capacity = 2;
    int *list = malloc((size_t)capacity * sizeof(int));
    if (list == NULL) { free(scores); free(zeros); return 1; }
    for (int i = 1; i <= 6; i++) {
        if (len == capacity) {                    // جا تمام شد → دو برابر
            capacity *= 2;
            int *tmp = realloc(list, (size_t)capacity * sizeof(int));
            if (tmp == NULL) { free(list); free(scores); free(zeros); return 1; }
            list = tmp;
        }
        list[len++] = i * i;                      // 1 4 9 16 25 36
    }
    printf("لیست (len=%d, cap=%d): ", len, capacity);
    for (int i = 0; i < len; i++) printf("%d ", list[i]);
    printf("\n");

    // --- struct داینامیک (پیش‌نمایش درس ۱۲) ---
    typedef struct { int id; char name[16]; } Item;
    Item *item = malloc(sizeof(Item));
    if (item == NULL) { free(list); free(scores); free(zeros); return 1; }
    item->id = 1;                                   // دسترسی با فلش →
    snprintf(item->name, sizeof(item->name), "کالا");
    printf("Item: id=%d name=%s\n", item->id, item->name);

    // --- آزادسازی: به همان ترتیبی که گرفتید (معمولاً برعکسِ وابستگی) ---
    free(item);
    free(list);
    free(zeros);
    free(scores);
    item = NULL; list = NULL; zeros = NULL; scores = NULL;   // dangling pointer نماند
    printf("همه‌ی حافظه آزاد شد (بدون memory leak)\n");

    return 0;
}
