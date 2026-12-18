// درس ۱۵: Function Pointer — پایه‌ی callback و «شی‌گرایی دستی» در C
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_15 examples/15_function_pointers.c && /tmp/ex_15
//
// تابع هم «آدرس» دارد! اشاره‌گر به تابع یعنی: تابعی را در متغیر/آرایه/struct نگه داریم
// و «در زمان اجرا» تصمیم بگیریم کدام را صدا بزنیم. این دقیقاً همان callback است و
// ستون فقرات Router / Middleware / Event در پروژه‌ی پایانی.

#include <stdio.h>

// امضای تابع: int (int, int)
typedef int (*BinOp)(int, int);     // typedef امضا را خواناتر می‌کند

int op_add(int a, int b) { return a + b; }
int op_mul(int a, int b) { return a * b; }
int op_max(int a, int b) { return a > b ? a : b; }

// callback ساده: تابعی که «تابع» می‌گیرد
void apply(const char *label, BinOp op, int x, int y) {
    printf("%s(%d, %d) = %d\n", label, x, y, op(x, y));   // فراخوانی از راه اشاره‌گر
}

// callback با context (void* = اشاره‌گر به هر چیزی)
int sum_with(const int *arr, int len, int (*transform)(int, void *), void *ctx) {
    int total = 0;
    for (int i = 0; i < len; i++) total += transform(arr[i], ctx);
    return total;
}
int tf_identity(int v, void *ctx) { (void)ctx; return v; }
int tf_adder(int v, void *ctx)   { return v + *(int *)ctx; }   // ctx = int*

// «کلاس دستی»: struct + function pointer = متد
typedef struct {
    int  base;
    BinOp combine;          // رفتار تزریق‌شده (استراتژی)
} Calculator;

int main(void) {
    // اشاره‌گر به تابع — بدون پرانتز، نام تابع = آدرس آن است:
    BinOp op = op_add;
    printf("op(3,4) = %d\n", op(3, 4));
    op = op_mul;
    printf("op(3,4) = %d\n", op(3, 4));

    // جدول توزیع (dispatch table): آرایه‌ی اشاره‌گرهای تابع — به‌جای switch!
    BinOp ops[3] = { op_add, op_mul, op_max };
    const char *names[3] = { "add", "mul", "max" };
    for (int i = 0; i < 3; i++)
        apply(names[i], ops[i], 12, 7);

    // qsort از stdlib هم comparator (function pointer) می‌گیرد — callback واقعی:
    int arr[6] = {42, 7, 19, 3, 88, 23};
    printf("قبل: ");
    for (int i = 0; i < 6; i++) printf("%d ", arr[i]);
    // مرتب‌سازی با comparator:
    for (int i = 0; i < 6; i++)
        for (int j = i + 1; j < 6; j++)
            if (ops[2](arr[i], arr[j]) == arr[j]) {   // reuse تابع max برای مقایسه
                int t = arr[i]; arr[i] = arr[j]; arr[j] = t;
            }
    printf("\nبعد (نزولی): ");
    for (int i = 0; i < 6; i++) printf("%d ", arr[i]);
    printf("\n");

    // callback با context:
    int data[4] = {1, 2, 3, 4};
    int bonus = 10;
    printf("مجموع با identity: %d\n", sum_with(data, 4, tf_identity, NULL));
    printf("مجموع با +10 برای هر عنصر: %d\n", sum_with(data, 4, tf_adder, &bonus));

    // struct + function pointer = شیء با «متد تزریقی»:
    Calculator c1 = { 100, op_add };
    Calculator c2 = { 100, op_mul };
    printf("c1.combine(100, 5) = %d\n", c1.combine(c1.base, 5));
    printf("c2.combine(100, 5) = %d\n", c2.combine(c2.base, 5));
    // رفتار یکسان، نتیجه متفاوت — بدون switch، بدون if. این همان پایه‌ی Router است.

    return 0;
}
