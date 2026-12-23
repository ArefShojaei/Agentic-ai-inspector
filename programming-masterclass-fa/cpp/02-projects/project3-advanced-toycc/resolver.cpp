// toycc — resolver.cpp — پیاده‌سازی تحلیل معنایی
#include "resolver.hpp"

#include <algorithm>

namespace toycc {

void Resolver::resolveProgram(const std::vector<StmtPtr>& program) {
    // scope سراسری
    beginScope();
    for (const auto& s : program) resolveStmt(s.get());
    endScope();
}

void Resolver::declare(const std::string& name, int line) {
    if (scopes_.empty()) return;   // سراسری: تعریف تکراری در runtime مدیریت می‌شود

    auto& scope = scopes_.back();
    if (std::find(scope.begin(), scope.end(), name) != scope.end())
        error(line, "already a variable with this name in this scope: " + name);

    // 'declared' کردن: به scope اضافه اما با نشانهٔ «مقداردهی‌نشده» —
    // برای سادگی، name را با پیشوند '؟' می‌گذاریم و در define کامل می‌کنیم
    scope.push_back("?" + name);
}

void Resolver::define(const std::string& name) {
    if (scopes_.empty()) return;
    auto& scope = scopes_.back();
    // آخرین declare شده با همین اسم را کامل کن
    for (std::size_t i = scope.size(); i-- > 0;) {
        if (scope[i] == "?" + name) { scope[i] = name; return; }
    }
}

void Resolver::resolveLocal(const std::string& name, int line) {
    // از داخل به بیرون جستجو؛ '؟' یعنی «در مقداردهی خودش» → خطای استاتیک
    for (std::size_t i = scopes_.size(); i-- > 0;) {
        const auto& scope = scopes_[i];
        for (std::size_t j = scope.size(); j-- > 0;) {
            if (scope[j] == name) return;                       // پیدا شد — OK
            if (scope[j] == "?" + name)
                error(line, "can't read local variable in its own initializer: " + name);
        }
    }
}

void Resolver::resolveFunction(const FunctionStmt& fn, FnType type) {
    const FnType enclosing = currentFn_;
    currentFn_ = type;
    beginScope();
    for (const auto& p : fn.params) { declare(p, fn.line); define(p); }
    for (const auto& s : fn.body) resolveStmt(s.get());
    endScope();
    currentFn_ = enclosing;
}

// ---------------- expressions ----------------
void Resolver::visit(const LiteralExpr&) {}

void Resolver::visit(const VariableExpr& e) { resolveLocal(e.name, e.line); }

void Resolver::visit(const AssignExpr& e) {
    resolveExpr(e.value.get());
    resolveLocal(e.name, e.line);
}

void Resolver::visit(const UnaryExpr& e) { resolveExpr(e.operand.get()); }
void Resolver::visit(const BinaryExpr& e) {
    resolveExpr(e.left.get());
    resolveExpr(e.right.get());
}
void Resolver::visit(const LogicalExpr& e) {
    resolveExpr(e.left.get());
    resolveExpr(e.right.get());
}
void Resolver::visit(const GroupingExpr& e) { resolveExpr(e.inner.get()); }
void Resolver::visit(const CallExpr& e) {
    resolveExpr(e.callee.get());
    for (const auto& a : e.args) resolveExpr(a.get());
}
void Resolver::visit(const GetExpr& e) { resolveExpr(e.object.get()); }
void Resolver::visit(const SetExpr& e) {
    resolveExpr(e.value.get());
    resolveExpr(e.object.get());
}

void Resolver::visit(const ThisExpr& e) {
    if (currentClass_ == ClassType::None)
        error(e.line, "can't use 'this' outside of a class");
    resolveLocal("this", e.line);
}

void Resolver::visit(const SuperExpr& e) {
    if (currentClass_ == ClassType::None) {
        error(e.line, "can't use 'super' outside of a class");
    } else if (currentClass_ != ClassType::Subclass) {
        error(e.line, "can't use 'super' in a class with no superclass");
    }
    resolveLocal("this", e.line);
    resolveLocal("superclass", e.line);
}

// ---------------- statements ----------------
void Resolver::visit(const ExprStmt& s) { resolveExpr(s.expr.get()); }
void Resolver::visit(const PrintStmt& s) { resolveExpr(s.expr.get()); }

void Resolver::visit(const VarStmt& s) {
    declare(s.name, s.line);
    resolveExpr(s.init.get());
    define(s.name);
}

void Resolver::visit(const BlockStmt& s) {
    beginScope();
    for (const auto& st : s.statements) resolveStmt(st.get());
    endScope();
}

void Resolver::visit(const IfStmt& s) {
    resolveExpr(s.cond.get());
    resolveStmt(s.thenBranch.get());
    resolveStmt(s.elseBranch.get());
}

void Resolver::visit(const WhileStmt& s) {
    resolveExpr(s.cond.get());
    resolveStmt(s.body.get());
}

void Resolver::visit(const FunctionStmt& s) {
    declare(s.name, s.line);
    define(s.name);
    resolveFunction(s, FnType::Function);
}

void Resolver::visit(const ReturnStmt& s) {
    if (currentFn_ == FnType::None) {
        error(s.line, "can't return from top-level code");
    }
    if (s.value && currentFn_ == FnType::Initializer) {
        error(s.line, "can't return a value from an initializer");
    }
    resolveExpr(s.value.get());
}

void Resolver::visit(const ClassStmt& s) {
    declare(s.name, s.line);
    define(s.name);

    const ClassType enclosingClass = currentClass_;
    currentClass_ = s.superclass.empty() ? ClassType::Class : ClassType::Subclass;

    if (!s.superclass.empty()) {
        // superclass باید قبل از کلاس قابل‌دسترس باشد
        resolveLocal(s.superclass, s.line);
        beginScope();
        declare("superclass", s.line);
        define("superclass");
    }

    for (const auto& m : s.methods) {
        const auto* fn = dynamic_cast<const FunctionStmt*>(m.get());
        if (!fn) continue;
        const FnType ft = (fn->name == "init") ? FnType::Initializer : FnType::Method;
        beginScope();
        declare("this", fn->line);
        define("this");
        resolveFunction(*fn, ft);
        endScope();
    }

    if (!s.superclass.empty()) endScope();
    currentClass_ = enclosingClass;
}

} // namespace toycc
