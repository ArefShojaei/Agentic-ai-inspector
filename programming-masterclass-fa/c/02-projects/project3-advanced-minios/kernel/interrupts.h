/* interrupts.h — IDT، ISR های خطا و IRQ صفحه‌کلید برای Mini OS */
#ifndef INTERRUPTS_H
#define INTERRUPTS_H

#include <stdint.h>

/* IDT: 256 gate — هر کدام 8 بایت (interrupt gate، ring 0) */
#define IDT_ENTRIES 256

void interrupts_init(void);       /* ساخت IDT + PIC remap + sti */

/* PIC (8259) — پروتکل قدیمی اما همچنان فعال در QEMU */
#define PIC1_COMMAND 0x20
#define PIC1_DATA    0x21
#define PIC2_COMMAND 0xA0
#define PIC2_DATA    0xA1

#endif /* INTERRUPTS_H */
