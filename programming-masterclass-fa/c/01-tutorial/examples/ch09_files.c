/* فصل ۹ — فایل و I/O: متن، باینری، EOF/خطا، fseek
 * کامپایل: gcc -Wall -Wextra -g ch09_files.c -o ch09 && ./ch09
 * (در /tmp می‌نویسد و می‌خواند — پاک‌سازی هم می‌کند)
 */
#include <stdio.h>
#include <string.h>
#include <errno.h>
#include <stdint.h>

#define DEMO_PATH "/tmp/ch09_demo.bin"

/* struct خام را با فیلد‌به‌فیلد serialize می‌کنیم — نه fwrite کل struct! */
#pragma pack(push, 1)                     /* deterministic layout for the demo */
typedef struct {
    uint32_t magic;                       /* 4 bytes */
    uint32_t count;                       /* 4 bytes */
} file_hdr_t;
#pragma pack(pop)

int main(void)
{
    printf("== نوشتن باینری با header صریح ==\n");
    FILE *f = fopen(DEMO_PATH, "wb");     /* "b": binary (matters on Windows) */
    if (!f) {
        perror("fopen for write");
        return 1;
    }

    file_hdr_t hdr = {.magic = 0xCAFEBABEu, .count = 3};
    if (fwrite(&hdr, sizeof hdr, 1, f) != 1) {     /* 1 item expected */
        fprintf(stderr, "short write: %s\n", strerror(errno));
        fclose(f);
        return 1;
    }
    int values[3] = {11, 22, 33};
    fwrite(values, sizeof values[0], 3, f);
    fclose(f);                             /* flushes internal buffer */
    printf("wrote header+3 ints to %s\n\n", DEMO_PATH);

    printf("== خواندن باینری و تفکیک EOF از خطا ==\n");
    f = fopen(DEMO_PATH, "rb");
    if (!f) {
        perror("fopen for read");
        return 1;
    }
    file_hdr_t h2;
    size_t got = fread(&h2, sizeof h2, 1, f);
    if (got != 1) {
        if (feof(f)) fprintf(stderr, "unexpected EOF\n");
        else         fprintf(stderr, "read error: %s\n", strerror(errno));
        fclose(f);
        return 1;
    }
    printf("magic=0x%08X count=%u\n", h2.magic, h2.count);

    int v2[3] = {0};
    if (fread(v2, sizeof v2[0], h2.count, f) != h2.count) {
        fprintf(stderr, "short read!\n");
    } else {
        printf("values: %d %d %d\n", v2[0], v2[1], v2[2]);
    }

    printf("== fseek/ftell: اندازهٔ فایل ==\n");
    fseek(f, 0, SEEK_END);                 /* to the end */
    long size = ftell(f);
    printf("file size = %ld bytes (8 hdr + 12 data)\n\n", size);
    fclose(f);

    printf("== append mode ==\n");
    f = fopen("/tmp/ch09_demo.txt", "w");
    if (f) { fputs("line1\n", f); fclose(f); }
    f = fopen("/tmp/ch09_demo.txt", "a"); /* "a": always appends */
    if (f) { fputs("line2\n", f); fclose(f); }
    f = fopen("/tmp/ch09_demo.txt", "r");
    if (f) {
        char line[64];
        while (fgets(line, sizeof line, f))    /* bounded line reader */
            printf("read: %s", line);
        fclose(f);
    }

    printf("\n== cleanup ==\n");
    remove(DEMO_PATH);
    remove("/tmp/ch09_demo.txt");
    printf("temp files removed — always clean up your test artifacts\n");
    return 0;
}
