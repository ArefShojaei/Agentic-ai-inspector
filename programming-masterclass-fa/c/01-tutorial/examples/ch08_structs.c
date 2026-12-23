/* فصل ۸ — struct/union/enum: layout، padding، offsetof
 * کامپایل: gcc -Wall -Wextra -g ch08_structs.c -o ch08 && ./ch08
 */
#include <stdio.h>
#include <stddef.h>
#include <stdint.h>

/* ترتیب فیلدها، اندازهٔ struct را عوض می‌کند! */
struct s_bad  { char c; int i; char c2; };    /* expected 6 → real 12 */
struct s_good { int i; char c; char c2; };    /* expected 6 → real 8  */

enum color { RED, GREEN = 10, BLUE };          /* ints: 0, 10, 11 */

/* union: چند تفسیر از همان بایت‌ها */
union inspect {
    uint32_t u;
    uint8_t  b[4];
};

int main(void)
{
    printf("== padding: بزرگ‌به‌کوچک بچینید ==\n");
    printf("sizeof(s_bad)=%zu  (char,int,char → 1+3pad+4+1+3pad)\n", sizeof(struct s_bad));
    printf("sizeof(s_good)=%zu (int,char,char → 4+1+1+2pad)\n\n", sizeof(struct s_good));

    printf("== offsetof: جای هر فیلد ==\n");
    printf("offsetof(s_bad, c)=%zu\n", offsetof(struct s_bad, c));
    printf("offsetof(s_bad, i)=%zu  ← 3 bytes of padding before it\n\n",
           offsetof(struct s_bad, i));

    printf("== designated initializer ==\n");
    struct s_good g = {.i = 1000, .c = 'x'};
    printf("g.i=%d g.c=%c g.c2=%d (zeroed by the initializer)\n\n", g.i, g.c, g.c2);

    printf("== enum ==\n");
    enum color c = BLUE;
    printf("RED=%d GREEN=%d BLUE=%d\n", RED, GREEN, BLUE);
    switch (c) {
    case RED:   puts("red");   break;
    case GREEN: puts("green"); break;
    case BLUE:  puts("blue");  break;
    default:    puts("?");     break;   /* keep default even on enums */
    }
    printf("\n");

    printf("== union: endianness را ببینید ==\n");
    union inspect u = {.u = 0x11223344};
    printf("bytes in memory: %02X %02X %02X %02X\n", u.b[0], u.b[1], u.b[2], u.b[3]);
    printf("→ little-endian if first byte is 44 (x86/x86-64/ARM64 LE)\n\n");

    printf("== struct assignment copies bytes ==\n");
    struct s_good h = g;                   /* shallow copy */
    h.i = -1;
    printf("h.i=%d, g.i=%d (independent copies)\n", h.i, g.i);

    printf("\n== عملی: وقتی فرمت باینری می‌نویسید ==\n");
    printf("fwrite کردن struct خام، padding/endianness/sizeof را با خود می‌آورد.\n");
    printf("serialize فیلدبه‌فیلد کنید یا __attribute__((packed)) با دقت به‌کار ببرید.\n");
    return 0;
}
