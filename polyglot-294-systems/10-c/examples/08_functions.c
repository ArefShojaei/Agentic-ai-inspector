// درس ۸: توابع — prototype، پارامتر، return، تقسیم کد به قطعات
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_08 examples/08_functions.c && /tmp/ex_08

#include <stdio.h>

// «prototype» یا اعلان تابع: امضا را از قبل به کامپایلر می‌گوییم.
// C از بالا به پایین می‌خواند؛ بدون prototype، فراخوانیِ تابعِ پایین‌تر خطا/هشدار می‌دهد.
int  add(int a, int b);                       // دو پارامتر، خروجی int
double average(const int *arr, int len);      // ورودیِ فقط‌خواندنی (const pointer)
long factorial(int n);                        // بازگشتی
void swap(int *a, int *b);                    // خروجی ندارد ولی «ارجاع» می‌گیرد (درس ۱۰)
static int helper_square(int x);               // static = فقط داخل همین فایل دیده می‌شود
void divmod(int dividend, int divisor, int *q, int *r);  // دو خروجی از راه اشاره‌گر

int main(void) {
    printf("add(3, 4) = %d\n", add(3, 4));

    int nums[5] = {2, 4, 6, 8, 10};
    printf("average = %.2f\n", average(nums, 5));

    printf("5! = %ld\n", factorial(5));

    // C «pass-by-value» است: مقدار کپی می‌شود. برای تغییر واقعی، آدرس می‌دهیم:
    int x = 10, y = 20;
    printf("قبل از swap: x=%d y=%d\n", x, y);
    swap(&x, &y);                             // آدرس متغیرها را می‌فرستیم
    printf("بعد از swap:  x=%d y=%d\n", x, y);

    printf("helper_square(7) = %d\n", helper_square(7));

    // یک تابع فقط «یک» مقدار برمی‌گرداند؛ برای چند خروجی از pointer استفاده می‌کنیم:
    int quotient = 0, remainder = 0;
    divmod(47, 5, &quotient, &remainder);      // دو خروجی از راه اشاره‌گر
    printf("47 = %d×5 + %d\n", quotient, remainder);

    return 0;
}

// --- تعریف‌ها (implementation) ---

int add(int a, int b) {
    return a + b;
}

double average(const int *arr, int len) {
    int total = 0;
    for (int i = 0; i < len; i++) total += arr[i];
    return len > 0 ? (double)total / len : 0.0;
}

long factorial(int n) {           // تابع بازگشتی: تابع خودش را صدا می‌زند
    if (n <= 1) return 1;         // شرط توقف — بدون آن stack overflow می‌کنیم!
    return n * factorial(n - 1);
}

void swap(int *a, int *b) {      // با آدرس، مقدار اصلی تغییر می‌کند
    int tmp = *a;
    *a = *b;
    *b = tmp;
}

static int helper_square(int x) { // static: بیرون فایل مخفی است — encapsulation دستی
    return x * x;
}

void divmod(int dividend, int divisor, int *q, int *r) {
    if (divisor == 0) { *q = 0; *r = dividend; return; }   // محافظ در برابر صفر
    *q = dividend / divisor;
    *r = dividend % divisor;
}
