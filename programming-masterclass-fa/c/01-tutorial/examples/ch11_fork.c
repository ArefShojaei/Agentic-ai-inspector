/* فصل ۱۱ — fork/exec/wait: مدل process یونیکس
 * کامپایل: gcc -Wall -Wextra -g ch11_fork.c -o ch11 && ./ch11
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>
#include <sys/wait.h>
#include <errno.h>

int main(void)
{
    printf("== fork: once called, returns twice ==\n");
    printf("parent pid=%d\n", getpid());

    pid_t pid = fork();
    if (pid == -1) {
        perror("fork");
        return 1;
    }

    if (pid == 0) {
        /* ---- child process: a near-identical copy (COW memory) ---- */
        printf("[child ] pid=%d, parent=%d\n", getpid(), getppid());
        printf("[child ] running 'ls -l /tmp' via execlp...\n");

        execlp("ls", "ls", "-l", "/tmp", (char *)NULL);
        /* exec فقط هنگام خطا برمی‌گردد؛ سطر بعدی یعنی شکست: */
        fprintf(stderr, "[child ] exec failed: %s\n", strerror(errno));
        _exit(127);                       /* 127 = "command not found" convention */
    }

    /* ---- parent ---- */
    printf("[parent] child pid=%d, waiting for it...\n", pid);

    int status = 0;
    if (waitpid(pid, &status, 0) == -1) { /* reaping — or zombie! */
        perror("waitpid");
        return 1;
    }
    if (WIFEXITED(status))
        printf("[parent] child exited with %d\n", WEXITSTATUS(status));
    else if (WIFSIGNALED(status))
        printf("[parent] child killed by signal %d\n", WTERMSIG(status));

    printf("\n== zombie demo (۲ ثانیه) ==\n");
    pid_t z = fork();
    if (z == 0)
        _exit(0);                          /* dies instantly, un-reaped */
    sleep(1);
    printf("for 1 more second the dead child is a zombie:\n");
    printf("  ps -o pid,stat,comm -p %d   → stat=Z\n", z);
    waitpid(z, &status, 0);
    printf("reaped — not a zombie anymore\n");
    return 0;
}
