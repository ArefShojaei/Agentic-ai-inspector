// درس ۱۳: struct و اشاره‌گر — pass-by-reference دستی و «شی‌گرایی با struct»
// کامپایل و اجرا: gcc -Wall -Wextra -o /tmp/ex_13 examples/13_struct_pointer.c && /tmp/ex_13
//
// C کلاس ندارد، اما «شیء دستی» ساختن عادت است:
// struct = داده‌ها + تابع‌هایی که اشاره‌گر به struct می‌گیرند (مثل متدها).
// الگوی نام‌گذاری: object_method(Object *self, ...) — self همان this است.

#include <stdio.h>
#include <stdlib.h>
#include <string.h>

typedef struct {
    char  name[32];
    int   balance;
    int   transactions;
} Account;

// «متد» واریز: self را می‌گیرد و شیء واقعی را تغییر می‌دهد
void account_deposit(Account *self, int amount) {
    if (amount <= 0) return;
    self->balance += amount;
    self->transactions++;
}

void account_withdraw(Account *self, int amount) {
    if (amount <= 0 || amount > self->balance) return;   // اعتبارسنجی دستی!
    self->balance -= amount;
    self->transactions++;
}

void account_print(const Account *self) {
    printf("[Account %s] مانده=%d | تراکنش‌ها=%d\n", self->name, self->balance, self->transactions);
}

// «سازنده» (constructor دستی): مقدار اولیه می‌سازد و برمی‌گرداند
Account account_create(const char *name, int initial) {
    Account a;
    snprintf(a.name, sizeof(a.name), "%s", name);
    a.balance = initial;
    a.transactions = 0;
    return a;
}

// تابعی که struct «کپی» می‌شود نه تغییر — برای تغییر باید pointer بدهیم.
// اینجا اشتباه رایج را نشان می‌دهیم: تغییر روی کپی اتفاق می‌افتد.
void broken_deposit(Account copy, int amount) {
    copy.balance += amount;    // فقط کپی تغییر می‌کند!
}

int main(void) {
    Account a = account_create("سارا", 1000);
    account_print(&a);

    account_deposit(&a, 500);       // آدرس شیء → تغییر واقعی
    account_deposit(&a, 250);
    account_withdraw(&a, 300);
    account_print(&a);

    // pass-by-value: نسخه‌ی کپی می‌رود و اصلی دست‌نخورده می‌ماند:
    Account b = a;
    broken_deposit(b, 999999);
    printf("بعد از broken_deposit روی کپی → مانده‌ی b = %d (اصلی a = %d)\n", b.balance, a.balance);

    // struct داینامیک روی heap:
    Account *heap_acc = malloc(sizeof(Account));
    if (heap_acc == NULL) return 1;
    *heap_acc = account_create("heap", 10);
    account_deposit(heap_acc, 5);
    account_print(heap_acc);
    free(heap_acc);

    // ارجاع بین توابع: تابعی که تابع دیگری را با Account صدا می‌زند (مثل controller):
    account_withdraw(&a, 1500);     // بیش از مانده → رد می‌شود
    printf("برداشت ۱۵۰۰ رد شد؛ مانده همان %d است\n", a.balance);
    account_print(&a);

    return 0;
}
