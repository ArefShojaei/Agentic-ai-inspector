// checking_account.h — حساب جاری: overdraft مجاز + کارمزد ماهانه
#pragma once

#include "account.h"

namespace bankpp {

class CheckingAccount final : public Account {
public:
    static constexpr double kDefaultOverdraft = 500.0;   // سقف منفی‌شدن
    static constexpr double kMonthlyFee      = 5.0;      // کارمزد نگهداری

    CheckingAccount(std::string id, std::string owner,
                    double initialBalance, double overdraftLimit = kDefaultOverdraft);

    // برداشت تا سقف overdraft مجاز است
    [[nodiscard]] bool withdraw(double amount, const std::string& note = {}) override;

    // کارمزد ماهانه — فقط اگر حساب منفی یا کم‌موجود باشد کسر می‌شود
    void applyMonthly() override;

    [[nodiscard]] std::string typeName() const override { return "Checking"; }
    [[nodiscard]] double overdraftLimit() const { return overdraft_; }

private:
    double overdraft_;
};

} // namespace bankpp
