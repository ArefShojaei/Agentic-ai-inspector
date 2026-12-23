// toycc — compiler.hpp — AST → bytecode (استک‌محور)
#pragma once

#include "ast.hpp"
#include "common.hpp"
#include "object.hpp"

#include <string>
#include <vector>

namespace toycc {

class VM;   // برای allocation ثابت‌ها

// توصیف upvalue در زمان کامپایل
struct UpvalueDesc {
    int index = 0;
    bool isLocal = false;
};

class Compiler final : public NodeVisitor {
public:
    Compiler(VM& vm, ErrorReporter& errors);

    // کل برنامه را کامپایل می‌کند → ObjFunction اسکریپت (متعلق به heapِ VM)
    [[nodiscard]] ObjFunction* compile(const std::vector<StmtPtr>& program);

private:
    enum class FnType { Script, Function, Method, Initializer };

    struct Local {
        std::string name;
        int depth = 0;
        bool isCaptured = false;
    };

    struct FnCtx {
        ObjFunction* function = nullptr;
        FnType type = FnType::Script;
        FnCtx* enclosing = nullptr;
        std::vector<Local> locals;
        std::vector<UpvalueDesc> upvalues;
        int scopeDepth = 0;    // 0 = سراسری (فقط locals)

        explicit FnCtx(ObjFunction* f, FnType t) : function(f), type(t) {}
    };

    VM& vm_;
    ErrorReporter& errors_;
    FnCtx* ctx_ = nullptr;    // current function context

    // ---- emit helpers ----
    void emit(Op op, int line);
    void emitByte(std::uint8_t b, int line);
    void emitBytes(Op op, std::uint8_t operand, int line);
    void emitReturn(int line);
    void emitLoop(int loopStart, int line);
    [[nodiscard]] int emitJump(Op op, int line);
    void patchJump(int offset);
    [[nodiscard]] int makeConstant(Value v);
    [[nodiscard]] int makeConstantString(const std::string& s, int line);
    [[nodiscard]] ObjFunction* currentFunction() const { return ctx_->function; }
    void error(int line, std::string msg) { errors_.error(line, std::move(msg)); }

    // ---- locals / upvalues ----
    void beginScope() { ++ctx_->scopeDepth; }
    void endScope(int line);
    [[nodiscard]] int resolveLocal(FnCtx* ctx, const std::string& name) const;
    [[nodiscard]] int resolveUpvalue(FnCtx* ctx, const std::string& name);
    [[nodiscard]] int addUpvalue(FnCtx* ctx, int index, bool isLocal);
    void declareLocal(const std::string& name, int line);

    // ---- statement/expr compilation ----
    void compileStmt(const Stmt* s) { if (s) dispatch(*s, *this); }
    void compileExpr(const Expr* e) { if (e) dispatch(*e, *this); }
    void compileFunctionBody(const FunctionStmt& fn, FnType type);

    // ---- NodeVisitor ----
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

    void visit(const ExprStmt& s) override;
    void visit(const PrintStmt& s) override;
    void visit(const VarStmt& s) override;
    void visit(const BlockStmt& s) override;
    void visit(const IfStmt& s) override;
    void visit(const WhileStmt& s) override;
    void visit(const FunctionStmt& s) override;
    void visit(const ReturnStmt& s) override;
    void visit(const ClassStmt& s) override;
};

} // namespace toycc
