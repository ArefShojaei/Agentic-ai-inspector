// account.h — تعریف کلاس پایهٔ حساب (abstract)
// مفاهیم: وراثت، virtual، override، [[nodiscard]]، rule of zero
#pragma once

#include <string>
#include <vector>

namespace bankpp {

// یک تراکنش در تاریخچهٔ حساب
struct Transaction {
    enum class Kind { Deposit, Withdraw, Interest, Fee } kind;
    double amount;               // همیشه مثبت؛ kind جهت را تعیین می‌کند
    double balanceAfter;         // موجودی بعد از اعمال
    std::string note;            // توضیح اختیاری
};

// کلاس پایهٔ abstract — رابط مشترک همهٔ حساب‌ها
class Account {
public:
    Account(std::string id, std::string owner, double initialBalance);

    virtual ~Account() = default;                 // حیاتی: delete از طریق pointer پایه
    Account(const Account&) = default;            // rule of zero: اعضا RAII هستند
    Account& operator=(const Account&) = default;
    Account(Account&&) noexcept = default;
    Account& operator=(Account&&) noexcept = default;

    // ---- API مشترک ----
    // واریز: همیشه مجاز — مقدار مثبت
    [[nodiscard]] bool deposit(double amount, const std::string& note = {});

    // برداشت: قوانینش به نوع حساب وابسته است → pure virtual
    [[nodiscard]] virtual bool withdraw(double amount, const std::string& note = {}) = 0;

    // به‌روزرسانی ماهانه (سود/کارمزد) — رفتار متفاوت در هر نوع حساب
    virtual void applyMonthly() = 0;

    // نام نوع برای گزارش‌ها
    [[nodiscard]] virtual std::string typeName() const = 0;

    // هر ماه که می‌گذرد، شمارنده را جلو می‌بریم (در applyMonthly استفاده می‌شود)
    void tickMonth() { ++monthsPassed_; }

    // ---- getterها (const → روی شیء فقط-خواندنی هم callable) ----
    [[nodiscard]] const std::string& id() const { return id_; }
    [[nodiscard]] const std::string& owner() const { return owner_; }
    [[nodiscard]] double balance() const { return balance_; }
    [[nodiscard]] const std::vector<Transaction>& history() const { return history_; }
    [[nodiscard]] int monthsPassed() const { return monthsPassed_; }

    // ---- persistence helpers (برای load) ----
    // بازسازی مستقیم state از فایل — خارج از فرآیند عادی API (internal use)
    void forceBalance(double b) { balance_ = b; }
    void forceHistory(const std::string& kindStr, double amount, double after,
                      const std::string& note);

    // ثبت در تاریخچه — protected: فقط خودِ کلاس‌های مشتق صدا می‌زنند
protected:
    void record(Transaction::Kind kind, double amount, const std::string& note);

    double balance_;      // موجودی فعلی

private:
    std::string id_;      // شمارهٔ حساب (کلید یکتا)
    std::string owner_;   // نام صاحب حساب
    std::vector<Transaction> history_;
    int monthsPassed_ = 0;
};

// نام قابل‌چاپ برای هر نوع تراکنش
const char* toString(Transaction::Kind kind);

} // namespace bankpp
