// toycc — lexer.hpp/cpp — تحلیل‌گر واژه‌ای با error recovery
// خطا جمع می‌شود و اسکن ادامه می‌یابد (recovery: پرش از کاراکتر مشکل‌زا)
#pragma once

#include "common.hpp"

#include <string>
#include <string_view>
#include <vector>

namespace toycc {

enum class TokenType {
    LeftParen, RightParen, LeftBrace, RightBrace, Comma, Dot,
    Minus, Plus, Slash, Star, Semicolon,
    Bang, BangEqual, Equal, EqualEqual,
    Greater, GreaterEqual, Less, LessEqual,
    Identifier, String, Number,
    And, Class, Else, False, Fun, For, If, Nil, Or,
    Print, Return, Super, This, True, Var, While,
    Error, Eof,
};

struct Token {
    TokenType type = TokenType::Eof;
    std::string text;      // lexeme خام (بدون کوتیشن برای string)
    double number = 0.0;   // فقط برای Number
    int line = 1;
};

class Lexer {
public:
    explicit Lexer(std::string_view source) : src_(source) {}

    // کل ورودی را tokenize می‌کند؛ خطاها در reporter جمع می‌شوند
    [[nodiscard]] std::vector<Token> scanTokens(ErrorReporter& out);

private:
    std::string_view src_;
    std::size_t start_ = 0;
    std::size_t pos_   = 0;
    int line_ = 1;
    ErrorReporter* errors_ = nullptr;

    [[nodiscard]] bool atEnd() const { return pos_ >= src_.size(); }
    [[nodiscard]] char peek() const { return atEnd() ? '\0' : src_[pos_]; }
    [[nodiscard]] char peekNext() const { return pos_ + 1 < src_.size() ? src_[pos_ + 1] : '\0'; }
    char advance();
    [[nodiscard]] bool match(char expected);
    void skipWhitespaceAndComments();
    [[nodiscard]] Token makeToken(TokenType type, std::string text);
    void lexError(std::string msg);
    [[nodiscard]] Token identifier();
    [[nodiscard]] Token number();
    [[nodiscard]] Token string();
};

} // namespace toycc
