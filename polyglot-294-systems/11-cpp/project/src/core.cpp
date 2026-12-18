// core.cpp — پیاده‌سازی helper های پایه (slug و pagination)
// ============================================================
#include "core.hpp"

#include <algorithm>
#include <cctype>

namespace minifw {

std::string makeSlug(const std::string& title) {
    std::string slug;
    bool lastDash = true;   // جلوگیری از -- در ابتدا
    for (unsigned char ch : title) {
        if (std::isalnum(ch)) {
            slug += static_cast<char>(std::tolower(ch));
            lastDash = false;
        } else if (!lastDash) {
            slug += '-';
            lastDash = true;
        }
        // حروف فارسی (بایت‌های بالای 127) حذف می‌شوند؛ برای slug واقعی
        // از کتابخانه unicode استفاده می‌شود — اینجا نسخه ساده کافی است
    }
    while (!slug.empty() && slug.back() == '-') slug.pop_back();
    if (slug.empty()) slug = "item";
    return slug;
}

Paginated paginate(const std::vector<std::string>& all, int page, int perPage) {
    if (perPage <= 0) perPage = 5;
    if (page <= 0) page = 1;
    int total = static_cast<int>(all.size());
    int totalPages = (total + perPage - 1) / perPage;
    if (totalPages == 0) totalPages = 1;

    int start = (page - 1) * perPage;
    Paginated result;
    result.page = page;
    result.perPage = perPage;
    result.total = total;
    result.totalPages = totalPages;
    for (int i = start; i < total && i < start + perPage; ++i)
        result.items.push_back(all[i]);
    return result;
}

} // namespace minifw
