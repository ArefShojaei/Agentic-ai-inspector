/* فصل ۳ — کنترل جریان: حلقه‌ها، switch، break/continue
 * کامپایل: gcc -Wall -Wextra -g ch03_control.c -o ch03 && ./ch03
 */
#include <stdio.h>
#include <stdbool.h>

/* enum + switch: dispatch کلاسیک */
enum op { OP_ADD, OP_SUB, OP_MUL, OP_DIV };

static double apply(enum op o, double a, double b)
{
    switch (o) {
    case OP_ADD: return a + b;
    case OP_SUB: return a - b;
    case OP_MUL: return a * b;
    case OP_DIV:
        if (b == 0) {
            fprintf(stderr, "divide by zero\n");
            return 0;
        }
        return a / b;
    default:                 /* همیشه default بگذارید — هر مقدار جدید enum را بگیرد */
        return 0;
    }
}

int main(void)
{
    /* ---- for با declaration داخل حلقه (C99) ---- */
    printf("== for ==\n");
    for (int i = 1; i <= 5; i++)
        printf("%d! = %d\n", i, i <= 1 ? 1 : i * (i - 1) * 1);

    /* ---- while با short-circuit شرط ---- */
    printf("\n== while: digit sum ==\n");
    unsigned long n = 9876543210UL;
    unsigned digitsum = 0;
    while (n > 0) {
        digitsum += n % 10;
        n /= 10;
    }
    printf("digit sum = %u\n", digitsum);

    /* ---- do-while: parse-until-fail idiom ---- */
    printf("\n== do-while: parse number ==\n");
    const char *text = "2025x";
    unsigned long value = 0;
    const char *p = text;
    bool parsed_any = false;
    do {
        if (*p >= '0' && *p <= '9') {
            value = value * 10 + (unsigned long)(*p - '0');
            parsed_any = true;
            p++;
        } else {
            break;
        }
    } while (1);
    printf("parsed %lu (digits seen: %s), stopped at '%c'\n",
           value, parsed_any ? "yes" : "no", *p);

    /* ---- break در حلقهٔ تو در تو با flag ---- */
    printf("\n== nested break ==\n");
    int target = 23;
    int found_i = -1, found_j = -1;
    for (int i = 0; i < 10 && found_i < 0; i++) {
        for (int j = 0; j < 10; j++) {
            if (i * j == target) {
                found_i = i;
                found_j = j;
                break;                    /* only exits inner loop */
            }
        }
    }
    printf("%d = %d*%d\n", target, found_i, found_j);

    /* ---- switch/enum ---- */
    printf("\n== switch on enum ==\n");
    printf("10 - 3 = %.1f\n", apply(OP_SUB, 10, 3));
    printf("10 / 0 = %.1f (handled)\n", apply(OP_DIV, 10, 0));

    /* ---- continue: فیلتر ---- */
    printf("\n== continue: odd numbers only ==\n");
    for (int i = 0; i < 10; i++) {
        if (i % 2 == 0)
            continue;              /* skip evens */
        printf("%d ", i);
    }
    printf("\n");
    return 0;
}
