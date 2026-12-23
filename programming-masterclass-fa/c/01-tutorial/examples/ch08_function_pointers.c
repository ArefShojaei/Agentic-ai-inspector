/* فصل ۸ — function pointer ها: qsort، dispatch table، opaque struct
 * کامپایل: gcc -Wall -Wextra -g ch08_function_pointers.c -o ch08b && ./ch08b
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>

/* ---- callback های qsort: امضای استاندارد ---- */
static int cmp_int_asc(const void *a, const void *b)
{
    int x = *(const int *)a, y = *(const int *)b;
    return (x > y) - (x < y);             /* branchless, overflow-safe */
}

static int cmp_int_desc(const void *a, const void *b)
{
    return cmp_int_asc(b, a);             /* reuse by swapping args */
}

/* ---- typedef برای خوانایی ---- */
typedef int (*cmp_fn)(const void *, const void *);

/* ---- dispatch table: «جدول مجازی» ساختن با C ---- */
typedef struct command {
    const char *name;
    const char *help;
    int (*run)(void);                     /* function pointer field */
} command_t;

static int cmd_help(void)  { puts("commands: help, version, joke"); return 0; }
static int cmd_version(void) { puts("demo v1.0 (function pointers)"); return 0; }
static int cmd_joke(void)  { puts("A SQL query walks into a bar, approaches two tables and asks: 'may I join you?'"); return 0; }

static const command_t commands[] = {
    {"help",    "show this text", cmd_help},
    {"version", "show version",   cmd_version},
    {"joke",    "tell a joke",    cmd_joke},
};

/* ---- opaque struct (PIMPL در C): struct در .h فقط نام دارد ---- */
typedef struct counter counter_t;         /* definition hidden from users */

static struct counter {                   /* would live in counter.c */
    int n;
} the_counter = {0};

static void counter_bump(void) { the_counter.n++; }
static int  counter_get(void)  { return the_counter.n; }

int main(void)
{
    printf("== qsort با comparator های متفاوت (پلی‌مورفیسم C) ==\n");
    int a[] = {42, 7, 19, 3, 88, 1};
    size_t n = sizeof a / sizeof a[0];

    qsort(a, n, sizeof a[0], cmp_int_asc);
    printf("asc : ");
    for (size_t i = 0; i < n; i++) printf("%d ", a[i]);
    printf("\n");

    qsort(a, n, sizeof a[0], cmp_int_desc);
    printf("desc: ");
    for (size_t i = 0; i < n; i++) printf("%d ", a[i]);
    printf("\n\n");

    printf("== pointer به تابع، به‌عنوان متغیر/آرگومان ==\n");
    cmp_fn f = cmp_int_asc;               /* typedef'd function pointer */
    int x = 5, y = 9;
    printf("cmp(5,9) = %d\n\n", f(&x, &y));

    printf("== dispatch table ==\n");
    const char *wanted = "joke";
    for (size_t i = 0; i < sizeof commands / sizeof commands[0]; i++) {
        if (strcmp(commands[i].name, wanted) == 0) {
            printf("running '%s': ", wanted);
            commands[i].run();
        }
    }
    printf("\n");

    printf("== opaque handle ==\n");
    counter_bump(); counter_bump(); counter_bump();
    printf("counter_get() = %d — user never sees the struct fields\n",
           counter_get());
    return 0;
}
