// json.cpp — پیاده‌سازی jsonlite: parser بازگشتی + serializer + API شبه-STL
#include "json.hpp"

#include <cmath>
#include <charconv>
#include <cstdio>
#include <fstream>
#include <sstream>
#include <stdexcept>

namespace jsonlite {

// ============================================================
// ParseError
// ============================================================
std::string ParseError::formatted() const {
    std::ostringstream os;
    os << "line " << line << ", column " << column << ": " << message;
    return os.str();
}

// ============================================================
// Parser — recursive descent با tracking خط/ستون
// ============================================================
namespace detail {

char Parser::peek() const { return pos_ < text_.size() ? text_[pos_] : '\0'; }

char Parser::advance() {
    if (pos_ >= text_.size()) return '\0';
    const char c = text_[pos_++];
    if (c == '\n') { ++line_; col_ = 1; }   // شمارش خط/ستون واقعی
    else           { ++col_; }
    return c;
}

void Parser::fail(std::string message) {
    // موقعیت فعلی (اگر عقب‌ایم، یک قدم جلوتر گزارش می‌کنیم تا کاربر ببیند)
    throw JsonParseError(ParseError{line_, col_, std::move(message)});
}

void Parser::skipWhitespace() {
    while (true) {
        switch (peek()) {
            case ' ': case '\t': case '\n': case '\r':
                advance();
                continue;
            default:
                return;
        }
    }
}

void Parser::expect(char c, std::string_view what) {
    if (peek() != c) fail("expected '" + std::string(what) + "'");
    advance();
}

Json Parser::parseDocument() {
    skipWhitespace();
    if (peek() == '\0') fail("unexpected end of input (empty document?)");
    Json root = parseValue();
    skipWhitespace();
    if (peek() != '\0') fail("unexpected trailing content after JSON value");
    return root;
}

Json Parser::parseLiteral(std::string_view word, Json value) {
    // حرف اول قبلاً consume شده نیست — چک کامل کلمه
    for (std::size_t i = 0; i < word.size(); ++i) {
        if (peek() != word[i]) fail("invalid literal (did you mean \"" + std::string(word) + "\"?)");
        advance();
    }
    return value;
}

Json Parser::parseValue() {
    switch (peek()) {
        case '{': return parseObject();
        case '[': return parseArray();
        case '"': return parseString();
        case 't': return parseLiteral("true", Json(true));
        case 'f': return parseLiteral("false", Json(false));
        case 'n': return parseLiteral("null", Json(nullptr));
        case '\0': fail("unexpected end of input");
        default:
            if (peek() == '-' || (peek() >= '0' && peek() <= '9')) return parseNumber();
            fail(std::string("unexpected character '") + peek() + "'");
    }
    return Json();   // unreachable — برای ساکت‌کردن کامپایلر
}

Json Parser::parseNumber() {
    const std::size_t start = pos_;

    if (peek() == '-') advance();

    // integer part
    if (peek() == '0') {
        advance();
    } else if (peek() >= '1' && peek() <= '9') {
        while (peek() >= '0' && peek() <= '9') advance();
    } else {
        fail("invalid number: missing digits");
    }

    bool isDouble = false;

    // fraction
    if (peek() == '.') {
        isDouble = true;
        advance();
        if (!(peek() >= '0' && peek() <= '9')) fail("invalid number: missing digits after '.'");
        while (peek() >= '0' && peek() <= '9') advance();
    }

    // exponent
    if (peek() == 'e' || peek() == 'E') {
        isDouble = true;
        advance();
        if (peek() == '+' || peek() == '-') advance();
        if (!(peek() >= '0' && peek() <= '9')) fail("invalid number: missing exponent digits");
        while (peek() >= '0' && peek() <= '9') advance();
    }

    const std::string_view numText = text_.substr(start, pos_ - start);

    if (!isDouble) {
        long long i = 0;
        const auto [ptr, ec] = std::from_chars(numText.data(), numText.data() + numText.size(), i);
        if (ec == std::errc()) return Json(i);   // صحیح که در int64 جا شد
        // overflow → ادامه با double
    }
    double d = 0;
    const auto [ptr2, ec2] = std::from_chars(numText.data(), numText.data() + numText.size(), d);
    if (ec2 != std::errc()) fail("invalid number '" + std::string(numText) + "'");
    return Json(d);
}

Json Parser::parseString() {
    expect('"', "\"");
    std::string out;

    while (true) {
        const char c = advance();
        if (c == '\0') fail("unterminated string");
        if (c == '"') break;

        if (c == '\\') {
            const char esc = advance();
            switch (esc) {
                case '"':  out += '"';  break;
                case '\\': out += '\\'; break;
                case '/':  out += '/';  break;
                case 'b':  out += '\b'; break;
                case 'f':  out += '\f'; break;
                case 'n':  out += '\n'; break;
                case 'r':  out += '\r'; break;
                case 't':  out += '\t'; break;
                case 'u': {
                    // \uXXXX → UTF-8 (با پشتیبانی سادهٔ surrogate pairs)
                    unsigned cp = 0;
                    for (int k = 0; k < 4; ++k) {
                        const char h = advance();
                        cp <<= 4;
                        if (h >= '0' && h <= '9')      cp += static_cast<unsigned>(h - '0');
                        else if (h >= 'a' && h <= 'f') cp += static_cast<unsigned>(h - 'a' + 10);
                        else if (h >= 'A' && h <= 'F') cp += static_cast<unsigned>(h - 'A' + 10);
                        else { fail("invalid \\u escape: bad hex digit"); }
                    }
                    // surrogate pair؟ (D800-DBFF + \uDC00-DFFF)
                    if (cp >= 0xD800 && cp <= 0xDBFF) {
                        if (advance() != '\\' || advance() != 'u')
                            fail("unpaired high surrogate");
                        unsigned low = 0;
                        for (int k = 0; k < 4; ++k) {
                            const char h = advance();
                            low <<= 4;
                            if (h >= '0' && h <= '9')      low += static_cast<unsigned>(h - '0');
                            else if (h >= 'a' && h <= 'f') low += static_cast<unsigned>(h - 'a' + 10);
                            else if (h >= 'A' && h <= 'F') low += static_cast<unsigned>(h - 'A' + 10);
                            else { fail("invalid \\u escape: bad hex digit"); }
                        }
                        if (low < 0xDC00 || low > 0xDFFF) fail("invalid low surrogate");
                        cp = 0x10000 + ((cp - 0xD800) << 10) + (low - 0xDC00);
                    }
                    // encode UTF-8
                    if (cp < 0x80) {
                        out += static_cast<char>(cp);
                    } else if (cp < 0x800) {
                        out += static_cast<char>(0xC0 | (cp >> 6));
                        out += static_cast<char>(0x80 | (cp & 0x3F));
                    } else if (cp < 0x10000) {
                        out += static_cast<char>(0xE0 | (cp >> 12));
                        out += static_cast<char>(0x80 | ((cp >> 6) & 0x3F));
                        out += static_cast<char>(0x80 | (cp & 0x3F));
                    } else {
                        out += static_cast<char>(0xF0 | (cp >> 18));
                        out += static_cast<char>(0x80 | ((cp >> 12) & 0x3F));
                        out += static_cast<char>(0x80 | ((cp >> 6) & 0x3F));
                        out += static_cast<char>(0x80 | (cp & 0x3F));
                    }
                    break;
                }
                case '\0': fail("unterminated escape sequence");
                default:
                    fail(std::string("invalid escape character '\\") + esc + "'");
            }
        } else if (static_cast<unsigned char>(c) < 0x20) {
            fail("raw control character inside string (must be escaped)");
        } else {
            out += c;
        }
    }
    return Json(std::move(out));
}

Json Parser::parseArray() {
    expect('[', "[");
    JsonArray arr;
    skipWhitespace();
    if (peek() == ']') { advance(); return Json(std::move(arr)); }

    while (true) {
        skipWhitespace();
        arr.push_back(parseValue());
        skipWhitespace();
        const char c = advance();
        if (c == ',') continue;               // عنصر بعدی
        if (c == ']') break;
        if (c == '\0') fail("unterminated array (missing ']')");
        fail(std::string("expected ',' or ']' but got '") + c + "'");
    }
    return Json(std::move(arr));
}

Json Parser::parseObject() {
    expect('{', "{");
    JsonObject obj;
    skipWhitespace();
    if (peek() == '}') { advance(); return Json(std::move(obj)); }

    while (true) {
        skipWhitespace();
        if (peek() != '"') fail("expected string key in object");
        Json keyJson = parseString();
        skipWhitespace();
        expect(':', ":");
        skipWhitespace();
        obj.emplace_back(keyJson.asString(), parseValue());
        skipWhitespace();
        const char c = advance();
        if (c == ',') continue;
        if (c == '}') break;
        if (c == '\0') fail("unterminated object (missing '}')");
        fail(std::string("expected ',' or '}' but got '") + c + "'");
    }
    // کلید تکراری: اولین مقدار می‌ماند (رفتار رایج بین parserها)
    return Json(std::move(obj));
}

} // namespace detail

// ============================================================
// ساخت و پارس عمومی
// ============================================================
Json Json::parse(std::string_view text) {
    return detail::Parser(text).parseDocument();
}

Json Json::parseFile(const std::string& path) {
    std::ifstream in(path, std::ios::binary);
    if (!in) {
        throw JsonParseError(ParseError{0, 0, "cannot open file: " + path});
    }
    std::ostringstream buf;
    buf << in.rdbuf();   // RAII: فایل با پایان scope خودکار بسته می‌شود
    return parse(buf.str());
}

std::optional<Json> Json::tryParse(std::string_view text, ParseError* err) {
    try {
        return Json::parse(text);
    } catch (const JsonParseError& e) {
        if (err) *err = static_cast<const ParseError&>(e);
        return std::nullopt;
    }
}

// ============================================================
// serialization
// ============================================================
namespace {

// escape یک string برای خروجی JSON استاندارد
void escapeTo(std::string& out, const std::string& s) {
    out += '"';
    for (const char ch : s) {
        const unsigned char c = static_cast<unsigned char>(ch);
        switch (ch) {
            case '"':  out += "\\\""; break;
            case '\\': out += "\\\\"; break;
            case '\b': out += "\\b";  break;
            case '\f': out += "\\f";  break;
            case '\n': out += "\\n";  break;
            case '\r': out += "\\r";  break;
            case '\t': out += "\\t";  break;
            default:
                if (c < 0x20) {   // control → \uXXXX
                    char buf[8];
                    std::snprintf(buf, sizeof buf, "\\u%04x", c);
                    out += buf;
                } else {
                    out += ch;    // UTF-8 پاس‌-through
                }
        }
    }
    out += '"';
}

// فرمت عدد: صحیح بدون ممیز، double با حداکثر دقت لازم
void numberTo(std::string& out, bool isInt, long long i, double d) {
    char buf[48];
    if (isInt) {
        std::snprintf(buf, sizeof buf, "%lld", i);
    } else if (std::isnan(d) || std::isinf(d)) {
        throw std::runtime_error("cannot serialize NaN/Inf as JSON");
    } else {
        // %.17g دقت کامل round-trip می‌دهد؛ %g صفرهای انتهایی را نمی‌نویسد
        std::snprintf(buf, sizeof buf, "%.17g", d);
    }
    out += buf;
}

void dumpTo(const Json& j, std::string& out, int indent, int depth) {
    const std::string pad    = indent >= 0 ? "\n" + std::string(static_cast<std::size_t>(indent) * (depth + 1), ' ') : "";
    const std::string padEnd = indent >= 0 ? "\n" + std::string(static_cast<std::size_t>(indent) * depth, ' ') : "";

    const auto& v = j.raw();
    switch (v.index()) {
        case 0:  out += "null";  break;
        case 1:  out += std::get<bool>(v) ? "true" : "false"; break;
        case 2:  numberTo(out, false, 0, std::get<double>(v)); break;
        case 3:  numberTo(out, true, std::get<long long>(v), 0); break;
        case 4:  escapeTo(out, std::get<std::string>(v)); break;
        case 5: {   // array
            const auto& arr = std::get<JsonArray>(v);
            if (arr.empty()) { out += "[]"; break; }
            out += '[';
            for (std::size_t i = 0; i < arr.size(); ++i) {
                out += pad;
                dumpTo(arr[i], out, indent, depth + 1);
                if (i + 1 < arr.size()) out += ',';
                else out += padEnd;
            }
            out += ']';
            break;
        }
        case 6: {   // object
            const auto& obj = std::get<JsonObject>(v);
            if (obj.empty()) { out += "{}"; break; }
            out += '{';
            for (std::size_t i = 0; i < obj.size(); ++i) {
                out += pad;
                escapeTo(out, obj[i].first);
                out += ':';
                out += indent >= 0 ? " " : "";
                dumpTo(obj[i].second, out, indent, depth + 1);
                if (i + 1 < obj.size()) out += ',';
                else out += padEnd;
            }
            out += '}';
            break;
        }
    }
}

} // namespace

std::string Json::dump(int indent) const {
    std::string out;
    dumpTo(*this, out, indent, 0);
    return out;
}

// ============================================================
// type helpers
// ============================================================
bool Json::isNumber() const {
    return std::holds_alternative<double>(value_) || std::holds_alternative<long long>(value_);
}

const char* Json::typeName() const {
    switch (value_.index()) {
        case 0: return "null";
        case 1: return "bool";
        case 2: return "number";
        case 3: return "number";
        case 4: return "string";
        case 5: return "array";
        case 6: return "object";
    }
    return "?";
}

double Json::asDouble() const {
    if (const auto* d = std::get_if<double>(&value_)) return *d;
    if (const auto* i = std::get_if<long long>(&value_)) return static_cast<double>(*i);
    throw std::bad_variant_access();
}

long long Json::asInt() const {
    if (const auto* i = std::get_if<long long>(&value_)) return *i;
    if (const auto* d = std::get_if<double>(&value_)) return static_cast<long long>(*d);
    throw std::bad_variant_access();
}

// ============================================================
// object / array API
// ============================================================

const Json& Json::operator[](std::string_view key) const {
    if (!isObject()) throw std::bad_variant_access();
    for (const auto& [k, v] : asObject())
        if (k == key) return v;
    static const Json nullValue;   // مثل رفتار رایج: کلید غایب → null
    return nullValue;
}

Json& Json::operator[](std::string_view key) {
    becomeObjectIfNot();
    auto& obj = asObject();
    for (auto& [k, v] : obj)
        if (k == key) return v;
    obj.emplace_back(std::string(key), Json());
    return obj.back().second;
}

const Json& Json::at(std::size_t index) const {
    return asArray().at(index);   // std::out_of_range از خود vector
}

Json& Json::at(std::size_t index) { return asArray().at(index); }

const Json& Json::at(std::string_view key) const {
    if (!isObject()) throw std::bad_variant_access();
    for (const auto& [k, v] : asObject())
        if (k == key) return v;
    throw std::out_of_range("jsonlite: key not found: " + std::string(key));
}

Json& Json::at(std::string_view key) {
    if (!isObject()) throw std::bad_variant_access();
    for (auto& [k, v] : asObject())
        if (k == key) return v;
    throw std::out_of_range("jsonlite: key not found: " + std::string(key));
}

Json& Json::emplace_back() {
    becomeArrayIfNot();
    return asArray().emplace_back();
}

std::size_t Json::size() const {
    if (isArray())  return asArray().size();
    if (isObject()) return asObject().size();
    return 0;
}

bool Json::contains(std::string_view key) const {
    if (!isObject()) return false;
    for (const auto& [k, v] : asObject())
        if (k == key) return true;
    return false;
}

bool Json::operator==(const Json& other) const {
    if (isNumber() && other.isNumber())   // عدد صحیح ۲ و ۲.۰ برابر منطقی
        return asDouble() == other.asDouble();
    return value_ == other.value_;
}

// ============================================================
// جستجوی مسیری: "a.b[0].c"
// ============================================================
const Json* Json::findPath(std::string_view path) const {
    const Json* cur = this;
    std::size_t i = 0;

    while (i < path.size()) {
        // جداکننده‌ها را رد کن
        while (i < path.size() && (path[i] == '.' || path[i] == ' ')) ++i;
        if (i >= path.size()) break;

        if (path[i] == '[') {
            // ایندکس عددی
            ++i;
            std::size_t j = i;
            while (j < path.size() && path[j] >= '0' && path[j] <= '9') ++j;
            if (j == i) return nullptr;
            const long long idx = std::stoll(std::string(path.substr(i, j - i)));
            i = j;
            if (i < path.size() && path[i] == ']') ++i; else return nullptr;

            if (!cur->isArray()) return nullptr;
            if (idx < 0 || static_cast<std::size_t>(idx) >= cur->size()) return nullptr;
            cur = &cur->asArray()[static_cast<std::size_t>(idx)];
        } else {
            // کلید شناسه‌ای (تا . یا [ بعدی)
            std::size_t j = i;
            while (j < path.size() && path[j] != '.' && path[j] != '[') ++j;
            const std::string_view key = path.substr(i, j - i);
            i = j;

            if (!cur->isObject()) return nullptr;
            const Json* next = nullptr;
            for (const auto& [k, v] : cur->asObject())
                if (k == key) { next = &v; break; }
            if (!next) return nullptr;
            cur = next;
        }
    }
    return cur;
}

} // namespace jsonlite
