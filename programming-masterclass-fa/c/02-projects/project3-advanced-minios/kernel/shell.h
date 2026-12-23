/* shell.h — mini shell داخل Mini OS */
#ifndef SHELL_H
#define SHELL_H

void shell_run(void);            /* حلقهٔ اصلی: prompt + wait for input */
void shell_handle_key(char c);   /* فراخوانی از keyboard IRQ handler */

#endif /* SHELL_H */
