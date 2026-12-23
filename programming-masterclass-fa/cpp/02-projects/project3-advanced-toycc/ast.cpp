// toycc — ast.cpp — dispatch با dynamic_cast (ساده و صریح)
#include "ast.hpp"

namespace toycc {

// با ۲۰ گره، زنجیرهٔ dynamic_cast کوتاه و قابل‌قبول است؛
// نسخهٔ production معمولاً kind-enum یا visitor-virtual روی خود گره می‌گذارد.
void dispatch(const Expr& e, NodeVisitor& v) {
    if (auto* p = dynamic_cast<const LiteralExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const VariableExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const AssignExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const UnaryExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const BinaryExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const LogicalExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const GroupingExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const CallExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const GetExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const SetExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const ThisExpr*>(&e)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const SuperExpr*>(&e)) { v.visit(*p); return; }
}

void dispatch(const Stmt& s, NodeVisitor& v) {
    if (auto* p = dynamic_cast<const ExprStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const PrintStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const VarStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const BlockStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const IfStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const WhileStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const FunctionStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const ReturnStmt*>(&s)) { v.visit(*p); return; }
    if (auto* p = dynamic_cast<const ClassStmt*>(&s)) { v.visit(*p); return; }
}

} // namespace toycc
