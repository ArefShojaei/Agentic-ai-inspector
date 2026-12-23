// main.cpp — CLI سیستم بانکی bankpp
// مفاهیم: منیوی CLI، exception handling در لایهٔ UI، string_view برای دستورها
#include "bank.h"
#include "checking_account.h"
#include "savings_account.h"

#include <iomanip>
#include <iostream>
#include <sstream>
#include <string>

using namespace bankpp;

namespace {

// ---- helpers خروجی ----
void printHeader(std::string_view title) {
    std::cout << "\n==== " << title << " ====\n";
}

void printAccount(const Account& acc) {
    std::cout << std::left << std::setw(12) << acc.id()
              << std::setw(20) << acc.owner()
              << std::setw(10) << acc.typeName()
              << std::right << std::fixed << std::setprecision(2)
              << std::setw(12) << acc.balance() << '\n';
}

void printHistory(const Account& acc) {
    std::cout << "تاریخچهٔ " << acc.id() << ":\n";
    if (acc.history().empty()) { std::cout << "  (خالی)\n"; return; }
    int n = 0;
    for (const auto& tx : acc.history()) {
        std::cout << "  " << std::setw(3) << ++n << ") "
                  << std::setw(9) << std::left << toString(tx.kind)
                  << std::setw(10) << std::right << tx.amount
                  << "  ->  " << tx.balanceAfter;
        if (!tx.note.empty()) std::cout << "   [" << tx.note << ']';
        std::cout << '\n';
    }
}

void printRanking(const Bank& bank) {
    printHeader("رتبه‌بندی حساب‌ها بر اساس موجودی");
    std::cout << std::left << std::setw(12) << "id"
              << std::setw(20) << "owner"
              << std::setw(10) << "type"
              << std::right << std::setw(12) << "balance" << '\n';
    std::cout << std::string(54, '-') << '\n';
    for (const auto& row : bank.rankedByBalance()) {
        std::cout << std::left << std::setw(12) << row.id
                  << std::setw(20) << row.owner
                  << std::setw(10) << row.type
                  << std::right << std::fixed << std::setprecision(2)
                  << std::setw(12) << row.balance << '\n';
    }
    std::cout << "جمع دارایی بانک: " << bank.totalAssets() << '\n';
}

// ---- دستورها: هر تابع true برمی‌گرداند تا برنامه ادامه یابد ----

bool cmdOpen(Bank& bank, std::istringstream& args) {
    std::string type, id, owner;
    double balance = 0, extra = 0;
    if (!(args >> type >> id >> owner >> balance)) {
        std::cout << "فرمت: open <savings|checking> <id> <owner> <balance> [rate|overdraft]\n";
        return true;
    }
    args >> extra;   // اختیاری
    try {
        Account& acc = bank.createAccount(type, id, owner, balance, extra);
        std::cout << "حساب ساخته شد: ";
        printAccount(acc);
    } catch (const BankError& e) {
        std::cerr << "خطا: " << e.what() << '\n';
    }
    return true;
}

bool cmdList(const Bank& bank) {
    if (bank.size() == 0) { std::cout << "هیچ حسابی ثبت نشده است.\n"; return true; }
    printRanking(bank);
    return true;
}

bool cmdDeposit(Bank& bank, std::istringstream& args) {
    std::string id, note;
    double amount;
    if (!(args >> id >> amount)) { std::cout << "فرمت: deposit <id> <amount> [note]\n"; return true; }
    std::getline(args, note);
    if (bank.find(id) && bank.at(id).deposit(amount, note))
        std::cout << "انجام شد. موجودی جدید: " << bank.at(id).balance() << '\n';
    else
        std::cout << "رد شد (مبلغ نامعتبر یا حساب ناشناخته).\n";
    return true;
}

bool cmdWithdraw(Bank& bank, std::istringstream& args) {
    std::string id, note;
    double amount;
    if (!(args >> id >> amount)) { std::cout << "فرمت: withdraw <id> <amount> [note]\n"; return true; }
    std::getline(args, note);
    try {
        if (bank.at(id).withdraw(amount, note))
            std::cout << "انجام شد. موجودی جدید: " << bank.at(id).balance() << '\n';
        else
            std::cout << "رد شد (سقف برداشت/overdraft).\n";
    } catch (const BankError& e) {
        std::cerr << "خطا: " << e.what() << '\n';
    }
    return true;
}

bool cmdHistory(Bank& bank, std::istringstream& args) {
    std::string id;
    if (!(args >> id)) { std::cout << "فرمت: history <id>\n"; return true; }
    try { printHistory(bank.at(id)); }
    catch (const BankError& e) { std::cerr << "خطا: " << e.what() << '\n'; }
    return true;
}

bool cmdMonth(Bank& bank) {
    bank.runMonth();
    std::cout << "یک ماه گذشت: سود/کارمزد اعمال شد.\n";
    printRanking(bank);
    return true;
}

bool cmdReport(Bank& bank) {
    printHeader("گزارش تراکنش‌های بزرگ (بیش از ۱۰۰۰)");
    auto txs = bank.collectTransactions(
        [](const std::string&, const Transaction& tx) { return tx.amount > 1000.0; });
    if (txs.empty()) { std::cout << "  (هیچ)\n"; return true; }
    for (const auto& [id, tx] : txs) {
        std::cout << "  " << id << " : " << toString(tx.kind)
                  << " " << tx.amount << "  [" << tx.note << "]\n";
    }
    return true;
}

bool cmdSave(const Bank& bank, std::istringstream& args) {
    std::string path;
    if (!(args >> path)) { std::cout << "فرمت: save <file>\n"; return true; }
    try { bank.save(path); std::cout << "ذخیره شد: " << path << '\n'; }
    catch (const BankError& e) { std::cerr << "خطا: " << e.what() << '\n'; }
    return true;
}

bool cmdLoad(Bank& bank, std::istringstream& args) {
    std::string path;
    if (!(args >> path)) { std::cout << "فرمت: load <file>\n"; return true; }
    try { bank.load(path); std::cout << "بارگذاری شد: " << bank.size() << " حساب\n"; }
    catch (const std::exception& e) { std::cerr << "خطا: " << e.what() << '\n'; }
    return true;
}

void printHelp() {
    std::cout <<
        "\nدستورها:\n"
        "  open <savings|checking> <id> <owner> <balance> [rate|overdraft]\n"
        "  list                       رتبه‌بندی + جمع دارایی\n"
        "  deposit <id> <amount> [note]\n"
        "  withdraw <id> <amount> [note]\n"
        "  history <id>\n"
        "  month                      اعمال سود/کارمزد ماهانه\n"
        "  report                     تراکنش‌های بزرگ\n"
        "  save <file> / load <file>\n"
        "  help / quit\n";
}

} // namespace

