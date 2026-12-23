/* interrupts.c — IDT + exception handlers + PIC + keyboard IRQ1
 *
 * ساختار استاندارد OSDev:
 *   - IDT به «asm stub» ها اشاره می‌کند (نه مستقیم به C!)
 *   - stub: pusha → call C handler → popa → iret
 *   - iret (نه ret) است که EFLAGS/CS/EIP را از stack برمی‌گرداند
 *     — ret بعد از interrupt خروجی stack را خراب می‌کند (باگ کلاسیک)
 *   - exception هایی که CPU «error code» push می‌کند (#DF,#TS,#NP,
 *     #SS,#GP,#PF) قبل از pusha یک pop-add dummy لازم دارند؛ چون
 *     handler های ما هرگز برنمی‌گردند (halt)، ساده نگه داشتیم.
 */
#include "interrupts.h"
#include "vga.h"
#include "shell.h"

/* ---------------- low-level port I/O ---------------- */
static inline void outb(uint16_t port, uint8_t val)
{
    __asm__ volatile ("outb %0, %1" : : "a"(val), "Nd"(port));
}
static inline uint8_t inb(uint16_t port)
{
    uint8_t ret;
    __asm__ volatile ("inb %1, %0" : "=a"(ret) : "Nd"(port));
    return ret;
}
static inline void io_wait(void)
{
    outb(0x80, 0);                       /* junk write to port 0x80 = short delay */
}

/* ---------------- C handlers (از stub ها صدا زده می‌شوند) ----------------
 * نام‌ها global هستند تا asm stub ها بتوانند به آن‌ها call بزنند. */

void exc_panic(const char *msg)
{
    vga_puts_color("\n[EXCEPTION] ", VGA_WHITE, VGA_RED);
    vga_puts_color(msg, VGA_WHITE, VGA_RED);
    vga_puts("\nsystem halted — reboot the machine (QEMU: quit and rerun)\n");
    __asm__ volatile ("cli; hlt");
    __builtin_unreachable();
}

void irq1_c(void)
{
    /* 0x60: keyboard data port — scancode منتظر خواندن است */
    uint8_t sc = inb(0x60);

    /* فقط press را بگیریم (release = scancode + 0x80) */
    static const char sc_ascii[] = {
        0,   0x1B, '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '-', '=', '\b',
        '\t','q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p', '[', ']', '\n',
        0,   'a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l', ';', '\'', '`',
        0,   '\\','z', 'x', 'c', 'v', 'b', 'n', 'm', ',', '.', '/',
        0,   '*', 0,   ' ', 0,
    };
    if (sc < sizeof sc_ascii && sc_ascii[sc] != 0)
        shell_handle_key(sc_ascii[sc]);
    /* else: scancode های ویژه (shift/arrow/…) — تمرین گسترش */

    outb(PIC1_COMMAND, 0x20);            /* EOI: end of interrupt */
}

/* ---------------- asm stub ها ----------------
 * با «top-level asm» در خود فایل C می‌سازیم تا gcc آن‌ها را
 * assemble کند — همان الگویی که کرنل‌های واقعی در entry.S دارند.
 * الگوی stub: pusha (ذخیرهٔ register ها) → call handler → popa → iret
 */

/* جدول stub ها — هر exception/IRQ یک stub: */
#define ISR_STUB(name, cname)                    \
    __asm__ (".globl " name "\n"                 \
             name ":  pusha;  call " cname ";  popa;  iret\n")

ISR_STUB("isr_de",  "exc_de_c");
ISR_STUB("isr_nmi", "exc_nmi_c");
ISR_STUB("isr_bp",  "exc_bp_c");
ISR_STUB("isr_of",  "exc_of_c");
ISR_STUB("isr_ud",  "exc_ud_c");
ISR_STUB("isr_nm",  "exc_nm_c");
ISR_STUB("isr_df",  "exc_df_c");
ISR_STUB("isr_ts",  "exc_ts_c");
ISR_STUB("isr_np",  "exc_np_c");
ISR_STUB("isr_ss",  "exc_ss_c");
ISR_STUB("isr_gp",  "exc_gp_c");
ISR_STUB("isr_pf",  "exc_pf_c");

ISR_STUB("irq1_stub", "irq1_c");

/* نمادهایی که idt_set به آن‌ها اشاره می‌کند */
extern void isr_de(void);   extern void isr_nmi(void);
extern void isr_bp(void);   extern void isr_of(void);
extern void isr_ud(void);   extern void isr_nm(void);
extern void isr_df(void);   extern void isr_ts(void);
extern void isr_np(void);   extern void isr_ss(void);
extern void isr_gp(void);   extern void isr_pf(void);
extern void irq1_stub(void);

