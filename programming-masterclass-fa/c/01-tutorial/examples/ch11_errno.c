/* فصل ۱۱ — errno و خطاهای syscall
 * کامپایل: gcc -Wall -Wextra -g ch11_errno.c -o ch11c && ./ch11c
 */
#include <stdio.h>
#include <string.h>
#include <errno.h>
#include <fcntl.h>
#include <unistd.h>

int main(void)
{
    printf("== الگوی استاندارد: برگشت -1/NULL + errno ==\n");

    /* خطای فایل ناموجود */
    int fd = open("/definitely/not/here", O_RDONLY);
    if (fd == -1) {
        int saved = errno;                 /* بلافاصله ذخیره کنید — بعد از printf معتبر نیست */
        printf("open failed: errno=%d (%s)\n", saved, strerror(saved));
        perror("open");                    /* same output, shorter form */
    }
    (void)fd;

    /* دسترسی: تلاش برای نوشتن در مسیر فقط‌خواندنی سیستم */
    fd = open("/proc/version", O_WRONLY);
    if (fd == -1)
        printf("open(w) failed: errno=%d (%s) — EACCES=%d\n\n",
               errno, strerror(errno), EACCES);

    printf("== errno فقط بعد از شکست معتبر است ==\n");
    errno = 0;
    ssize_t n = write(STDOUT_FILENO, "hello via raw syscall\n", 22);
    printf("write returned %zd, errno now=%d (reset manually before use)\n\n",
           n, errno);

    printf("== کدهای پرکاربرد ==\n");
    struct { int code; const char *name; } codes[] = {
        {ENOENT, "ENOENT"}, {EACCES, "EACCES"}, {ENOMEM, "ENOMEM"},
        {EINVAL, "EINVAL"}, {EINTR, "EINTR"},   {EAGAIN, "EAGAIN"},
    };
    for (size_t i = 0; i < sizeof codes / sizeof codes[0]; i++)
        printf("%-8s = %2d  %s\n", codes[i].name, codes[i].code,
               strerror(codes[i].code));

    printf("\n== strace: رفیق دیباگ syscall ==\n");
    printf("strace ./ch11c 2>&1 | grep open   → see the failing open calls live\n");
    return 0;
}
