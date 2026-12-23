/* فصل ۵ — رشته‌های C-style، <string.h> و تله‌های امنیتی
 * کامپایل: gcc -Wall -Wextra -g ch05_strings.c -o ch05b && ./ch05b
 */
#include <stdio.h>
#include <string.h>

int main(void)
{
    printf("== رشته = آرایهٔ char که با NUL تمام می‌شود ==\n");
    char s[] = "hello";                  /* 6 bytes: 'h','e','l','l','o','\0' */
    printf("sizeof(s)=%zu, strlen(s)=%zu\n\n", sizeof s, strlen(s));

    printf("== literal ها فقط‌خواندنی‌اند ==\n");
    const char *lit = "hello";           /* points into .rodata */
    printf("sizeof(lit)=%zu (pointer!), strlen=%zu\n\n", sizeof lit, strlen(lit));

    printf("== strcmp: خروجی ۰ یعنی برابر! ==\n");
    printf("strcmp(\"abc\",\"abc\") = %d → equal\n", strcmp("abc", "abc"));
    printf("strcmp(\"abc\",\"abd\") = %d → a<b\n", strcmp("abc", "abd"));
    printf("strcmp(\"b\",\"a\")      = %d → a<b\n\n", strcmp("b", "a"));

    printf("== کپی امن با snprintf (جانشین strcpy) ==\n");
    char dst[8];
    int written = snprintf(dst, sizeof dst, "%s!", "hello");   /* bounded */
    printf("dst=\"%s\" (wanted %d chars — truncated to fit)\n\n", dst, written);

    printf("== تلهٔ strncpy: NUL نمی‌گذارد اگر پر شد ==\n");
    char d2[4];
    strncpy(d2, "abcdef", sizeof d2);    /* fills all 4 bytes, NO terminator! */
    /* d2 is NOT a string now — must terminate manually: */
    d2[sizeof d2 - 1] = '\0';
    printf("d2=\"%s\" (manually terminated)\n\n", d2);

    printf("== جست‌وجو و برش ==\n");
    const char *email = "ali.zare@example.com";
    const char *at = strchr(email, '@');
    if (at)
        printf("domain: %s (offset %td)\n", at + 1, at - email);
    const char *sub = strstr(email, "example");
    printf("strstr found at offset %td\n\n", sub ? sub - email : -1);

    printf("== UTF-8: strlen بایت می‌شمارد نه حرف ==\n");
    const char *fa = "سلام";
    printf("bytes=%zu, but only 4 characters\n", strlen(fa));
    printf("first byte of 'س' = 0x%02X (multi-byte lead)\n", (unsigned char)fa[0]);

    printf("\n== buffer overflow — نمایشی و کنترل‌شده ==\n");
    printf("char name[4]; strcpy(name,\"Alexander\") → stack smash → UB\n");
    printf("run with  gcc -fsanitize=address ...  to see it caught\n");
    return 0;
}
