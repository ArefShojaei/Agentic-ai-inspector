// savings_account.h — حساب پس‌انداز: سود ماهانه
// مفهوم: وراثت + override + final
#pragma once

#include "account.h"

namespace bankpp {

class SavingsAccount final : public Account {
public:
    static constexpr double kDefaultRate = 0.02;   // ۲٪ ماهانه (نمایشی!)

    SavingsAccount(std::string id, std::string owner,
                   double initialBalance, double rate = kDefaultRate);

    // برداشت فقط تا سقف موجودی (بدون overdraft)
    [[nodiscard]] bool withdraw(double amount, const std::string& note = {}) override;

    // سود ماهانه بر موجودی
    void applyMonthly() override;

    [[nodiscard]] std::string typeName() const override { return "Savings"; }
    [[nodiscard]] double rate() const { return rate_; }

private:
    double rate_;
};

} // namespace bankpp
