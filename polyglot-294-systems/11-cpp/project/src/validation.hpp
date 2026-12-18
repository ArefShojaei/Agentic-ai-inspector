// validation.hpp — Data Validation (#134)
// ===========================================
// Validator با قواعد قابل ترکیب: required, minLength, isEmail, isNumeric, equals.
// نتیجه: either موفق یا «کیف خطاها» که به 422 تبدیل می‌شود.
#pragma once

#include <algorithm>
#include <cctype>
#include <functional>
#include <map>
#include <string>
#include <vector>

#include "core.hpp"

namespace minifw {

using Rule = std::function<std::string(const std::string&)>;   // "" یعنی سالم
using Errors = std::map<std::string, std::string>;             // field → اولین خطا

namespace rules {

inline Rule required() {
    return [](const std::string& v) {
        return v.empty() ? std::string("الزامی است") : std::string();
    };
}
inline Rule minLength(size_t min) {
    return [min](const std::string& v) {
        return v.size() < min
            ? ("حداقل " + std::to_string(min) + " کاراکتر") : std::string();
    };
}
inline Rule maxLength(size_t max) {
    return [max](const std::string& v) {
        return v.size() > max
            ? ("حداکثر " + std::to_string(max) + " کاراکتر") : std::string();
    };
}
inline Rule isEmail() {
    return [](const std::string& v) {
        size_t at = v.find('@');
        if (at == std::string::npos || at == 0) return std::string("ایمیل نامعتبر");
        if (v.find('.', at) == std::string::npos) return std::string("دامنه ایمیل نامعتبر");
        return std::string();
    };
}
inline Rule isNumeric() {
    return [](const std::string& v) {
        return (!v.empty() && std::all_of(v.begin(), v.end(),
                [](unsigned char c) { return std::isdigit(c); }))
            ? std::string() : std::string("باید عددی باشد");
    };
}

} // namespace rules

class Validator {
    std::vector<std::pair<std::string, std::vector<Rule>>> fields_;

public:
    Validator& field(const std::string& name, std::initializer_list<Rule> rs) {
        fields_.emplace_back(name, std::vector<Rule>(rs));
        return *this;
    }

    // اعتبارسنجی داده؛ در صورت خطا ValidationError (→422) پرتاب می‌شود
    void validate(const std::map<std::string, std::string>& data) const {
        for (const auto& [name, ruleList] : fields_) {
            auto it = data.find(name);
            std::string value = (it != data.end()) ? it->second : "";
            for (const auto& rule : ruleList) {
                std::string err = rule(value);
                if (!err.empty())
                    throw ValidationError("[" + name + "] " + err);
            }
        }
    }
};

} // namespace minifw
