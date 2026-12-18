// درس ۱۷: Exceptions — مدیریت خطا به سبک C++
// ==============================================
// throw برای پرتاب، try/catch برای گرفتن. همیشه exception را با const& بگیرید
// و سلسله‌مراتب کلاس خطای خودتان را از std::exception بسازید.
// (در C++ مدرن: exception برای «حالت استثنایی»، optional/expected برای مقادیر)
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_17 examples/17_exceptions.cpp && /tmp/ex_17

#include <iostream>
#include <stdexcept>
#include <string>
#include <vector>

// سلسله‌مراتب خطای اختصاصی — دقیقاً مثل فایل زمینه (Exception System #15)
class AppError : public std::runtime_error {
public:
    int code;
    explicit AppError(const std::string& msg, int code_ = 400)
        : std::runtime_error(msg), code(code_) {}
};

class ValidationError : public AppError {
public:
    explicit ValidationError(const std::string& msg)
        : AppError(msg, 422) {}
};

class AuthError : public AppError {
public:
    explicit AuthError(const std::string& msg)
        : AppError(msg, 401) {}
};

// تابعی که خطا پرتاب می‌کند
double divide(double a, double b) {
    if (b == 0) throw std::invalid_argument("تقسیم بر صفر!");
    return a / b;
}

void validateAge(int age) {
    if (age < 0)     throw ValidationError("سن نمی‌تواند منفی باشد");
    if (age > 150)   throw ValidationError("سن غیرمنطقی است");
}

int main() {
    // گرفتن نوع مشخص
    try {
        std::cout << "10 / 2 = " << divide(10, 2) << "\n";
        std::cout << "10 / 0 = " << divide(10, 0) << "\n";   // پرتاب می‌شود
    } catch (const std::invalid_argument& e) {
        std::cout << "خطا: " << e.what() << "\n";
    }

    // سلسله‌مراتب: از خاص به عمومی می‌گیریم
    try {
        validateAge(-5);
    } catch (const AuthError& e) {
        std::cout << "خطای احراز: " << e.what() << " (کد " << e.code << ")\n";
    } catch (const ValidationError& e) {
        std::cout << "خطای اعتبارسنجی: " << e.what() << " (کد " << e.code << ")\n";
    } catch (const AppError& e) {
        std::cout << "خطای اپ: " << e.what() << "\n";
    } catch (const std::exception& e) {
        std::cout << "خطای عمومی: " << e.what() << "\n";
    }

    // همه‌گیر ... که در C++ گیرنده‌ی هر چیز است (هرиса استفاده نشود)
    try {
        throw std::string("یک رشته به‌عنوان exception — کار بد!");
    } catch (const std::string& s) {
        std::cout << "گرفته شد (ولی همیشه exception object پرتاب کنید): " << s << "\n";
    }

    // نکته مهم: مخرب‌های محلی حین unwind شدن پشته اجرا می‌شوند (RAII نجات می‌دهد)
    try {
        std::vector<int> big(1000);   // حافظه در پشته محلی
        big.at(5000) = 1;             // out_of_range پرتاب می‌شود
    } catch (const std::out_of_range& e) {
        std::cout << "out_of_range: " << e.what() << " — بافر خودش آزاد شد (RAII)\n";
    }

    // noexcept: قول «این تابع خطا پرتاب نمی‌کند»
    auto safeAdd = [](int x, int y) noexcept { return x + y; };
    std::cout << "safeAdd(2,3) = " << safeAdd(2, 3) << "\n";

    return 0;
}
