// container.hpp — Service Container (#7) و DI (#8)
// ====================================================
// Container singleton سرویس‌ها را نگه می‌دارد و همه اجزای برنامه از آن
// وابستگی‌هایشان را می‌گیرند (Inversion of Control). در این پروژه سرویس‌ها
// در App ایجاد و سیمی‌جویی می‌شوند و Container نقش رجیستری تایپ-امن را دارد.
#pragma once

#include <any>
#include <functional>
#include <map>
#include <memory>
#include <stdexcept>
#include <string>
#include <typeindex>

namespace minifw {

class Container {
    std::map<std::string, std::shared_ptr<void>> named_;

public:
    // ثبت/به‌روزرسانی یک سرویس singleton با نام مستعار
    template <typename T>
    void bind(const std::string& name, std::shared_ptr<T> service) {
        named_[name] = std::move(service);
    }

    // دریافت سرویس با نام — type-safe
    template <typename T>
    std::shared_ptr<T> resolve(const std::string& name) const {
        auto it = named_.find(name);
        if (it == named_.end())
            throw std::runtime_error("سرویس ثبت نشده: " + name);
        return std::static_pointer_cast<T>(it->second);
    }

    bool has(const std::string& name) const { return named_.count(name) > 0; }

    size_t size() const { return named_.size(); }
};

} // namespace minifw
