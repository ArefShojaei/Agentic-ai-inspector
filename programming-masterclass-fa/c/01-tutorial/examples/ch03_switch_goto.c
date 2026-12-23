/* فصل ۳ — switch fall-through و الگوی goto-cleanup
 * کامپایل: gcc -Wall -Wextra -g ch03_switch_goto.c -o ch03b && ./ch03b
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>

/* ---- fall-through عمدی: باید با کامنت صریح مشخص شود ---- */
static int digit_class(int c)
{
    switch (c) {
    case '0':
        return 2;                /* zero: special (returns — no fall-through) */
    case '1': case '2': case '3':
    case '4': case '5': case '6':
    case '7': case '8': case '9':
        return 1;                /* nonzero digit */
    default:
        return 0;
    }
}

/* ---- الگوی goto-cleanup: تابع با چند منبع (فایل + حافظه) ----
 * مسیر خطا یک‌جا جمع می‌شود؛ نسخهٔ if-های تو در توی این تابع خیلی زشت‌تر بود. */
static int read_config(const char *path, char **out)
{
    FILE *f = NULL;
    char *buf = NULL;
    int rc = -1;

    f = fopen(path, "r");
    if (!f) {
        perror("fopen");
        goto out;                /* single exit point — C idiom */
    }
    buf = malloc(512);
    if (!buf)
        goto out;
    if (!fgets(buf, 512, f))
        goto out;
    if (buf[strlen(buf) - 1] == '\n')
        buf[strlen(buf) - 1] = '\0';
    rc = 0;
    *out = buf;
    buf = NULL;                  /* ownership transferred to caller */
out:
    free(buf);                   /* NULL-safe: free(NULL) is a no-op */
    if (f)
        fclose(f);
    return rc;
}

int main(void)
{
    printf("== fall-through demo (no real fall-through here, but note labels) ==\n");
    for (const char *s = "a4x0"; *s; s++)
        printf("'%c' class=%d\n", *s, digit_class(*s));

    printf("\n== goto-cleanup demo ==\n");
    char *cfg = NULL;
    if (read_config("/etc/hostname", &cfg) == 0) {
        printf("hostname: %s\n", cfg);
        free(cfg);
    } else {
        printf("read_config failed (expected on some systems)\n");
    }

    printf("\n== goto backward is the BAD pattern — never do this ==\n");
    int count = 0;
retry:                            /* anti-pattern, shown only for teaching */
    count++;
    if (count < 3)
        goto retry;
    printf("retried %d times (a loop is always cleaner)\n", count);
    return 0;
}
