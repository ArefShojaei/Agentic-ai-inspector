// json.hpp — کتابخانهٔ JSON سبک با std::variant بازگشتی
// مفاهیم: recursive descent parser، variant/visit، RAII، string_view، exception با موقعیت خطا
#pragma once

#include <cstddef>
#include <map>
#include <memory>
#include <optional>
#include <string>
#include <string_view>
#include <utility>
#include <variant>
#include <vector>

namespace jsonlite {

class Json;   // forward declaration — نوع بازگشتی

// object: vector از pair — ترتیب درج حفظ می‌شود و نوع ناقص در vector مجاز است
using JsonArray  = std::vector<Json>;
using JsonObject = std::vector<std::pair<std::string, Json>>;

// ------------------------------------------------------------
// خطای پارس با شمارهٔ خط/ستون
struct ParseError {
    std::size_t line   = 0;
    std::size_t column = 0;
    std::string message;

    // پیام قابل‌چاپ برای انسان
    [[nodiscard]] std::string formatted() const;
};

// exception wrapper برای مسیرهایی که throw را ترجیح می‌دهند
class JsonParseError : public ParseError {
public:
    explicit JsonParseError(ParseError e) : ParseError(std::move(e)) {}
};

// ------------------------------------------------------------
// خودِ مقدار JSON
class Json {
public:
    using Value = std::variant<std::nullptr_t, bool, double, long long,
                               std::string, JsonArray, JsonObject>;

    // ---- construction ----
    Json() = default;                                   // null
    Json(std::nullptr_t) {}
    Json(bool b) : value_(b) {}
    Json(int i) : value_(static_cast<long long>(i)) {}
    Json(long long i) : value_(i) {}
    Json(double d) : value_(d) {}
    Json(const char* s) : value_(std::string(s)) {}
    Json(std::string s) : value_(std::move(s)) {}
    Json(JsonArray a) : value_(std::move(a)) {}
    Json(JsonObject o) : value_(std::move(o)) {}

    // rule of zero: همهٔ اعضا RAII — copy/move پیش‌فرض و درست

    // ---- پارس ----
    // exception در ورودی خراب؛ پیام با خط/ستون
    static Json parse(std::string_view text);
    static Json parseFile(const std::string& path);   // خطای فایل هم JsonParseError می‌شود

    // نسخهٔ بدون exception: خالی برگرداندن در خطا
    static std::optional<Json> tryParse(std::string_view text, ParseError* err = nullptr);

    // ---- serialization ----
    [[nodiscard]] std::string dump(int indent = -1) const;   // -1 = compact
    // indent >= 0 → pretty با آن تعداد فاصله در هر سطح

    // ---- type query ----
    [[nodiscard]] bool isNull()   const { return std::holds_alternative<std::nullptr_t>(value_); }
    [[nodiscard]] bool isBool()   const { return std::holds_alternative<bool>(value_); }
    [[nodiscard]] bool isNumber() const;
    [[nodiscard]] bool isString() const { return std::holds_alternative<std::string>(value_); }
    [[nodiscard]] bool isArray()  const { return std::holds_alternative<JsonArray>(value_); }
    [[nodiscard]] bool isObject() const { return std::holds_alternative<JsonObject>(value_); }

    [[nodiscard]] const char* typeName() const;   // "null" / "bool" / ...

    // ---- دسترسی (شبه-STL) ----
    // پرتاب std::bad_variant_access در نوع اشتباه
    [[nodiscard]] bool        asBool()   const { return std::get<bool>(value_); }
    [[nodiscard]] double      asDouble() const;
    [[nodiscard]] long long   asInt()    const;
    [[nodiscard]] const std::string& asString() const { return std::get<std::string>(value_); }
    [[nodiscard]] std::string&       asString()       { return std::get<std::string>(value_); }

    [[nodiscard]] const JsonArray&  asArray()  const { return std::get<JsonArray>(value_); }
    [[nodiscard]] JsonArray&        asArray()        { return std::get<JsonArray>(value_); }
    [[nodiscard]] const JsonObject& asObject() const { return std::get<JsonObject>(value_); }
    [[nodiscard]] JsonObject&       asObject()       { return std::get<JsonObject>(value_); }

    // ---- object/array API ----
    // element دسترسی؛ در object اگر کلید نبود به null تبدیل و برمی‌گرداند (مثل jsoncpp)
    [[nodiscard]] const Json& operator[](std::string_view key) const;
    Json&       operator[](std::string_view key);

    // array: خارج از محدوده → std::out_of_range
    [[nodiscard]] const Json& at(std::size_t index) const;
    Json&       at(std::size_t index);
    // object: کلید نبود → std::out_of_range
    [[nodiscard]] const Json& at(std::string_view key) const;
    Json&       at(std::string_view key);

    // درج/ساخت درجا (مثل emplace STL)
    template <typename J>
    Json& emplace(std::string_view key, J&& value) {         // object
        becomeObjectIfNot();
        auto& obj = asObject();
        for (auto& [k, v] : obj)
            if (k == key) { v = Json(std::forward<J>(value)); return v; }
        obj.emplace_back(std::string(key), Json(std::forward<J>(value)));
        return obj.back().second;
    }
    template <typename J>
    Json& emplace_back(J&& value) {                           // array
        becomeArrayIfNot();
        return asArray().emplace_back(std::forward<J>(value));
    }
    Json& emplace_back();                                    // null → آرایه + عنصر null

    [[nodiscard]] std::size_t size() const;                  // عناصر/کلیدها؛ برای غیر container صفر
    [[nodiscard]] bool empty() const { return size() == 0; }
    [[nodiscard]] bool contains(std::string_view key) const; // فقط object

    // تبدیل به null/object/array برای ساخت incremental
    void becomeObject() { value_ = JsonObject{}; }
    void becomeArray()  { value_ = JsonArray{}; }
    void becomeObjectIfNot() { if (!isObject()) value_ = JsonObject{}; }
    void becomeArrayIfNot()  { if (!isArray())  value_ = JsonArray{};  }

    // ---- معادل‌سازی منطقی ----
    [[nodiscard]] bool operator==(const Json& other) const;
    [[nodiscard]] bool operator!=(const Json& other) const { return !(*this == other); }

    // ---- دسترسی به variant خام (برای std::visit) ----
    [[nodiscard]] const Value& raw() const { return value_; }
    Value& raw() { return value_; }

    // ---- جستجو با مسیر نقطه‌ای مثل "a.b[0].c" ----
    // خالی برگرداندن اگر مسیر ناموجود بود؛ parts جدا‌شده از قبل
    [[nodiscard]] const Json* findPath(std::string_view path) const;

private:
    Value value_ = nullptr;
};

// ------------------------------------------------------------
// جزئیات پیاده‌سازی parser (deterministic recursive descent)
namespace detail {

class Parser {
public:
    explicit Parser(std::string_view text) : text_(text) {}

    // ورودی کامل را می‌پارسد؛ فقط whitespace بعد از مقدار مجاز است
    Json parseDocument();

private:
    std::string_view text_;
    std::size_t pos_   = 0;
    std::size_t line_  = 1;
    std::size_t col_   = 1;

    [[noreturn]] void fail(std::string message);
    [[nodiscard]] char peek() const;          // '\0' در پایان
    char advance();
    void skipWhitespace();
    void expect(char c, std::string_view what);

    Json parseValue();
    Json parseString();
    Json parseNumber();
    Json parseArray();
    Json parseObject();
    Json parseLiteral(std::string_view word, Json value);
};

} // namespace detail

} // namespace jsonlite
