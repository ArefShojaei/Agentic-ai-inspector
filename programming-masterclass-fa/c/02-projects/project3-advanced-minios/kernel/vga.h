/* vga.h — درایور متن VGA (text mode 80x25) برای Mini OS */
#ifndef VGA_H
#define VGA_H

#include <stdint.h>
#include <stddef.h>

/* رنگ‌های VGA 4-bit (فصل «سخت‌افزار» پروژهٔ ۳) */
enum vga_color {
    VGA_BLACK = 0, VGA_BLUE, VGA_GREEN, VGA_CYAN,
    VGA_RED, VGA_MAGENTA, VGA_BROWN, VGA_LIGHT_GREY,
    VGA_DARK_GREY, VGA_LIGHT_BLUE, VGA_LIGHT_GREEN, VGA_LIGHT_CYAN,
    VGA_LIGHT_RED, VGA_LIGHT_MAGENTA, VGA_LIGHT_BROWN, VGA_WHITE,
};

/* نام مستعار رایج (color 14 در برخی مراجع «yellow» نامیده می‌شود) */
#define VGA_YELLOW VGA_LIGHT_BROWN

void vga_init(void);
void vga_clear(void);
void vga_put(char c);
void vga_puts(const char *s);
void vga_puts_color(const char *s, uint8_t fg, uint8_t bg);
void vga_set_color(uint8_t fg, uint8_t bg);
void vga_update_cursor(void);
void vga_backspace(void);

/* عدد بدون کتابخانه — printf در kernel نداریم! */
void vga_put_dec(int32_t value);
void vga_put_hex(uint32_t value);

/* وضعیت برای shell */
size_t vga_row(void);
size_t vga_col(void);
void   vga_set_pos(size_t row, size_t col);

#endif /* VGA_H */
