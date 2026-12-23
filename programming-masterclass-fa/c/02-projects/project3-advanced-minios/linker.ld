/* link.ld — linker script برای Mini OS
 *
 * کرنل را در 0x10000 قرار می‌دهیم — همان‌جایی که bootloader آن را لود می‌کند.
 * ترتیب بخش‌ها: .text اول تا entry (kmain) در ابتدای خروجی باشد.
 */
ENTRY(kmain)

SECTIONS
{
    /* کرنل به این آدرس لینک می‌شود — bootloader آن را همین‌جا می‌گذارد */
    . = 0x10000;

    .text : ALIGN(4) {
        *(.text.kmain)          /* اگر خواستیم kmain حتما اول باشد */
        *(.text*)
    }

    .rodata : ALIGN(4) {
        *(.rodata*)
    }

    .data : ALIGN(4) {
        *(.data*)
    }

    .bss : ALIGN(4) {
        __bss_start = .;
        *(COMMON)
        *(.bss*)
        __bss_end = .;
    }

    /* خروجی برای مرحلهٔ لینک */
    __kernel_end = .;

    /DISCARD/ : {
        *(.comment)
        *(.note*)
        *(.eh_frame*)            /* freestanding: no unwinding tables */
    }
}