/* بدنه‌های C برای هر exception — همه به exc_panic می‌رسند */
void exc_de_c(void)  { exc_panic("Divide Error (#DE)"); }
void exc_nmi_c(void) { exc_panic("NMI Interrupt"); }
void exc_bp_c(void)  { exc_panic("Breakpoint (#BP)"); }
void exc_of_c(void)  { exc_panic("Overflow (#OF)"); }
void exc_ud_c(void)  { exc_panic("Invalid Opcode (#UD)"); }
void exc_nm_c(void)  { exc_panic("Device Not Available (#NM)"); }
void exc_df_c(void)  { exc_panic("Double Fault (#DF)"); }
void exc_ts_c(void)  { exc_panic("Invalid TSS (#TS)"); }
void exc_np_c(void)  { exc_panic("Segment Not Present (#NP)"); }
void exc_ss_c(void)  { exc_panic("Stack Fault (#SS)"); }
void exc_gp_c(void)  { exc_panic("General Protection Fault (#GP)"); }
void exc_pf_c(void)  { exc_panic("Page Fault (#PF)"); }

/* ---------------- IDT ---------------- */
struct idt_entry {
    uint16_t base_lo;
    uint16_t selector;                   /* our code selector (0x08) */
    uint8_t  zero;
    uint8_t  flags;                      /* 0x8E = present | interrupt gate | ring0 */
    uint16_t base_hi;
} __attribute__((packed));

struct idt_ptr {
    uint16_t limit;
    uint32_t base;
} __attribute__((packed));

static struct idt_entry idt[IDT_ENTRIES];
static struct idt_ptr   idtp;

static void idt_set(uint8_t n, uint32_t handler)
{
    idt[n].base_lo = (uint16_t)(handler & 0xFFFF);
    idt[n].base_hi = (uint16_t)((handler >> 16) & 0xFFFF);
    idt[n].selector = 0x08;
    idt[n].zero = 0;
    idt[n].flags = 0x8E;
}

/* ---------------- PIC remap ---------------- */
static void pic_remap(void)
{
    /* IRQ های PIC را به int 32..47 منتقل می‌کنیم تا با exception ها
       (0..31) تداخل نکنند — پرکاربردترین ترفند x86 bare metal */
    outb(PIC1_COMMAND, 0x11); io_wait(); /* ICW1: init + cascade */
    outb(PIC2_COMMAND, 0x11); io_wait();
    outb(PIC1_DATA, 0x20);    io_wait(); /* ICW2: offset PIC1 = 0x20 */
    outb(PIC2_DATA, 0x28);    io_wait(); /* ICW2: offset PIC2 = 0x28 */
    outb(PIC1_DATA, 0x04);    io_wait(); /* ICW3: slave on IRQ2 */
    outb(PIC2_DATA, 0x02);    io_wait();
    outb(PIC1_DATA, 0x01);    io_wait(); /* ICW4: 8086 mode */
    outb(PIC2_DATA, 0x01);    io_wait();
    /* فقط IRQ1 (keyboard) و IRQ2 (cascade) باز؛ بقیه mask */
    outb(PIC1_DATA, (uint8_t)~0x02);
    outb(PIC2_DATA, 0xFF);
}

static inline void lidt(struct idt_ptr *p)
{
    __asm__ volatile ("lidt (%0)" : : "r"(p));
}

/* ---------------- init ---------------- */
void interrupts_init(void)
{
    pic_remap();

    /* exception ها → stub ها */
    idt_set(0x00, (uint32_t)isr_de);
    idt_set(0x02, (uint32_t)isr_nmi);
    idt_set(0x03, (uint32_t)isr_bp);
    idt_set(0x04, (uint32_t)isr_of);
    idt_set(0x06, (uint32_t)isr_ud);
    idt_set(0x07, (uint32_t)isr_nm);
    idt_set(0x08, (uint32_t)isr_df);
    idt_set(0x0A, (uint32_t)isr_ts);
    idt_set(0x0B, (uint32_t)isr_np);
    idt_set(0x0C, (uint32_t)isr_ss);
    idt_set(0x0D, (uint32_t)isr_gp);
    idt_set(0x0E, (uint32_t)isr_pf);

    /* keyboard: IRQ1 → بعد از remap روی int 0x21 */
    idt_set(0x21, (uint32_t)irq1_stub);

    idtp.limit = (uint16_t)(sizeof idt - 1);
    idtp.base  = (uint32_t)&idt;
    lidt(&idtp);

    __asm__ volatile ("sti");            /* interrupts on! */
}
