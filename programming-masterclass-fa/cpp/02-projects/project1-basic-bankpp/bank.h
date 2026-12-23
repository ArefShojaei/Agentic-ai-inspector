// bank.h — مدیریت مجموعهٔ حساب‌ها، ذخیره/بارگذاری، گزارش‌ها
// مفاهیم: unique_ptr + map، exception در API، algorithm + lambda
#pragma once

#include "account.h"

#include <map>
#include <memory>
#include <stdexcept>
#include <string>
#include <vector>

namespace bankpp {

class Bank {
public:
    // ساخت حساب جدید — نوع: "savings" یا "checking"
    // exception اگر id تکراری یا type نامعتبر باشد
    Account& createAccount(const std::string& type, std::string id,
                           std::string owner, double initialBalance,
                           double extraParam = 0.0);

    // جستجو — nullptr اگر نبود
    [[nodiscard]] Account* find(const std::string& id);
    [[nodiscard]] const Account* find(const std::string& id) const;

    // دسترسی با throw — برای مسیرهایی که «باید باشد»
    [[nodiscard]] Account& at(const std::string& id);

    [[nodiscard]] bool remove(const std::string& id);
    [[nodiscard]] std::size_t size() const { return accounts_.size(); }

    // ---- گزارش‌ها (STL algorithms) ----
    struct BalanceRow {
        std::string id, owner, type;
        double balance;
    };

    // همهٔ حساب‌ها مرتب‌شده بر اساس موجودی (نزولی)
    [[nodiscard]] std::vector<BalanceRow> rankedByBalance() const;

    // جمع کل، میانگین و شمارش
    [[nodiscard]] double totalAssets() const;

    // تراکنش‌های همهٔ حساب‌ها که با پیش‌ شرط داده‌شده match می‌کنند
    // (filter با lambda از بیرون → الگوی STL: تابعِ تابع)
    using TxFilter = bool (*)(const std::string& accountId, const Transaction&);
    [[nodiscard]] std::vector<std::pair<std::string, Transaction>>
    collectTransactions(TxFilter pred) const;

    // ---- persistence ----
    // فرمت خط‌محورِ سادهٔ متنی:
    //   A <id> <owner> <balance>
    //   T <kind> <amount> <balanceAfter> <note>
    void save(const std::string& path) const;
    // exception در خطا؛ state قبلی بانک در صورت شکست دست‌نخورده می‌ماند
    void load(const std::string& path);

    // اعمال دورهٔ ماهانه روی همهٔ حساب‌ها
    void runMonth();

    // دسترسی فقط-خواندنی به کل مجموعه
    [[nodiscard]] const std::map<std::string, std::unique_ptr<Account>>& all() const {
        return accounts_;
    }

private:
    std::map<std::string, std::unique_ptr<Account>> accounts_;
};

// خطای دامنهٔ بانک
class BankError : public std::runtime_error {
public:
    using std::runtime_error::runtime_error;
};

} // namespace bankpp
