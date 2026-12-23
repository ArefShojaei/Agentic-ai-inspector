/* فصل ۱۱ — signals: sigaction، async-signal-safe، shutdown تمیز
 * کامپایل: gcc -Wall -Wextra -g ch11_signals.c -o ch11b && ./ch11b
 * حین اجرا Ctrl+Z بزنید و برگردید، یا از ترمینال دیگر:
 *   kill -USR1 <pid>
 *   kill -TERM <pid>     (خروج تمیز)
 *   kill -KILL <pid>     (غیرقابل گرفتن!)
 */
#define _POSIX_C_SOURCE 200809L   /* feature test macro: لازم برای sigaction با -std=c11 */
#include <stdio.h>
#include <signal.h>
#include <unistd.h>

/* volatile: کامپایلر اجازه ندارد آن را در register کش کند
 * sig_atomic_t: خواندن/نوشتن در presence signal atomic است */
static volatile sig_atomic_t g_stop = 0;
static volatile sig_atomic_t g_usr1 = 0;

static void handler(int sig)
{
    /* قانون: handler فقط کار async-signal-safe انجام دهد — printf ممنوع! */
    if (sig == SIGUSR1)
        g_usr1 = 1;
    else if (sig == SIGINT || sig == SIGTERM)
        g_stop = 1;
}

int main(void)
{
    struct sigaction sa;
    sa.sa_handler = handler;
    sigemptyset(&sa.sa_mask);
    sa.sa_flags = 0;                       /* no SA_RESTART: we want pause() to wake */

    sigaction(SIGINT, &sa, NULL);          /* Ctrl+C */
    sigaction(SIGTERM, &sa, NULL);         /* kill default */
    sigaction(SIGUSR1, &sa, NULL);         /* custom ping */
    signal(SIGPIPE, SIG_IGN);              /* classic: sockets must ignore SIGPIPE */

    printf("pid=%d — waiting for signals (Ctrl+C to stop)\n", getpid());

    size_t ticks = 0, pings = 0;
    while (!g_stop) {
        pause();                           /* sleep until any signal arrives */
        if (g_usr1) {
            g_usr1 = 0;
            pings++;
            printf("got SIGUSR1 (#%zu)\n", pings);
        }
        ticks++;
    }
    printf("clean shutdown after %zu wake-ups, %zu pings — goodbye\n",
           ticks, pings);
    return 0;
}
