// logger.hpp — RAII Logger (#26 Logger / #17-18 Audit)
// =======================================================
// یک logger سبک با RAII: هر «تراکنش» (Request scope) یک ScopedTrace می‌سازد
// که در مخرب خودش زمان سپری‌شده را ثبت می‌کند — نشتی منبع غیرممکن است.
// یک audit trail جدا برای رویدادهای امنیتی نگه می‌داریم.
#pragma once

#include <chrono>
#include <ctime>
#include <iostream>
#include <mutex>
#include <string>
#include <vector>

namespace minifw {

class Logger {
    mutable std::mutex mtx_;
    mutable std::vector<std::string> auditTrail_;   // رویدادهای امنیتی (#17 Audit)
public:
    void info(const std::string& msg) const {
        std::lock_guard<std::mutex> lock(mtx_);
        std::cout << "[LOG] " << msg << "\n";
    }
    void warn(const std::string& msg) const {
        std::lock_guard<std::mutex> lock(mtx_);
        std::cout << "[WARN] " << msg << "\n";
    }
    void error(const std::string& msg) const {
        std::lock_guard<std::mutex> lock(mtx_);
        std::cout << "[ERROR] " << msg << "\n";
    }
    void audit(const std::string& event) const {   // ثبت رویداد امنیتی
        std::lock_guard<std::mutex> lock(mtx_);
        auditTrail_.push_back(event);
    }
    const std::vector<std::string>& auditTrail() const { return auditTrail_; }

    // timestamp قابل چاپ (HH:MM:SS)
    static std::string now() {
        auto t = std::chrono::system_clock::now();
        std::time_t tt = std::chrono::system_clock::to_time_t(t);
        char buf[16];
        std::tm tmv{};
        localtime_r(&tt, &tmv);
        std::strftime(buf, sizeof(buf), "%H:%M:%S", &tmv);
        return buf;
    }
};

// RAII trace: در سازنده شروع می‌شود، در مخرب زمان را گزارش می‌کند
class ScopedTrace {
    const Logger& logger_;
    std::string label_;
    std::chrono::steady_clock::time_point start_;
public:
    ScopedTrace(const Logger& logger, std::string label)
        : logger_(logger), label_(std::move(label)),
          start_(std::chrono::steady_clock::now()) {}

    ScopedTrace(const ScopedTrace&) = delete;
    ScopedTrace& operator=(const ScopedTrace&) = delete;

    ~ScopedTrace() {
        auto ms = std::chrono::duration_cast<std::chrono::milliseconds>(
                      std::chrono::steady_clock::now() - start_).count();
        logger_.info(label_ + " کامل شد در " + std::to_string(ms) + "ms");
    }
};

} // namespace minifw
