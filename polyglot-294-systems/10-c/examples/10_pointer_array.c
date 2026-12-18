// درس ۱۰: رابطه‌ی اشاره‌گر و آرایه — pointer arithmetic
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_10 examples/10_pointer_array.c && /tmp/ex_10

#include <stdio.h>

// نکته‌ی طلایی: «نام آرایه» در اکثر عبارات به «آدرس خانه‌ی اول» تبدیل می‌شود.
// یعنی arr ≡ &arr[0]. به همین دلیل آرایه‌ها به تابع «کپی» نمی‌شوند، فقط آدرس می‌رود.

int sum(int *arr, int len) {      // int arr[] و int* arr اینجا یکی هستند
    int total = 0;
    for (int i = 0; i < len; i++) total += arr[i];  // با اندیس
    return total;
}

int sum_ptr(const int *start, const int *end) {    // با محدوده‌ی اشاره‌گر
    int total = 0;
    for (const int *p = start; p != end; p++)       // p++ یعنی «خانه‌ی بعدی»
        total += *p;
    return total;
}

int main(void) {
    int arr[6] = {5, 10, 15, 20, 25, 30};

    // این دو خط یکی‌اند:
    printf("arr        = %p\n", (void *)arr);
    printf("&arr[0]    = %p\n", (void *)&arr[0]);

    // pointer arithmetic: p+1 یعنی «آدرس + sizeof(int) بایت»
    int *p = arr;
    printf("*p=%d , *(p+2)=%d , p[3]=%d\n", *p, *(p + 2), p[3]);  // p[3] = *(p+3)

    // عبور از آرایه با اشاره‌گر (بدون اندیس):
    printf("با اشاره‌گر: ");
    for (int *q = arr; q < arr + 6; q++) printf("%d ", *q);
    printf("\n");

    // آرایه به تابع «decay» می‌شود؛ طول را جدا بفرستید:
    printf("sum = %d\n", sum(arr, 6));
    printf("sum_ptr (از خانه‌ی ۲ تا ۵) = %d\n", sum_ptr(arr + 2, arr + 6));

    // تفاوت اشاره‌گرها = تعداد «خانه» بین آن‌ها (نه بایت):
    printf("فاصله(arr+5 , arr) = %td خانه\n", (arr + 5) - arr);

    // آرایه‌ی دوبعدی به تابع: تعداد ستون‌ها باید معلوم باشد:
    int grid[2][3] = {{1, 2, 3}, {4, 5, 6}};
    int rowtotal = 0;
    for (int c = 0; c < 3; c++) rowtotal += grid[1][c];   // grid[1] = آرایه‌ی ۳تایی
    printf("جمع سطر دوم = %d\n", rowtotal);

    // رشته هم آرایه‌ی char است؛ پیمایش با اشاره‌گر:
    const char *name = "CMS";
    printf("حروف: ");
    for (const char *cp = name; *cp != '\0'; cp++) printf("%c ", *cp);
    printf("\n");

    // const-pointer ها: ترتیب const مهم است —
    const int *p1;        // محتوا فقط‌خواندنی، اشاره‌گر قابل جابجایی
    int *const p2 = arr;  // اشاره‌گر ثابت، محتوا قابل تغییر
    int const *p3;        // همان حالت اول است
    (void)p1; (void)p3;
    *p2 = 99;             // مجاز
    printf("arr[0] بعد از *p2=99 → %d\n", arr[0]);

    return 0;
}
