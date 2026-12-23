// savings_account.cpp — پیاده‌سازی حساب پس‌انداز
#include "savings_account.h"

#include <cmath>
#include <stdexcept>

namespace bankpp {

SavingsAccount::SavingsAccount(std::string id, std::string owner,
                               double initialBalance, double rate)
    : Account(std::move(id), std::move(owner), initialBalance), rate_(rate) {
    if (rate < 0 || rate > 1)
        throw std::invalid_argument("rate out of range: " + std::to_string(rate));
}

bool SavingsAccount::withdraw(double amount, const std::string& note) {
    if (amount <= 0 || amount > balance_) return false;   // بدون overdraft
    balance_ -= amount;
    record(Transaction::Kind::Withdraw, amount, note);
    return true;
}

void SavingsAccount::applyMonthly() {
    tickMonth();
    const double interest = std::round(balance_ * rate_ * 100.0) / 100.0;   // تا ۲ رقم
    if (interest > 0) {
        balance_ += interest;
        record(Transaction::Kind::Interest, interest, "monthly interest");
    }
}

} // namespace bankpp
