// درس ۲۵: Repository Pattern (#128) — کلاس مجرد + پیاده‌سازی template
// =====================================================================
// Repository یک «قرارداد داده» است: بقیه‌ی برنامه فقط با interface کار می‌کند و
// نمی‌داند پشت آن memory است یا دیتابیس. یک interface مجرد + دو پیاده‌سازی
// (InMemory و با قابلیت فقط‌خواندنی/لاگ‌گیر) که قابل تعویض‌اند.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_25 examples/25_repository.cpp && /tmp/ex_25

#include <iostream>
#include <algorithm>
#include <functional>
#include <map>
#include <memory>
#include <optional>
#include <string>
#include <vector>

struct Article {
    int id;
    std::string title;
    bool published = false;
};

// ---- قرارداد (interface) — کلاس مجرد ----
class ArticleRepository {
public:
    virtual ~ArticleRepository() = default;
    virtual Article save(const Article& a) = 0;
    virtual std::optional<Article> findById(int id) const = 0;
    virtual std::vector<Article> findAll() const = 0;
    virtual bool update(int id, const std::function<void(Article&)>& mutator) = 0;
    virtual bool remove(int id) = 0;
};

// ---- پیاده‌سازی In-Memory ----
class InMemoryArticleRepository : public ArticleRepository {
    std::map<int, Article> store_;
    int nextId_ = 1;

public:
    Article save(const Article& a) override {
        Article saved = a;
        saved.id = nextId_++;
        store_[saved.id] = saved;
        return saved;
    }
    std::optional<Article> findById(int id) const override {
        auto it = store_.find(id);
        if (it == store_.end()) return std::nullopt;
        return it->second;
    }
    std::vector<Article> findAll() const override {
        std::vector<Article> all;
        for (const auto& [id, a] : store_) all.push_back(a);
        return all;
    }
    bool update(int id, const std::function<void(Article&)>& mutator) override {
        auto it = store_.find(id);
        if (it == store_.end()) return false;
        mutator(it->second);
        return true;
    }
    bool remove(int id) override { return store_.erase(id) > 0; }
};

// ---- Decorator: Repository با لاگ — همان interface، رفتار اضافه ----
class LoggingRepository : public ArticleRepository {
    std::unique_ptr<ArticleRepository> inner_;
public:
    explicit LoggingRepository(std::unique_ptr<ArticleRepository> inner)
        : inner_(std::move(inner)) {}

    Article save(const Article& a) override {
        std::cout << "  [repo-log] save: " << a.title << "\n";
        return inner_->save(a);
    }
    std::optional<Article> findById(int id) const override {
        std::cout << "  [repo-log] findById(" << id << ")\n";
        return inner_->findById(id);
    }
    std::vector<Article> findAll() const override {
        std::cout << "  [repo-log] findAll\n";
        return inner_->findAll();
    }
    bool update(int id, const std::function<void(Article&)>& m) override {
        std::cout << "  [repo-log] update(" << id << ")\n";
        return inner_->update(id, m);
    }
    bool remove(int id) override {
        std::cout << "  [repo-log] remove(" << id << ")\n";
        return inner_->remove(id);
    }
};

// سرویس فقط به interface وابسته است — نه به پیاده‌سازی (DI)
class ArticleService {
    ArticleRepository& repo_;
public:
    explicit ArticleService(ArticleRepository& repo) : repo_(repo) {}
    void publish(int id) {
        bool ok = repo_.update(id, [](Article& a) { a.published = true; });
        std::cout << (ok ? "منتشر شد" : "پیدا نشد") << "\n";
    }
};

int main() {
    //Composition root: پیاده‌سازی را اینجا انتخاب می‌کنیم
    LoggingRepository repo(std::make_unique<InMemoryArticleRepository>());

    Article a1 = repo.save(Article{0, "آموزش C++", false});
    Article a2 = repo.save(Article{0, "معماری نرم‌افزار", false});
    std::cout << "ساخته شد: id=" << a1.id << " و id=" << a2.id << "\n";

    auto found = repo.findById(a1.id);
    if (found) std::cout << "پیدا شد: " << found->title << "\n";

    ArticleService service(repo);
    service.publish(a1.id);

    for (const auto& a : repo.findAll())
        std::cout << "مقاله " << a.id << ": " << a.title
                  << (a.published ? " [منتشرشده]" : " [پیش‌نویس]") << "\n";

    repo.remove(a2.id);
    std::cout << "بعد از حذف، تعداد: " << repo.findAll().size() << "\n";

    return 0;
}
