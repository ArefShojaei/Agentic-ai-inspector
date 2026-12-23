/* فصل ۱ — hello world با تحلیل
 * کامپایل: gcc -Wall -Wextra -g ch01_hello.c -o ch01 && ./ch01
 */
#include <stdio.h>   /* printf: declaration comes from this header */

/* main returns int — the exit status of the whole process.
   (void) means "takes no parameters" — stricter than empty (). */
int main(void)
{
    printf("Hello, C!\n");      /* \n flushes line-buffered stdout on a tty */
    fprintf(stderr, "This goes to stderr — unbuffered by default.\n");

    int status = 42;            /* C99: declare anywhere, not only at block top */
    printf("exit status will be %d (check with: echo $?)\n", status);
    return status;              /* non-zero → conventionally "failure/error" */
}
