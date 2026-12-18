// درس ۲۳: Validation System (#134) — اعتبارسنجی با قواعد
// ========================================================
// یک Validator کوچک: قواعد (required, min, email, ...) را روی فیلدها اعمال
// می‌کند و «کیف خطاها» (errors bag) برمی‌گرداند — دقیقاً مثل validation فریم‌ورک‌ها.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_23 examples/23_validation.cpp && /tmp/ex_23

#include <iostream>
#include <functional>
#include <map>
#include <string>
#include <vector>
#include <algorithm>

using Rule = std::function<std::string(const std::string&)>;  // "" یعنی بدون خطا
using Errors = std::map<std::string, std::vector<std::string>>;

// ---- قواعد آماده (هرکدام پیام خطا یا "" برمی‌گردانند) ----
Rule required() {
    return [](const std::string& v) -> std::string {
        return v.empty() ? "این فیلد الزامی است" : "";
    };
}
Rule minLength(size_t min) {
    return [min](const std::string& v) -> std::string {
        return v.size() < min ? ("حداقل " + std::to_string(min) + " کاراکتر") : "";
    };
}
Rule isEmail() {
    return [](const std::string& v) -> std::string {
        if (v.find('@') == std::string::npos) return "فرمت ایمیل نامعتبر است";
        if (v.find('.') == std::string::npos) return "دامنه ایمیل نامعتبر است";
        return "";
    };
}
Rule isNumeric() {
    return [](const std::string& v) -> std::string {
        return (!v.empty() &&
                std::all_of(v.begin(), v.end(), ::isdigit))
               ? "" : "باید فقط عدد باشد";
    };
}

class Validator {
    std::map<std::string, std::vector<Rule>> fieldRules_;

public:
    Validator& field(const std::string& name, std::initializer_list<Rule> rules) {
        auto& vec = fieldRules_[name];
        for (const auto& r : rules) vec.push_back(r);
        return *this;                 // fluent API: زنجیره‌ای
    }

    Errors validate(const std::map<std::string, std::string>& data) const {
        Errors errors;
        for (const auto& [name, rules] : fieldRules_) {
            auto it = data.find(name);
            std::string value = (it != data.end()) ? it->second : "";
            for (const auto& rule : rules) {
                std::string msg = rule(value);
                if (!msg.empty()) errors[name].push_back(msg);
            }
        }
        return errors;
    }
};

void show(const std::string& title, const Errors& errors) {
    std::cout << title << "\n";
    if (errors.empty()) { std::cout << "  ✔ اعتبارسنجی موفق\n"; return; }
    for (const auto& [field, msgs] : errors)
        for (const auto& m : msgs)
            std::cout << "  ✘ [" << field << "] " << m << "\n";
    std::cout << "\n";
}

int main() {
    Validator v;
    v.field("name",  {required(), minLength(3)})
     .field("email", {required(), isEmail()})
     .field("age",   {required(), isNumeric()});

    // داده معتبر
    show("داده ۱ (معتبر):", v.validate({
        {"name", "سارا احمدی"}, {"email", "sara@site.com"}, {"age", "30"}}));

    // چند خطا همزمان → errors bag
    show("داده ۲ (چند خطا):", v.validate({
        {"name", "س"}, {"email", "not-an-email"}, {"age", "سی"}}));

    // فیلد جاافتاده
    show("داده ۳ (فیلد جاافتاده):", v.validate({{"email", "x@y.z"}}));

    return 0;
}
