// درس ۱۶: کار با فایل — FILE* ، fopen/fprintf/fscanf/fgets/fclose
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_16 examples/16_file_io.c && /tmp/ex_16
//
// در C فایل با «جریان» (FILE*) کار می‌شود. حالت‌های باز کردن:
//   r = خواندن | w = نوشتن (پاک می‌کند!) | a = افزودن به آخر | + = خواندن+نوشتن
//   b = باینری (مثلاً "rb")

#include <stdio.h>
#include <string.h>

int main(void) {
    const char *path = "/tmp/ex16_demo.txt";

    // --- نوشتن متن ---
    FILE *out = fopen(path, "w");          // w: اگر نبود می‌سازد، اگر بود خالی می‌کند
    if (out == NULL) {                     // همیشه NULL را چک کنید!
        fprintf(stderr, "نمی‌توان فایل را نوشت\n");
        return 1;
    }
    fprintf(out, "id,name,role\n");        // مثل printf ولی داخل فایل
    fprintf(out, "1,sara,author\n");
    fprintf(out, "2,amin,admin\n");
    fputs("3,mina,reader\n", out);        // نوشتن رشته‌ی خام
    fclose(out);                           // بستن = flush شدن به دیسک
    printf("فایل نوشته شد: %s\n", path);

    // --- خواندن خط‌به‌خط با fgets ---
    FILE *in = fopen(path, "r");
    if (in == NULL) { fprintf(stderr, "خطای باز کردن برای خواندن\n"); return 1; }
    char line[128];
    printf("--- محتوا با fgets ---\n");
    int lineno = 0;
    while (fgets(line, sizeof(line), in) != NULL) {   // NULL = پایان فایل
        lineno++;
        size_t len = strlen(line);
        if (len > 0 && line[len - 1] == '\n') line[len - 1] = '\0';   // حذف \n
        printf("%2d | %s\n", lineno, line);
    }
    fclose(in);

    // --- خواندن ساخت‌یافته با fscanf ---
    in = fopen(path, "r");
    if (in == NULL) return 1;
    int id; char name[32]; char role[32];
    printf("--- خواندن با fscanf ---\n");
    fscanf(in, "%*s");                     // رد کردن سطر هدر (تا فاصله/سطر)
    while (fscanf(in, "%d,%31[^,],%31s", &id, name, role) == 3) {
        printf("id=%d name=%-5s role=%s\n", id, name, role);
    }
    fclose(in);

    // --- افزودن (append) ---
    FILE *app = fopen(path, "a");
    if (app == NULL) return 1;
    fprintf(app, "4,reza,reader\n");
    fclose(app);
    printf("یک ردیف append شد\n");

    // --- چرخاندن (rewind) و بررسی انتهای فایل (feof) ---
    in = fopen(path, "r");
    if (in == NULL) return 1;
    int rows = 0;
    char buf[128];
    while (fgets(buf, sizeof(buf), in) != NULL) rows++;
    printf("تعداد سطرها: %d\n", rows);
    rewind(in);                            // برگرد به اول فایل
    if (fgets(buf, sizeof(buf), in) != NULL)
        printf("سطر اول دوباره: %s", buf);
    fclose(in);

    // --- نوشتن/خواندن باینری: fwrite/fread یک struct ---
    typedef struct { int id; double score; } Rec;
    Rec rec_out = {7, 91.5};
    FILE *bin = fopen("/tmp/ex16_rec.bin", "wb");
    if (bin == NULL) return 1;
    fwrite(&rec_out, sizeof(Rec), 1, bin);
    fclose(bin);

    Rec rec_in;
    bin = fopen("/tmp/ex16_rec.bin", "rb");
    if (bin == NULL) return 1;
    if (fread(&rec_in, sizeof(Rec), 1, bin) == 1)
        printf("رکورد باینری: id=%d score=%.1f\n", rec_in.id, rec_in.score);
    fclose(bin);

    printf("تمام شد — همه‌ی فایل‌ها بسته شدند\n");
    return 0;
}
