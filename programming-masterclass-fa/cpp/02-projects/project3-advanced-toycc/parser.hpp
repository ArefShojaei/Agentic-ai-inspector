// toycc — parser.hpp — پارسر recursive descent با precedence climbing
#pragma once

#include "ast.hpp"
#include "common.hpp"
#include "lexer.hpp"

#include <vector>

namespace toycc {

class Parser {
public:
    Parser(std::vector<Token> tokens, ErrorReporter& errors)
        : tokens_(std::move(tokens)), errors_(errors) {}

    // کل برنامه را parse می‌کند؛ در خطا panic-mode synchronize می‌شود
    [[nodiscard]] std::vector<StmtPtr> parseProgram();

private:
    std::vector<Token> tokens_;
    std::size_t pos_ = 0;
    ErrorReporter& errors_;

    // ---- token helpers ----
    [[nodiscard]] const Token& peek() const { return tokens_[pos_]; }
    const Token& advance();
    [[nodiscard]] const Token& previous() const { return tokens_[pos_ - 1]; }
    [[nodiscard]] bool check(TokenType t) const { return peek().type == t; }
    bool match(TokenType t);
    [[nodiscard]] bool matchAny(std::initializer_list<TokenType> types);
    const Token& consume(TokenType t, std::string msg);
    void errorAtCurrent(std::string msg);
    void errorAt(const Token& tok, std::string msg);
    void synchronize();   // panic-mode: تا مرز statement بعدی بپر

    // ---- declarations / statements ----
    [[nodiscard]] StmtPtr declaration();
    [[nodiscard]] StmtPtr statement();
    [[nodiscard]] StmtPtr varDeclaration();
    [[nodiscard]] StmtPtr functionDeclaration();
    [[nodiscard]] StmtPtr classDeclaration();
    [[nodiscard]] StmtPtr blockStatement();
    [[nodiscard]] StmtPtr ifStatement();
    [[nodiscard]] StmtPtr whileStatement();
    [[nodiscard]] StmtPtr forStatement();          // → به block/while تبدیل می‌شود (desugar)
    [[nodiscard]] StmtPtr returnStatement();
    [[nodiscard]] StmtPtr expressionStatement();
    [[nodiscard]] std::vector<StmtPtr> block();

    // ---- expressions (precedence climbing) ----
    [[nodiscard]] ExprPtr expression();
    [[nodiscard]] ExprPtr assignment();
    [[nodiscard]] ExprPtr logicOr();
    [[nodiscard]] ExprPtr logicAnd();
    [[nodiscard]] ExprPtr equality();     // == !=
    [[nodiscard]] ExprPtr comparison();   // < <= > >=
    [[nodiscard]] ExprPtr term();         // + -
    [[nodiscard]] ExprPtr factor();       // * /
    [[nodiscard]] ExprPtr unary();        // ! -
    [[nodiscard]] ExprPtr call();         // callee(...) و obj.field
    [[nodiscard]] ExprPtr primary();

    [[nodiscard]] ExprPtr finishCall(ExprPtr callee);
    [[nodiscard]] StmtPtr finishFunctionBody(const Token& name,
                                             std::vector<std::string>& params);
};

} // namespace toycc
