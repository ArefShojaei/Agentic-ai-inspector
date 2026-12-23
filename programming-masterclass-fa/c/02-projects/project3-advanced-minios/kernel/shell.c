/* shell.c — mini shell داخل Mini OS
 *
 * چون هیچ scheduler و sleep نداریم، ورودی با این الگو کار می‌کند:
 *   shell_run  → یک prompt چاپ می‌کند و با hlt منتظر interrupt می‌ماند
 *   shell_handle_key (از IRQ1) → کاراکتر را echo می‌کند؛ در Enter
 *                                 خط فرمان را اجرا می‌کند
 * این همان «event-driven» واقعیِ سیستم‌عامل هاست.
 */
#include "shell.h"
#include "vga.h"

#define CMD_MAX 72

static char  cmd[CMD_MAX + 1];
static size_t cmd_len;
static int   prompt_active;

static void prompt(void)
{
    vga_puts_color("mini-os> ", VGA_LIGHT_GREEN, VGA_BLACK);
    prompt_active = 1;
    cmd_len = 0;
    cmd[0] = '\0';
}

/* strcmp کوچک خودمان — libc نداریم */
static int streq(const char *a, const char *b)
{
    while (*a && *a == *b) { a++; b++; }
    return (int)((unsigned char)*a - (unsigned char)*b) == 0;
}

/* شمارش کلمه‌ها برای echo */
static void cmd_echo(const char *line)
{
    /* رد کردن "echo" و فاصله‌ها */
    const char *p = line;
    while (*p && *p != ' ') p++;
    while (*p == ' ') p++;
    vga_puts(p);
    vga_put('\n');
}

/* mem: نمایش چند آدرس مهم سیستم */
static void cmd_mem(void)
{
    vga_puts("memory map:\n");
    vga_puts("  kernel      "); vga_put_hex(0x10000); vga_put('\n');
    vga_puts("  kernel stack"); vga_put_hex(0x90000); vga_put('\n');
    vga_puts("  vga text    "); vga_put_hex(0xB8000); vga_put('\n');
    vga_puts("  idt         "); vga_put_hex(0x00000); vga_puts(" (see interrupts.c)\n");
    vga_puts("  usable RAM  up to "); vga_put_dec(640); vga_puts(" KB (QEMU default)\n");
}

static void cmd_help(void)
{
    vga_puts("commands:\n");
    vga_puts_color("  help", VGA_LIGHT_CYAN, VGA_BLACK); vga_puts("   this text\n");
    vga_puts_color("  echo", VGA_LIGHT_CYAN, VGA_BLACK); vga_puts("   echo <text>\n");
    vga_puts_color("  clear", VGA_LIGHT_CYAN, VGA_BLACK); vga_puts("  clear screen\n");
    vga_puts_color("  mem", VGA_LIGHT_CYAN, VGA_BLACK);  vga_puts("   memory map info\n");
    vga_puts_color("  uptime", VGA_LIGHT_CYAN, VGA_BLACK);
    vga_puts(" irq ticks since boot (PIT off → always 0 here)\n");
}

/* اجرای یک خط فرمان */
static void execute(const char *line)
{
    if (line[0] == '\0')
        return;                          /* خط خالی */
    if (streq(line, "help")) {
        cmd_help();
    } else if (streq(line, "clear")) {
        vga_clear();
    } else if (streq(line, "mem")) {
        cmd_mem();
    } else if (streq(line, "uptime")) {
        vga_put_dec(0);
        vga_put('\n');
    } else if (line[0] == 'e' && line[1] == 'c' && line[2] == 'h'
               && line[3] == 'o' && (line[4] == ' ' || line[4] == '\0')) {
        cmd_echo(line);
    } else {
        vga_puts_color("unknown command: ", VGA_LIGHT_RED, VGA_BLACK);
        vga_puts(line);
        vga_put('\n');
        vga_puts("(try 'help')\n");
    }
}

/* از keyboard IRQ صدا زده می‌شود */
void shell_handle_key(char c)
{
    if (!prompt_active)
        return;

    if (c == '\n') {
        vga_put('\n');
        prompt_active = 0;
        execute(cmd);
        prompt();
    } else if (c == '\b') {
        if (cmd_len > 0) {
            cmd_len--;
            cmd[cmd_len] = '\0';
            vga_put('\b');               /* vga خودش سلول را پاک می‌کند */
        }
    } else if (cmd_len < CMD_MAX) {
        cmd[cmd_len++] = c;
        cmd[cmd_len] = '\0';
        vga_put(c);                      /* echo */
    }
}

void shell_run(void)
{
    vga_puts("\n");
    prompt();

    /* حلقهٔ رویداد: hlt تا وقتی interrupt برسد؛ keyboard ادامه می‌دهد */
    while (1) {
        __asm__ volatile ("hlt");        /* wait for the next interrupt */
    }
}
