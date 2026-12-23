// toycc — ast.hpp — درخت نحوی (AST)
// گره‌ها با unique_ptr مالکیت‌دارند — rule of zero؛ حذف خودکار بازگشتی
#pragma once

#include "lexer.hpp"
#include "object.hpp"

#include <memory>
#include <string>
#include <vector>

namespace toycc {

// ------------------------------------------------------------
// Expressions
struct Expr;
using ExprPtr = std::unique_ptr<Expr>;

struct Expr {
    int line = 0;
    virtual ~Expr() = default;
};

struct LiteralExpr final : Expr {
    Value value;                 // number / bool / nil
    std::string str;             // رشتهٔ literal (در فاز کامپایل به ObjString تبدیل می‌شود)
    bool isString = false;
};

struct VariableExpr final : Expr {     // خواندن متغیر
    std::string name;
};

struct AssignExpr final : Expr {       // name = value
    std::string name;
    ExprPtr value;
};

struct UnaryExpr final : Expr {        // -x  !x
    TokenType op;
    ExprPtr operand;
};

struct BinaryExpr final : Expr {       // x + y ...
    TokenType op;
    ExprPtr left, right;
};

struct LogicalExpr final : Expr {      // and / or با short-circuit
    TokenType op;
    ExprPtr left, right;
};

struct GroupingExpr final : Expr {
    ExprPtr inner;
};

struct CallExpr final : Expr {         // callee(args...)
    ExprPtr callee;
    std::vector<ExprPtr> args;
};

struct GetExpr final : Expr {          // obj.field
    ExprPtr object;
    std::string field;
};

struct SetExpr final : Expr {          // obj.field = value
    ExprPtr object;
    std::string field;
    ExprPtr value;
};

struct ThisExpr final : Expr {};

struct SuperExpr final : Expr {        // super.method
    std::string method;
};

// ------------------------------------------------------------
// Statements
struct Stmt;
using StmtPtr = std::unique_ptr<Stmt>;

struct Stmt {
    int line = 0;
    virtual ~Stmt() = default;
};

struct ExprStmt final : Stmt {
    ExprPtr expr;
};

struct PrintStmt final : Stmt {
    ExprPtr expr;
};

struct VarStmt final : Stmt {          // var x = init;
    std::string name;
    ExprPtr init;
};

struct BlockStmt final : Stmt {
    std::vector<StmtPtr> statements;
};

struct IfStmt final : Stmt {
    ExprPtr cond;
    StmtPtr thenBranch, elseBranch;
};

struct WhileStmt final : Stmt {
    ExprPtr cond;
    StmtPtr body;
};

struct FunctionStmt final : Stmt {     // fun name(params) { body }
    std::string name;
    std::vector<std::string> params;
    std::vector<StmtPtr> body;
};

struct ReturnStmt final : Stmt {
    ExprPtr value;                     // nullptr → return بدون مقدار
};

struct ClassStmt final : Stmt {
    std::string name;
    std::string superclass;            // خالی → بدون وراثت
    std::vector<StmtPtr> methods;      // FunctionStmt
};

// ------------------------------------------------------------
// Visitor — برای Resolver و Compiler
class NodeVisitor {
public:
    virtual ~NodeVisitor() = default;

    virtual void visit(const LiteralExpr& e) = 0;
    virtual void visit(const VariableExpr& e) = 0;
    virtual void visit(const AssignExpr& e) = 0;
    virtual void visit(const UnaryExpr& e) = 0;
    virtual void visit(const BinaryExpr& e) = 0;
    virtual void visit(const LogicalExpr& e) = 0;
    virtual void visit(const GroupingExpr& e) = 0;
    virtual void visit(const CallExpr& e) = 0;
    virtual void visit(const GetExpr& e) = 0;
    virtual void visit(const SetExpr& e) = 0;
    virtual void visit(const ThisExpr& e) = 0;
    virtual void visit(const SuperExpr& e) = 0;

    virtual void visit(const ExprStmt& s) = 0;
    virtual void visit(const PrintStmt& s) = 0;
    virtual void visit(const VarStmt& s) = 0;
    virtual void visit(const BlockStmt& s) = 0;
    virtual void visit(const IfStmt& s) = 0;
    virtual void visit(const WhileStmt& s) = 0;
    virtual void visit(const FunctionStmt& s) = 0;
    virtual void visit(const ReturnStmt& s) = 0;
    virtual void visit(const ClassStmt& s) = 0;
};

// template helper: dispatch با static_assert (بدون dynamic_cast)
template <typename T>
void acceptNode(const T& node, NodeVisitor& v) { v.visit(node); }

// توابع dispatch عمومی برای Expr/Stmt (تعریف در ast.cpp)
void dispatch(const Expr& e, NodeVisitor& v);
void dispatch(const Stmt& s, NodeVisitor& v);

} // namespace toycc
