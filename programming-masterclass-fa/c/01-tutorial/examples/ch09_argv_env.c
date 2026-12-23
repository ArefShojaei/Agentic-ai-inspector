/* فصل ۹ — argv و environment
 * کامپایل: gcc -Wall -Wextra -g ch09_argv_env.c -o ch09b && ./ch09b a b c
 * امتحان کنید:
 *   ./ch09b hello world
 *   LANG=C ./ch09b
 *   NAME=ali ./ch09b
 */
#include <stdio.h>
#include <stdlib.h>

int main(int argc, char *argv[], char *envp[])
{
    printf("== argv ==\n");
    printf("argc=%d\n", argc);
    for (int i = 0; i < argc; i++)
        printf("  argv[%d] = %s\n", i, argv[i]);
    printf("argv[argc] = %s  (guaranteed NULL sentinel)\n\n",
           argv[argc] ? "?" : "(null)");

    printf("== environment: دو راه ==\n");
    const char *home = getenv("HOME");
    printf("getenv(\"HOME\") = %s\n", home ? home : "(unset)");

    const char *want = "NAME";
    for (char **e = envp; *e; e++) {
        /* envp entries look like "KEY=VALUE" — find our key manually */
        const char *eq = 0;
        size_t klen = 0;
        for (const char *p = *e; *p; p++) {
            if (*p == '=') { eq = p; break; }
            klen++;
        }
        if (eq && klen == 4 && (*e)[0] == 'N' && (*e)[1] == 'A' &&
            (*e)[2] == 'M' && (*e)[3] == 'E')
            printf("envp found NAME=%s\n", eq + 1);
    }
    printf("(hint: run with  NAME=ali ./ch09b  to see it)\n\n");

    printf("== exit code ==\n");
    printf("this process will exit 0; run 'echo $?' right after\n");
    (void)want;
    return 0;
}
