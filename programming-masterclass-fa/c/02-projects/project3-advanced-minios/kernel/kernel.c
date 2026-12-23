/* kernel.c — نقطهٔ ورود Mini OS (kmain)
 *
 * bootloader بعد از ورود به protected mode این تابع را در 0x10000
 * صدا می‌زند. ما اینجا در freestanding environment هستیم:
 * بدون libc، بدون runtime — هر ابزار لازم باید خودمان باشد.
 */
#include "vga.h"
#include "interrupts.h"
#include "shell.h"

/* نمادهای linker — بازهٔ .bss (کرنل بارگذاری‌شده آن را صفر نمی‌کند!) */
extern uint32_t __bss_start[], __bss_end[];

void kmain(void)
{
    /* در bare metal هیچ CRT0 نداریم: .bss را خودمان صفر می‌کنیم
       (bootloader فقط فایل binary را کپی می‌کند؛ بیت‌های .bss در RAM
       زباله‌اند — این دقیقاً همان کاری است که crt0 در برنامه‌های عادی می‌کند) */
    for (uint32_t *p = __bss_start; p < __bss_end; p++)
        *p = 0;

    /* درایور صفحه‌نمایش */
    vga_init();

    /* بنر خوش‌آمد — رنگی، برای اینکه ببینیم attribute بایت‌ها کار می‌کنند */
    vga_puts_color("*** Mini OS 0.1 — Persian C Course, project 3 ***\n",
                   VGA_WHITE, VGA_BLUE);
    vga_puts("boot: stage1 -> stage2 -> protected mode -> kmain @ 0x10000\n");
    vga_puts("vga:   text mode 80x25 @ 0xB8000, hardware cursor enabled\n");

    /* interrupt descriptor table + PIC + keyboard */
    interrupts_init();
    vga_puts("idt:   256 gates, PIC remapped, IRQ1 (keyboard) armed\n\n");

    vga_puts_color("type 'help' and press Enter.\n", VGA_YELLOW, VGA_BLACK);

    /* mini shell — دیگر برنمی‌گردد */
    shell_run();

    /* unreachable */
    for (;;)
        __asm__ volatile ("hlt");
}
