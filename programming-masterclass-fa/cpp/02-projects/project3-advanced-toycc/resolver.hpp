// toycc — resolver.hpp — تحلیل معنایی (semantic analysis) قبل از codegen
// بررسی‌های استاتیک: return خارج از تابع، this خارج از کلاس،
// تعریف تکراری، استفاده از متغیر محلی در مقداردهی خودش، super نامعتبر
#pragma once

#include "ast.hpp"
#include "common.hpp"

#include <string>
#include <vector>

namespace toycc {

class Resolver final : public NodeVisitor {
public:
    explicit Resolver(ErrorReporter& errors) : errors_(errors) {}

    void resolveProgram(const std::vector<StmtPtr>& program);

    // ---- expression visits ----
    void visit(const LiteralExpr& e) override;
    void visit(const VariableExpr& e) override;
    void visit(const AssignExpr& e) override;
    void visit(const UnaryExpr& e) override;
    void visit(const BinaryExpr& e) override;
    void visit(const LogicalExpr& e) override;
    void visit(const GroupingExpr& e) override;
    void visit(const CallExpr& e) override;
    void visit(const GetExpr& e) override;
    void visit(const SetExpr& e) override;
    void visit(const ThisExpr& e) override;
    void visit(const SuperExpr& e) override;

    // ---- statement visits ----
    void visit(const ExprStmt& s) override;
    void visit(const PrintStmt& s) override;
    void visit(const VarStmt& s) override;
    void visit(const BlockStmt& s) override;
    void visit(const IfStmt& s) override;
    void visit(const WhileStmt& s) override;
    void visit(const FunctionStmt& s) override;
    void visit(const ReturnStmt& s) override;
    void visit(const ClassStmt& s) override;

private:
    enum class FnType { None, Function, Method, Initializer };
    enum class ClassType { None, Class, Subclass };

    ErrorReporter& errors_;
    std::vector<std::vector<std::string>> scopes_;   // stack of scope sets
    FnType currentFn_ = FnType::None;
    ClassType currentClass_ = ClassType::None;

    void beginScope() { scopes_.emplace_back(); }
    void endScope() { scopes_.pop_back(); }
    void declare(const std::string& name, int line);   // تعریف (declare) در scope جاری
    void define(const std::string& name);              // تعریف کامل (available)
    void resolveLocal(const std::string& name, int line);
    void resolveFunction(const FunctionStmt& fn, FnType type);
    void resolveExpr(const Expr* e) { if (e) dispatch(*e, *this); }
    void resolveStmt(const Stmt* s) { if (s) dispatch(*s, *this); }
    void error(int line, std::string msg) { errors_.error(line, std::move(msg)); }
};

} // namespace toycc
