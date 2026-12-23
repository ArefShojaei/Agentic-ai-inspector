/* فصل ۱۲ — defensive programming + یک Makefile کوچک نمونه برای این مجموعه
 * کامپایل: gcc -Wall -Wextra -g ch12_defensive.c -o ch12b && ./ch12b
 * با sanitizer: gcc -Wall -Wextra -g -fsanitize=address,undefined ch12_defensive.c -o ch12b_s
 */
#define _POSIX_C_SOURCE 200809L   /* برای ssize_t با -std=c11 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <errno.h>
#include <sys/types.h>

/* ورودی‌های مرزی را در ابتدای تابع چک کنید و fail fast کنید */
static ssize_t safe_read_line(FILE *f, char *buf, size_t cap)
{
    if (!f || !buf || cap == 0) {          /* argument validation first */
        errno = EINVAL;
        return -1;
    }
    if (!fgets(buf, (int)cap, f)) {
        if (ferror(f))
            return -1;                     /* real error */
        return 0;                          /* clean EOF */
    }
    size_t len = strlen(buf);
    if (len > 0 && buf[len - 1] == '\n')
        buf[--len] = '\0';
    return (ssize_t)len;
}

/* تابع با مسیر خطای واحد و cleanup کامل — قرارداد برگشتی مشخص */
static int parse_ints(const char *path, long *out, size_t cap, size_t *out_n)
{
    FILE *f = fopen(path, "r");
    if (!f)
        return -1;                         /* errno set by fopen */

    char line[128];
    size_t n = 0;
    int rc = 0;
    while (1) {
        ssize_t len = safe_read_line(f, line, sizeof line);
        if (len < 0) { rc = -1; goto out; }
        if (len == 0) break;               /* EOF */

        if (n == cap) { errno = EOVERFLOW; rc = -1; goto out; }

        char *end = NULL;
        errno = 0;
        long v = strtol(line, &end, 10);
        if (end == line || errno != 0) {   /* no conversion / overflow */
            fprintf(stderr, "bad line: '%s'\n", line);
            rc = -1;
            goto out;
        }
        out[n++] = v;
    }
out:
    fclose(f);
    if (rc == 0)
        *out_n = n;
    return rc;
}

int main(void)
{
    printf("== ساخت فایل تست در /tmp ==\n");
    const char *path = "/tmp/ch12_numbers.txt";
    FILE *f = fopen(path, "w");
    if (!f) { perror("fopen"); return 1; }
    fputs("10\n20\n30\n", f);
    fputs("not-a-number\n", f);            /* خط بد — باید گزارش و reject شود */
    fclose(f);

    long values[8];
    size_t n = 0;
    printf("parse (با خطا):\n");
    if (parse_ints(path, values, 8, &n) == 0)
        printf("parsed %zu numbers (unexpected!)\n", n);
    else
        printf("parse failed — همان‌طور که انتظار داشتیم: خطا گزارش شد\n");

    /* نسخهٔ تمیز: */
    f = fopen(path, "w");
    if (f) { fputs("10\n20\n30\n", f); fclose(f); }
    printf("\nparse (تمیز):\n");
    if (parse_ints(path, values, 8, &n) == 0) {
        long sum = 0;
        for (size_t i = 0; i < n; i++)
            sum += values[i];
        printf("parsed %zu numbers, sum=%ld\n", n, sum);
    }

    remove(path);

    printf("\n== چک‌لیست دفاعی (جمع‌بندی فصل ۱۲) ==\n");
    printf("□ validate args در ابتدای تابع\n");
    printf("□ بازگرداندن -1/NULL + errno\n");
    printf("□ cleanup واحد (goto idiom)\n");
    printf("□ کامپایل همیشه با -Wall -Wextra\n");
    printf("□ تست با valgrind یا -fsanitize=address\n");
    printf("□ هر allocation یک مالک مستند دارد\n");
    return 0;
}
