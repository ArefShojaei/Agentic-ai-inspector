// repository.hpp — Repository مجرد (#128) + SoftDelete (#147) + Event Bus (#11-13)
// ==================================================================================
// قرارداد داده: کل برنامه فقط با این interface کار می‌کند؛ پیاده‌سازی فعلی
// In-Memory است ولی با SQLite/فایل قابل تعویض است بدون تغییر خط دیگر کد.
#pragma once

#include <functional>
#include <map>
#include <memory>
#include <optional>
#include <string>
#include <vector>

#include "core.hpp"

namespace minifw {

// ---- مدل مقاله (Article #57) ----
struct Article {
    int id = 0;
    std::string slug;             // Slug #72
    std::string title;
    std::string body;
    std::string author;
    bool published = false;
    int likes = 0;                // Like #61
    bool deleted = false;         // SoftDelete #147 — حذف نرم
};

// ---- مدل نظر (Comment #60) ----
struct Comment {
    int id = 0;
    int articleId = 0;
    std::string author;
    std::string text;
    bool moderated = false;       // Moderation #66 — تایید مدیر
    bool approved = false;
    bool deleted = false;
};

// ---- قرارداد Repository (کلاس مجرد) ----
template <typename T>
class Repository {
public:
    virtual ~Repository() = default;
    virtual T save(const T& entity) = 0;                       // درج با id جدید
    virtual std::optional<T> findById(int id) const = 0;      // یافتن (حذف‌شده‌ها نه)
    virtual std::vector<T> findAll() const = 0;                 // همه‌ی فعال‌ها
    virtual bool update(int id, const std::function<void(T&)>& mutator) = 0;
    virtual bool softDelete(int id) = 0;                       // حذف نرم #147
    virtual int count() const = 0;
};

// ---- پیاده‌سازی In-Memory (با SoftDelete) ----
template <typename T>
class InMemoryRepository : public Repository<T> {
protected:
    std::map<int, T> store_;
    int nextId_ = 1;

public:
    T save(const T& entity) override {
        T saved = entity;
        saved.id = nextId_++;
        store_[saved.id] = saved;
        return saved;
    }
    std::optional<T> findById(int id) const override {
        auto it = store_.find(id);
        if (it == store_.end() || it->second.deleted) return std::nullopt;
        return it->second;
    }
    std::vector<T> findAll() const override {
        std::vector<T> all;
        for (const auto& [id, e] : store_)
            if (!e.deleted) all.push_back(e);
        return all;
    }
    bool update(int id, const std::function<void(T&)>& mutator) override {
        auto it = store_.find(id);
        if (it == store_.end() || it->second.deleted) return false;
        mutator(it->second);
        return true;
    }
    bool softDelete(int id) override {
        auto it = store_.find(id);
        if (it == store_.end() || it->second.deleted) return false;
        it->second.deleted = true;
        return true;
    }
    int count() const override {
        int n = 0;
        for (const auto& [id, e] : store_) if (!e.deleted) ++n;
        return n;
    }
};

// ---- Event Bus (#11 Dispatcher / #12 Publisher / #13 Observer) ----
class EventBus {
    std::map<std::string, std::vector<std::function<void(const std::string&)>>> listeners_;

public:
    void on(const std::string& event, std::function<void(const std::string&)> handler) {
        listeners_[event].push_back(std::move(handler));
    }
    void emit(const std::string& event, const std::string& payload) const {
        auto it = listeners_.find(event);
        if (it != listeners_.end())
            for (const auto& h : it->second) h(payload);
    }
};

// ---- Queue (#169) با Job (#170) و Retry (#174) ----
struct Job {
    int id;
    std::string name;
    std::function<bool()> task;   // false → تلاش مجدد
    int attempts = 0;
    static constexpr int MAX_RETRIES = 3;
};

class JobQueue {
    std::vector<Job> jobs_;
    int nextId_ = 1;

public:
    void push(const std::string& name, std::function<bool()> task) {
        jobs_.push_back({nextId_++, name, std::move(task), 0});
    }
    bool empty() const { return jobs_.empty(); }

    void processAll() {   // worker ساده؛ در نسخه واقعی در thread جدا
        std::vector<Job> pending = std::move(jobs_);
        jobs_.clear();
        while (!pending.empty()) {
            std::vector<Job> retry;
            for (auto& job : pending) {
                ++job.attempts;
                if (job.task()) {
                    // موفق
                } else if (job.attempts < Job::MAX_RETRIES) {
                    retry.push_back(job);
                } else {
                    // dead-letter: بعد از ۳ تلاش رها می‌شود
                }
            }
            pending = std::move(retry);
        }
    }
};

} // namespace minifw
