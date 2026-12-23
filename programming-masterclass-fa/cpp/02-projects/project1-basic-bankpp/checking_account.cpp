// checking_account.cpp — پیاده‌سازی حساب جاری
#include "checking_account.h"

#include <stdexcept>

namespace bankpp {

CheckingAccount::CheckingAccount(std::string id, std::string owner,
                                 double initialBalance, double overdraftLimit)
    : Account(std::move(id), std::move(owner), initialBalance), overdraft_(overdraftLimit) {
    if (overdraftLimit < 0)
        throw std::invalid_argument("overdraft cannot be negative");
}

bool CheckingAccount::withdraw(double amount, const std::string& note) {
    if (amount <= 0) return false;
    if (balance_ - amount < -overdraft_) return false;   // فراتر از سقف overdraft
    balance_ -= amount;
    record(Transaction::Kind::Withdraw, amount, note);
    return true;
}

void CheckingAccount::applyMonthly() {
    tickMonth();
    // اگر موجودی پایین است کارمزد نگهداری می‌گیریم (سیاست نمایشی)
    if (balance_ < 100.0) {
        balance_ -= kMonthlyFee;
        record(Transaction::Kind::Fee, kMonthlyFee, "low-balance maintenance fee");
    }
}

} // namespace bankpp
