// درس ۶: آرایه‌ها — یک‌بعدی و دوبعدی
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_06 examples/06_arrays.c && /tmp/ex_06

#include <stdio.h>

int main(void) {
    // آرایه = چند مقدار هم‌نوع پشت‌سرهم در حافظه. طول باید هنگام کامپایل معلوم باشد.
    int nums[5] = {10, 20, 30, 40, 50};   // مقداردهی اولیه
    int zeros[5] = {0};                    // همه‌ی خانه‌ها صفر می‌شوند

    printf("خانه‌ها با آرایه: ");
    for (int i = 0; i < 5; i++) printf("%d ", nums[i]);
    printf("\n");

    // نکته‌ی حیاتی: C مرز آرایه را چک نمی‌کند! nums[99] کامپایل می‌شود اما رفتار «تعریف‌نشده» است.
    int total = 0;
    for (int i = 0; i < 5; i++) total += nums[i];
    printf("میانگین: %.1f\n", total / 5.0);   // 5.0 تا تقسیم اعشاری شود

    // بزرگ‌ترین عنصر:
    int max = nums[0];
    for (int i = 1; i < 5; i++) if (nums[i] > max) max = nums[i];
    printf("بزرگ‌ترین: %d\n", max);

    // طول آرایه در همان scope قابل محاسبه است:
    printf("طول nums = %zu\n", sizeof(nums) / sizeof(nums[0]));

    // آرایه‌ی دوبعدی (ماتریس): ۳ سطر × ۴ ستون
    int grid[3][4] = {
        { 1,  2,  3,  4},
        { 5,  6,  7,  8},
        { 9, 10, 11, 12}
    };
    printf("ماتریس:\n");
    for (int r = 0; r < 3; r++) {
        for (int c = 0; c < 4; c++) printf("%3d ", grid[r][c]);
        printf("\n");
    }

    // جمع یک سطر:
    int row_sum = 0;
    for (int c = 0; c < 4; c++) row_sum += grid[1][c];
    printf("جمع سطر دوم: %d\n", row_sum);

    // جدول ضرب ۴×۴ به‌صورت runtime:
    int mul[4][4];
    for (int r = 0; r < 4; r++)
        for (int c = 0; c < 4; c++)
            mul[r][c] = (r + 1) * (c + 1);
    printf("ضرب: house[2][3] = %d\n", mul[2][3]);

    (void)zeros;   // صرفاً برای جلوگیری از هشدار unused
    return 0;
}
