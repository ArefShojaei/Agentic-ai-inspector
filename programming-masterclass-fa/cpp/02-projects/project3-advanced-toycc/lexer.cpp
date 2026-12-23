// toycc — lexer.cpp
#include "lexer.hpp"

#include <unordered_map>

namespace toycc {

namespace {
const std::unordered_map<std::string, TokenType> kKeywords = {
    {"and", TokenType::And},     {"class", TokenType::Class},
    {"else", TokenType::Else},   {"false", TokenType::False},
    {"fun", TokenType::Fun},     {"for", TokenType::For},
    {"if", TokenType::If},       {"nil", TokenType::Nil},
    {"or", TokenType::Or},       {"print", TokenType::Print},
    {"return", TokenType::Return}, {"super", TokenType::Super},
    {"this", TokenType::This},   {"true", TokenType::True},
    {"var", TokenType::Var},     {"while", TokenType::While},
};

[[nodiscard]] bool isDigit(char c) { return c >= '0' && c <= '9'; }
[[nodiscard]] bool isAlpha(char c) {
    return (c >= 'a' && c <= 'z') || (c >= 'A' && c <= 'Z') || c == '_';
}
} // namespace

char Lexer::advance() {
    const char c = src_[pos_++];
    if (c == '\n') ++line_;
    return c;
}

bool Lexer::match(char expected) {
    if (atEnd() || src_[pos_] != expected) return false;
    ++pos_;
    return true;
}

void Lexer::skipWhitespaceAndComments() {
    while (true) {
        const char c = peek();
        switch (c) {
            case ' ': case '\t': case '\r': advance(); continue;
            case '\n':          advance(); continue;
            case '#':           // کامنت تا پایان خط (مثل Python)
            case '/':
                if (peekNext() == '/') {          // کامنت // به سبک C
                    while (!atEnd() && peek() != '\n') advance();
                    continue;
                }
                if (peekNext() == '*') {          // کامنت بلوکی /* */
                    advance(); advance();
                    while (!atEnd()) {
                        if (peek() == '*' && peekNext() == '/') { advance(); advance(); break; }
                        advance();
                    }
                    continue;
                }
                return;
            default:
                return;
        }
    }
}

Token Lexer::makeToken(TokenType type, std::string text) {
    return Token{type, std::move(text), 0.0, line_};
}

void Lexer::lexError(std::string msg) {
    if (errors_) errors_->error(line_, std::move(msg));
}

std::vector<Token> Lexer::scanTokens(ErrorReporter& out) {
    errors_ = &out;

    std::vector<Token> tokens;
    while (!atEnd()) {
        start_ = pos_;
        skipWhitespaceAndComments();
        if (atEnd()) break;
        start_ = pos_;
        const char c = advance();

        Token tok;
        switch (c) {
            case '(': tok = makeToken(TokenType::LeftParen, "("); break;
            case ')': tok = makeToken(TokenType::RightParen, ")"); break;
            case '{': tok = makeToken(TokenType::LeftBrace, "{"); break;
            case '}': tok = makeToken(TokenType::RightBrace, "}"); break;
            case ',': tok = makeToken(TokenType::Comma, ","); break;
            case '.': tok = makeToken(TokenType::Dot, "."); break;
            case '-': tok = makeToken(TokenType::Minus, "-"); break;
            case '+': tok = makeToken(TokenType::Plus, "+"); break;
            case ';': tok = makeToken(TokenType::Semicolon, ";"); break;
            case '*': tok = makeToken(TokenType::Star, "*"); break;
            case '/': tok = makeToken(TokenType::Slash, "/"); break;
            case '!': {
                const bool eq = match('=');
                tok = makeToken(eq ? TokenType::BangEqual : TokenType::Bang, eq ? "!=" : "!");
                break;
            }
            case '=': {
                const bool eq = match('=');
                tok = makeToken(eq ? TokenType::EqualEqual : TokenType::Equal, eq ? "==" : "=");
                break;
            }
            case '<': {
                const bool eq = match('=');
                tok = makeToken(eq ? TokenType::LessEqual : TokenType::Less, eq ? "<=" : "<");
                break;
            }
            case '>': {
                const bool eq = match('=');
                tok = makeToken(eq ? TokenType::GreaterEqual : TokenType::Greater, eq ? ">=" :">");
                break;
            }
            case '"': tok = string(); break;
            default:
                if (isDigit(c)) { tok = number(); break; }
                if (isAlpha(c)) { tok = identifier(); break; }
                lexError(std::string("unexpected character '") + c + "'");
                continue;   // ← error recovery: از کاراکتر رد می‌شویم و ادامه می‌دهیم
        }
        tok.line = line_;
        tokens.push_back(std::move(tok));
    }

    tokens.push_back(Token{TokenType::Eof, "", 0.0, line_});
    return tokens;
}

Token Lexer::identifier() {
    while (isAlpha(peek()) || isDigit(peek())) advance();
    std::string text(src_.substr(start_, pos_ - start_));
    if (const auto it = kKeywords.find(text); it != kKeywords.end())
        return makeToken(it->second, std::move(text));
    return makeToken(TokenType::Identifier, std::move(text));
}

Token Lexer::number() {
    while (isDigit(peek())) advance();
    if (peek() == '.' && isDigit(peekNext())) {   // رقم بعد از ممیز اجباری (1. نامعتبر)
        advance();
        while (isDigit(peek())) advance();
    }
    std::string text(src_.substr(start_, pos_ - start_));
    Token tok = makeToken(TokenType::Number, text);
    tok.number = std::strtod(text.c_str(), nullptr);
    return tok;
}

Token Lexer::string() {
    std::string value;
    while (!atEnd() && peek() != '"') {
        if (peek() == '\n') { ++line_; }
        if (peek() == '\\') {            // escape ساده
            advance();
            switch (peek()) {
                case 'n':  value += '\n'; advance(); break;
                case 't':  value += '\t'; advance(); break;
                case '\\': value += '\\'; advance(); break;
                case '"':  value += '"';  advance(); break;
                default:   value += '\\'; advance(); break;
            }
        } else {
            value += advance();
        }
    }
    if (atEnd()) {
        lexError("unterminated string");
        return makeToken(TokenType::Error, "");
    }
    advance();   // closing "
    return makeToken(TokenType::String, std::move(value));
}

} // namespace toycc
