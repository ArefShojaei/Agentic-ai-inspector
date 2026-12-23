// bank.cpp — پیاده‌سازی Bank
#include "bank.h"

#include "checking_account.h"
#include "savings_account.h"

#include <algorithm>
#include <cstdio>
#include <fstream>
#include <numeric>
#include <sstream>

namespace bankpp {

Account& Bank::createAccount(const std::string& type, std::string id,
                             std::string owner, double initialBalance,
                             double extraParam) {
    if (accounts_.count(id))
        throw BankError("duplicate account id: " + id);

    std::unique_ptr<Account> acc;
    if (type == "savings") {
        const double rate = extraParam > 0 ? extraParam : SavingsAccount::kDefaultRate;
        acc = std::make_unique<SavingsAccount>(std::move(id), std::move(owner),
                                               initialBalance, rate);
    } else if (type == "checking") {
        const double overdraft = extraParam > 0 ? extraParam
                                                : CheckingAccount::kDefaultOverdraft;
        acc = std::make_unique<CheckingAccount>(std::move(id), std::move(owner),
                                                initialBalance, overdraft);
    } else {
        throw BankError("unknown account type: " + type);
    }

    Account& ref = *acc;
    accounts_[acc->id()] = std::move(acc);   // id داخل map برابر id حساب است
    return ref;
}

Account* Bank::find(const std::string& id) {
    if (auto it = accounts_.find(id); it != accounts_.end()) return it->second.get();
    return nullptr;
}

const Account* Bank::find(const std::string& id) const {
    if (auto it = accounts_.find(id); it != accounts_.end()) return it->second.get();
    return nullptr;
}

Account& Bank::at(const std::string& id) {
    if (Account* p = find(id)) return *p;
    throw BankError("account not found: " + id);
}

bool Bank::remove(const std::string& id) { return accounts_.erase(id) > 0; }

std::vector<Bank::BalanceRow> Bank::rankedByBalance() const {
    std::vector<BalanceRow> rows;
    rows.reserve(accounts_.size());
    for (const auto& [id, acc] : accounts_) {
        rows.push_back(BalanceRow{id, acc->owner(), acc->typeName(), acc->balance()});
    }
    // sort با lambda: نزولی بر اساس موجودی
    std::sort(rows.begin(), rows.end(),
              [](const BalanceRow& a, const BalanceRow& b) { return a.balance > b.balance; });
    return rows;
}

double Bank::totalAssets() const {
    // accumulate + lambda روی map
    return std::accumulate(accounts_.begin(), accounts_.end(), 0.0,
        [](double sum, const auto& kv) { return sum + kv.second->balance(); });
}

std::vector<std::pair<std::string, Transaction>>
Bank::collectTransactions(TxFilter pred) const {
    std::vector<std::pair<std::string, Transaction>> out;
    for (const auto& [id, acc] : accounts_) {
        for (const auto& tx : acc->history()) {
            if (!pred || pred(id, tx)) out.emplace_back(id, tx);
        }
    }
    return out;
}

void Bank::runMonth() {
    for (auto& [id, acc] : accounts_) {
        acc->applyMonthly();   // dynamic dispatch بر اساس نوع واقعی
    }
}

void Bank::save(const std::string& path) const {
    std::ofstream out(path);
    if (!out) throw BankError("cannot open file for writing: " + path);

    // فرمت: type id owner balance [extra]
    for (const auto& [id, acc] : accounts_) {
        double extra = 0.0;
        if (auto* s = dynamic_cast<const SavingsAccount*>(acc.get()))
            extra = s->rate();
        else if (auto* c = dynamic_cast<const CheckingAccount*>(acc.get()))
            extra = c->overdraftLimit();

        out << "A " << acc->typeName() << ' ' << id << ' ' << acc->owner()
            << ' ' << acc->balance() << ' ' << extra << '\n';
        for (const auto& tx : acc->history()) {
            out << "T " << id << ' ' << toString(tx.kind) << ' ' << tx.amount
                << ' ' << tx.balanceAfter << ' ' << tx.note << '\n';
        }
    }
}

void Bank::load(const std::string& path) {
    std::ifstream in(path);
    if (!in) throw BankError("cannot open file for reading: " + path);

    Bank fresh;   // اول همه را بساز؛ اگر خطا شد state اصلی سالم می‌ماند (strong-ish)

    std::string line;
    int lineno = 0;
    while (std::getline(in, line)) {
        ++lineno;
        std::istringstream ss(line);
        std::string tag;
        if (!(ss >> tag) || tag.empty() || tag[0] == '#') continue;   // خط خالی/کامنت

        if (tag == "A") {
            std::string type, id, owner;
            double balance, extra = 0.0;
            if (!(ss >> type >> id >> owner >> balance))
                throw BankError("bad account line " + std::to_string(lineno));
            ss >> extra;   // اختیاری
            // موجودی منفی (حساب جاری در overdraft) مجاز است؛ ctor با ۰ می‌سازیم
            // و بعد balance واقعی را force می‌کنیم
            double safeBalance = balance < 0 ? 0.0 : balance;
            Account& acc = fresh.createAccount(
                type == "Savings" ? "savings" : "checking",
                id, owner, safeBalance, extra);
            if (balance < 0) acc.forceBalance(balance);
        } else if (tag == "T") {
            std::string id, kindStr;
            double amount, after;
            if (!(ss >> id >> kindStr >> amount >> after))
                throw BankError("bad transaction line " + std::to_string(lineno));
            std::string note;
            std::getline(ss, note);   // بقیهٔ خط = توضیح (می‌تواند فاصله داشته باشد)

            Account* acc = fresh.find(id);
            if (!acc) throw BankError("transaction for unknown id line " + std::to_string(lineno));
            // بازسازی مستقیم تاریخچه (external persistence path)
            acc->forceBalance(after);
            acc->forceHistory(kindStr, amount, after, note);
        } else {
            throw BankError("unknown tag '" + tag + "' line " + std::to_string(lineno));
        }
    }

    accounts_ = std::move(fresh.accounts_);   // فقط در پایان: state جدید نصب می‌شود
}

} // namespace bankpp
