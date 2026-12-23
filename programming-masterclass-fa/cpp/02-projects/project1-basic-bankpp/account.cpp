// account.cpp — پیاده‌سازی کلاس پایهٔ Account
#include "account.h"

#include <stdexcept>

namespace bankpp {

Account::Account(std::string id, std::string owner, double initialBalance)
    : balance_(initialBalance), id_(std::move(id)), owner_(std::move(owner)) {
    if (initialBalance < 0)
        throw std::invalid_argument("initial balance cannot be negative: " + id_);
}

bool Account::deposit(double amount, const std::string& note) {
    if (amount <= 0) return false;               // مبلغ نامعتبر → رد بی‌صدا (نه exception)
    balance_ += amount;
    record(Transaction::Kind::Deposit, amount, note);
    return true;
}

void Account::record(Transaction::Kind kind, double amount, const std::string& note) {
    history_.push_back(Transaction{kind, amount, balance_, note});
}

const char* toString(Transaction::Kind kind) {
    switch (kind) {
        case Transaction::Kind::Deposit:   return "deposit";
        case Transaction::Kind::Withdraw:  return "withdraw";
        case Transaction::Kind::Interest:  return "interest";
        case Transaction::Kind::Fee:       return "fee";
    }
    return "?";
}

void Account::forceHistory(const std::string& kindStr, double amount, double after,
                           const std::string& note) {
    Transaction::Kind kind;
    if (kindStr == "deposit")        kind = Transaction::Kind::Deposit;
    else if (kindStr == "withdraw")  kind = Transaction::Kind::Withdraw;
    else if (kindStr == "interest")  kind = Transaction::Kind::Interest;
    else if (kindStr == "fee")       kind = Transaction::Kind::Fee;
    else throw std::invalid_argument("unknown transaction kind: " + kindStr);

    history_.push_back(Transaction{kind, amount, after, note});
}

} // namespace bankpp
