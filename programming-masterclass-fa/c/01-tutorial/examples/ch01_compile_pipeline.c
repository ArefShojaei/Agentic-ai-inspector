/* فصل ۱ — نمایش مراحل کامپایل (compile pipeline)
 * کامپایل: gcc -Wall -Wextra -g ch01_compile_pipeline.c -o ch01b && ./ch01b
 *
 * این برنامه خروجی مراحل زیر را در /tmp نشان می‌دهد:
 *   gcc -E file.c   → پیش‌پردازنده (.i — جای‌گذاری include ها و macro ها)
 *   gcc -S file.c   → کد اسمبلی (.s)
 *   gcc -c file.c   → object file باینری (.o)
 *   gcc a.o b.o …   → linking → فایل اجرایی ELF
 */
#include <stdio.h>
#include <stdlib.h>

int main(void)
{
    /* با -E می‌توانید ببینید stdio.h چند هزار خط اضافه می‌کند! */
    printf("== compile pipeline demo ==\n");
    printf("1) preprocessor  : gcc -E  source.c  > source.i\n");
    printf("2) compiler      : gcc -S  source.c  → source.s (assembly)\n");
    printf("3) assembler     : gcc -c  source.c  → source.o (object, binary)\n");
    printf("4) linker        : gcc   main.o util.o -o app  (ELF executable)\n\n");

    /* نمایش اطلاعات فایل اجرایی جاری از طریق /proc — Linux specific */
    FILE *f = fopen("/proc/self/maps", "r");
    if (f) {
        char line[256];
        printf("== memory map of this process (/proc/self/maps) ==\n");
        while (fgets(line, sizeof line, f))
            fputs(line, stdout);
        fclose(f);
    }
    printf("\n== hints ==\n");
    printf("try: nm ./ch01b | head    → symbols inside the executable\n");
    printf("try: objdump -d ./ch01b | less → disassembly\n");
    printf("try: strace ./ch01b       → syscalls this program makes\n");
    return 0;
}
