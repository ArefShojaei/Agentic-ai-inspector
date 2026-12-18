// درس ۷: رشته‌ها در C — آرایه‌ی char که با '\0' تمام می‌شود + string.h
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_07 examples/07_strings.c && /tmp/ex_07

#include <stdio.h>
#include <stdlib.h>   // atoi
#include <string.h>   // strlen, strcpy, strcat, strcmp, strncpy, strstr, strchr

int main(void) {
    // رشته در C «نوع مستقل» نیست: آرایه‌ای از char است که علامت پایان '\0' دارد.
    char name[20] = "علی";        // کامپایلر خودش '\0' را اضافه می‌کند
    printf("رشته: %s | طول واقعی: %zu | طول بافر: %zu\n",
           name, strlen(name), sizeof(name));   // strlen تا '\0' می‌شمارد

    // نکته‌ی خطرناک: strlen کاراکترهای فارسی را «بایت» می‌شمارد نه حرف؛
    // «علی» در UTF-8 حدود ۶ بایت است (هر حرف ۲ بایت).
    printf("پس «علی» %zu بایت است، نه %zu حرف!\n", strlen("\xd8\xb9\xd9\x84\xdb\x8c"), (size_t)3);

    // رد کردن یک رشته با حلقه (تا رسیدن به '\0'):
    char word[] = "framework";
    int count_vowel = 0;
    for (int i = 0; word[i] != '\0'; i++) {
        char ch = word[i];
        if (ch=='a' || ch=='e' || ch=='i' || ch=='o' || ch=='u') count_vowel++;
    }
    printf("تعداد صداهای \"%s\": %d\n", word, count_vowel);

    // کپی — strcpy مقصد باید جا داشته باشد؛ strncpy امن‌تر ولی گاهی '\0' نمی‌گذارد:
    char copy[20];
    strcpy(copy, word);
    printf("کپی: %s\n", copy);

    // چسباندن (concat):
    char full[40] = "mini";
    strcat(full, "-");
    strcat(full, "framework");
    printf("چسبانده: %s\n", full);

    // مقایسه: strcmp صفر یعنی برابر؛ مثبت/منفی یعنی ترتیب الفبایی
    printf("strcmp(\"abc\",\"abc\")=%d , strcmp(\"abc\",\"abd\")=%d\n",
           strcmp("abc", "abc"), strcmp("abc", "abd"));

    // جست‌وجو: strstr زیررشته، strchr اولین کاراکتر
    printf("strstr(\"minifw\",\"fw\") → \"%s\"\n", strstr("minifw", "fw"));
    printf("strchr(\"minifw\",\"f\") → از \"%s\" به بعد\n", strchr("minifw", 'f'));

    // مقایسه‌ی امن (تعداد بایت محدود):
    if (strncmp("admin-2024", "admin", 5) == 0)
        printf("پیشوند «admin» تأیید شد\n");

    // token: تکه‌تکه کردن رشته بر اساس جداکننده:
    char csv[] = "id,title,status";
    char *tok = strtok(csv, ",");   // رشته‌ی اصلی تغییر می‌کند!
    while (tok != NULL) {
        printf("تکه: %s\n", tok);
        tok = strtok(NULL, ",");    // ادامه با NULL
    }

    // تبدیل عدد ↔ رشته:
    char buf[32];
    int value = 42;
    snprintf(buf, sizeof(buf), "عدد=%d", value);   // نسخه‌ی امن sprintf
    printf("%s\n", buf);
    int parsed = atoi("137");        // ASCII to integer
    printf("atoi(\"137\") + 1 = %d\n", parsed + 1);

    return 0;
}
