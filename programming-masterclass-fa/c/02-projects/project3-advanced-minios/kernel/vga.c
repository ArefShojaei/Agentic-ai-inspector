/* vga.c — نوشتن مستقیم در حافظهٔ کارت گرافیک 0xB8000
 *
 * VGA text mode: 80 ستون × 25 سطر؛ هر سلول ۲ بایت:
 *   بایت ۰ = کاراکتر ASCII، بایت ۱ = attribute (bg<<4 | fg)
 * این «freestanding» است: هیچ libc نداریم — همه‌چیز دستی.
 */
#include "vga.h"

#define VGA_MEM   ((volatile uint16_t *)0xB8000)
#define COLS      80
#define ROWS      25
#define TAB_STOP  8

/* I/O ports برای cursor (فصل سخت‌افزار) */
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

static size_t row_, col_;
static uint8_t attr_;

static uint16_t cell(char c)
{
    return (uint16_t)c | ((uint16_t)attr_ << 8);
}

void vga_init(void)
{
    attr_ = (uint8_t)((VGA_BLACK << 4) | VGA_LIGHT_GREY);
    row_ = col_ = 0;
    vga_clear();
}

void vga_clear(void)
{
    for (size_t i = 0; i < COLS * ROWS; i++)
        VGA_MEM[i] = cell(' ');
    row_ = col_ = 0;
    vga_update_cursor();
}

void vga_set_color(uint8_t fg, uint8_t bg)
{
    attr_ = (uint8_t)((bg << 4) | (fg & 0x0F));
}

static void scroll(void)
{
    /* همهٔ سطرها یک سطر به بالا؛ سطر آخر پاک می‌شود */
    for (size_t r = 1; r < ROWS; r++)
        for (size_t c = 0; c < COLS; c++)
            VGA_MEM[(r - 1) * COLS + c] = VGA_MEM[r * COLS + c];
    for (size_t c = 0; c < COLS; c++)
        VGA_MEM[(ROWS - 1) * COLS + c] = cell(' ');
    row_ = ROWS - 1;
}

void vga_put(char c)
{
    if (c == '\n') {
        col_ = 0;
        row_++;
    } else if (c == '\r') {
        col_ = 0;
    } else if (c == '\t') {
        do {
            vga_put(' ');
        } while (col_ % TAB_STOP != 0);
        return;                          /* بازگشت زودهنگام — خودش را صدا نزند */
    } else if (c == '\b') {
        vga_backspace();
        return;
    } else {
        VGA_MEM[row_ * COLS + col_] = cell(c);
        col_++;
        if (col_ >= COLS) {
            col_ = 0;
            row_++;
        }
    }
    if (row_ >= ROWS)
        scroll();
    vga_update_cursor();
}

void vga_backspace(void)
{
    if (col_ > 0)
        col_--;
    else if (row_ > 0) {
        row_--;
        col_ = COLS - 1;
    }
    VGA_MEM[row_ * COLS + col_] = cell(' ');
    vga_update_cursor();
}

void vga_puts(const char *s)
{
    while (*s)
        vga_put(*s++);
}

void vga_puts_color(const char *s, uint8_t fg, uint8_t bg)
{
    uint8_t saved = attr_;
    vga_set_color(fg, bg);
    vga_puts(s);
    attr_ = saved;
}

/* ---- اعداد بدون printf ---- */
void vga_put_dec(int32_t v)
{
    char buf[12];
    int i = 0;
    uint32_t u;

    if (v < 0) {
        vga_put('-');
        u = (uint32_t)(-(v + 1)) + 1u;   /* دست‌کاری امن منفی (بدون UB) */
    } else {
        u = (uint32_t)v;
    }
    if (u == 0) {
        vga_put('0');
        return;
    }
    while (u > 0) {
        buf[i++] = (char)('0' + u % 10);
        u /= 10;
    }
    while (i > 0)
        vga_put(buf[--i]);
}

void vga_put_hex(uint32_t v)
{
    static const char hex[] = "0123456789ABCDEF";
    vga_puts("0x");
    for (int shift = 28; shift >= 0; shift -= 4)
        vga_put(hex[(v >> shift) & 0xF]);
}

/* ---- cursor: با register های VGA (ports 0x3D4/0x3D5) ---- */
void vga_update_cursor(void)
{
    uint16_t pos = (uint16_t)(row_ * COLS + col_);
    outb(0x3D4, 0x0F);                   /* cursor low byte */
    outb(0x3D5, (uint8_t)(pos & 0xFF));
    outb(0x3D4, 0x0E);                   /* cursor high byte */
    outb(0x3D5, (uint8_t)((pos >> 8) & 0xFF));
}

size_t vga_row(void)              { return row_; }
size_t vga_col(void)              { return col_; }
void   vga_set_pos(size_t r, size_t c)
{
    if (r < ROWS && c < COLS) {
        row_ = r;
        col_ = c;
    }
    vga_update_cursor();
}
