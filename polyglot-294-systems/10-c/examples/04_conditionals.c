// درس ۴: شرط (if/else/switch)
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_04 examples/04_conditionals.c && /tmp/ex_04

#include <stdio.h>

// تابع کمکی: دسته‌بندی سن
const char *age_group(int age) {
    if (age < 13)      return "کودک";
    else if (age < 18) return "نوجوان";
    else if (age < 60) return "بزرگسال";
    else               return "کهنسال";
}

int main(void) {
    int scores[4] = {95, 72, 48, 100};

    for (int i = 0; i < 4; i++) {
        int s = scores[i];

        if (s >= 90)       printf("نمره %3d → A (عالی)\n", s);
        else if (s >= 70)  printf("نمره %3d → B (خوب)\n", s);
        else if (s >= 50)  printf("نمره %3d → C (قبول)\n", s);
        else               printf("نمره %3d → F (مردود)\n", s);
    }

    // نکته‌ی مهم C: هر عددِ غیرصفر «درست» است و صفر «نادرست»:
    int count = 3;
    if (count) printf("count غیر صفر است → شرط درست\n");

    // switch: برای مقایسه‌ی یک مقدار با حالت‌های ثابت
    // break نکنید، اجرا به case بعدی «سرریز» (fall-through) می‌کند!
    int day = 6;
    switch (day) {
        case 6:
        case 7:  printf("روز %d = آخر هفته\n", day);  break;   // هر دو case یک مسیر
        default: printf("روز %d = روز کاری\n", day);  break;
    }

    // switch روی کاراکترها هم رایج است:
    char op = '*';
    switch (op) {
        case '+': printf("جمع\n"); break;
        case '*': printf("ضرب\n"); break;
        default:  printf("عملگر ناشناخته\n");
    }

    // ترکیب شرط‌ها:
    int age = 30;
    if (age >= 18 && age < 60) printf("گروه: %s\n", age_group(age));

    // ternary به‌عنوان شرطِ کوتاه:
    int temp = 37;
    printf("هوا %s است\n", (temp > 35) ? "داغ" : "معمولی");

    return 0;
}
