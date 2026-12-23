// toycc — کامپایلر + VM زبان Toy
// common.hpp — تعریف‌های مشترک: خطاها و خروجی استاندارد
#pragma once

#include <cstdio>
#include <string>
#include <vector>

namespace toycc {

// کدهای خروج استاندارد کامپایلرها (sysexits.h)
enum class ExitCode : int {
    Ok = 0,
    CompileError = 65,   // DATAERR: خطای کامپایل/پارس
    RuntimeError = 70,   // SOFTWARE: خطای زمان اجرا
};

// یک خطای گزارش‌شده (lexer/parser/resolver)
struct Diagnostic {
    int line = 0;
    std::string message;
};

// جمع‌آوری و چاپ خطاها
class ErrorReporter {
public:
    void error(int line, std::string msg) {
        errors_.push_back({line, std::move(msg)});
    }
    [[nodiscard]] bool hadError() const { return !errors_.empty(); }
    [[nodiscard]] const std::vector<Diagnostic>& errors() const { return errors_; }

    void printAll(const char* stage) const {
        for (const auto& e : errors_)
            std::fprintf(stderr, "[toycc:%s] خط %d: %s\n", stage, e.line, e.message.c_str());
    }
    void clear() { errors_.clear(); }
private:
    std::vector<Diagnostic> errors_;
};

} // namespace toycc
