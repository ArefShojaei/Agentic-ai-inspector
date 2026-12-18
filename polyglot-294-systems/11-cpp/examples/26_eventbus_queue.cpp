// درس ۲۶: Event Bus و Queue با Retry (#11-13, #169, #170, #174)
// =================================================================
// دو الگوی مکمل:
//  - Event Bus (Observer): تولیدکننده رویداد را منتشر می‌کند، شنونده‌ها واکنش نشان می‌دهند.
//  - Queue با Retry: کارهای سنگین را کنار می‌گذاریم و worker با تلاش مجدد اجرا می‌کند.
// هر دو با std::function listeners — بدون هیچ وابستگی خارجی.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_26 examples/26_eventbus_queue.cpp && /tmp/ex_26

#include <iostream>
#include <functional>
#include <map>
#include <random>
#include <string>
#include <vector>

// ================= Event Bus =================
class EventBus {
    std::map<std::string, std::vector<std::function<void(const std::string&)>>> listeners_;

public:
    void on(const std::string& event, std::function<void(const std::string&)> handler) {
        listeners_[event].push_back(std::move(handler));
    }
    void emit(const std::string& event, const std::string& payload) const {
        auto it = listeners_.find(event);
        if (it == listeners_.end()) return;
        for (const auto& h : it->second) h(payload);   // همه شنونده‌ها
    }
};

// ================= Queue با Retry =================
struct Job {
    int id;
    std::string name;
    std::function<bool()> task;      // false یعنی شکست → retry
    int attempts = 0;
    static constexpr int MAX_RETRIES = 3;
};

class JobQueue {
    std::vector<Job> jobs_;
    int nextId_ = 1;
    int completed_ = 0, failed_ = 0;

public:
    void push(const std::string& name, std::function<bool()> task) {
        jobs_.push_back({nextId_++, name, std::move(task)});
    }

    // worker: همه jobها را پردازش می‌کند؛ در صورت شکست تا MAX_RETRIES دوباره
    void processAll() {
        std::mt19937 rng(42);   // seed ثابت برای خروجی تکرارپذیر
        std::vector<Job> pending = std::move(jobs_);
        jobs_.clear();
        while (!pending.empty()) {
            std::vector<Job> retryLater;
            for (auto& job : pending) {
                ++job.attempts;
                bool ok = job.task();
                if (ok) {
                    ++completed_;
                    std::cout << "  [queue] job#" << job.id << " «" << job.name
                              << "» در تلاش " << job.attempts << " موفق شد\n";
                } else if (job.attempts >= Job::MAX_RETRIES) {
                    ++failed_;
                    std::cout << "  [queue] job#" << job.id << " «" << job.name
                              << "» بعد از " << job.attempts << " تلاش رها شد (dead letter)\n";
                } else {
                    std::cout << "  [queue] job#" << job.id << " «" << job.name
                              << "» شکست خورد؛ برای تلاش مجدد صف شد\n";
                    retryLater.push_back(job);
                }
            }
            pending = std::move(retryLater);
        }
        std::cout << "  [queue] خلاصه: " << completed_ << " موفق، " << failed_ << " شکست\n";
        (void)rng;   // (در نسخه واقعی برای jitter بین تلاش‌ها استفاده می‌شود)
    }
};

int main() {
    // ---------- Event Bus ----------
    EventBus bus;
    int welcomeEmails = 0;

    bus.on("user.registered", [&](const std::string& name) {
        ++welcomeEmails;
        std::cout << "  [listener] ایمیل خوش‌آمد به " << name << "\n";
    });
    bus.on("user.registered", [](const std::string& name) {
        std::cout << "  [listener] ثبت در audit log: " << name << "\n";
    });
    bus.on("article.published", [](const std::string& title) {
        std::cout << "  [listener] اطلاع‌رسانی انتشار: " << title << "\n";
    });

    std::cout << "== انتشار رویدادها ==\n";
    bus.emit("user.registered", "سارا");
    bus.emit("article.published", "آموزش C++");
    bus.emit("unknown.event", "…");          // شنونده‌ای نیست — بی‌صدا
    std::cout << "ایمیل‌های ارسال‌شده: " << welcomeEmails << "\n\n";

    // ---------- Queue با Retry ----------
    std::cout << "== پردازش صف ==\n";
    JobQueue queue;
    int emailTryCount = 0;

    queue.push("send-email", [&emailTryCount]() {
        // سرویس بیرونی: تا تلاش سوم جواب نمی‌دهد (شبیه‌سازی)
        return ++emailTryCount >= 3;
    });
    queue.push("resize-image", []() { return true; });     // همیشه موفق
    queue.push("broken-job",  []() { return false; });     // همیشه شکست

    queue.processAll();

    return 0;
}