int main(int argc, char** argv) {
    Bank bank;

    // بارگذاری خودکار فایل داده اگر به‌عنوان argv داده شد
    if (argc > 1) {
        try {
            bank.load(argv[1]);
            std::cout << "از " << argv[1] << " " << bank.size() << " حساب بارگذاری شد.\n";
        } catch (const std::exception& e) {
            std::cerr << "بارگذاری اولیه ناموفق: " << e.what() << '\n';
            return 1;
        }
    }

    printHelp();
    std::string line;
    std::cout << "> ";
    while (std::getline(std::cin, line)) {
        std::istringstream ss(line);
        std::string cmd;
        if (!(ss >> cmd)) { std::cout << "> "; continue; }

        if (cmd == "quit" || cmd == "exit") break;
        else if (cmd == "help") printHelp();
        else if (cmd == "open")     cmdOpen(bank, ss);
        else if (cmd == "list")     cmdList(bank);
        else if (cmd == "deposit")  cmdDeposit(bank, ss);
        else if (cmd == "withdraw") cmdWithdraw(bank, ss);
        else if (cmd == "history")  cmdHistory(bank, ss);
        else if (cmd == "month")    cmdMonth(bank);
        else if (cmd == "report")   cmdReport(bank);
        else if (cmd == "save")     cmdSave(bank, ss);
        else if (cmd == "load")     cmdLoad(bank, ss);
        else std::cout << "دستور ناشناخته (help را ببینید)\n";

        std::cout << "> ";
    }
    std::cout << "خداحافظ!\n";
    return 0;
}
