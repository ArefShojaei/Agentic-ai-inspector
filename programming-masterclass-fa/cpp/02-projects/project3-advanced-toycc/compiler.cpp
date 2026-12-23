// toycc — compiler.cpp — AST → bytecode استک‌محور
#include "compiler.hpp"

#include "vm.hpp"

#include <cassert>
#include <cstring>

namespace toycc {

Compiler::Compiler(VM& vm, ErrorReporter& errors) : vm_(vm), errors_(errors) {}

// ============================================================
// emit helpers
// ============================================================
void Compiler::emit(Op op, int line) { currentFunction()->chunk->write(op, line); }

void Compiler::emitByte(std::uint8_t b, int line) {
    currentFunction()->chunk->writeByte(b, line);
}

void Compiler::emitBytes(Op op, std::uint8_t operand, int line) {
    emit(op, line);
    emitByte(operand, line);
}

void Compiler::emitReturn(int line) {
    // مقدار پیش‌فرض return: nil (برای اسکریپت/تابع) — در initializer اینجا override می‌شود
    emit(Op::Nil, line);
    emit(Op::Return, line);
}

int Compiler::emitJump(Op op, int line) {
    emit(op, line);
    emitByte(0xff, line);
    emitByte(0xff, line);
    return static_cast<int>(currentFunction()->chunk->count()) - 2;   // جای operand
}

void Compiler::patchJump(int offset) {
    // offset: جلو رفتن از «پایان operand» به مقصد
    const int target = static_cast<int>(currentFunction()->chunk->count());
    const int jump = target - offset - 2;
    assert(jump >= 0);
    auto& code = currentFunction()->chunk->raw();
    code[static_cast<std::size_t>(offset)]     = static_cast<std::uint8_t>((jump >> 8) & 0xff);
    code[static_cast<std::size_t>(offset) + 1] = static_cast<std::uint8_t>(jump & 0xff);
}

void Compiler::emitLoop(int loopStart, int line) {
    emit(Op::Loop, line);
    const int jump = static_cast<int>(currentFunction()->chunk->count()) + 2 - loopStart;
    emitByte(static_cast<std::uint8_t>((jump >> 8) & 0xff), line);
    emitByte(static_cast<std::uint8_t>(jump & 0xff), line);
}

int Compiler::makeConstant(Value v) {
    return currentFunction()->chunk->addConstant(std::move(v));
}

int Compiler::makeConstantString(const std::string& s, int) {
    return makeConstant(Value::ofObj(vm_.newString(s)));
}

// ============================================================
// locals / upvalues
// ============================================================
void Compiler::endScope(int line) {
    // localهای این scope را می‌بندیم — اگر captured بودند CloseUpvalue
    auto& locals = ctx_->locals;
    while (!locals.empty() && locals.back().depth == ctx_->scopeDepth) {
        if (locals.back().isCaptured) emit(Op::CloseUpvalue, line);
        else                          emit(Op::Pop, line);
        locals.pop_back();
    }
    --ctx_->scopeDepth;
}

int Compiler::resolveLocal(FnCtx* ctx, const std::string& name) const {
    for (int i = static_cast<int>(ctx->locals.size()) - 1; i >= 0; --i)
        if (ctx->locals[static_cast<std::size_t>(i)].name == name) return i;
    return -1;
}

int Compiler::addUpvalue(FnCtx* ctx, int index, bool isLocal) {
    // deduplication: upvalue یکسان فقط یکبار
    const int count = ctx->function->upvalueCount;
    for (int i = 0; i < count; ++i)
        if (ctx->upvalues[static_cast<std::size_t>(i)].index == index &&
            ctx->upvalues[static_cast<std::size_t>(i)].isLocal == isLocal)
            return i;
    ctx->upvalues.push_back(UpvalueDesc{index, isLocal});
    return ctx->function->upvalueCount++;
}

int Compiler::resolveUpvalue(FnCtx* ctx, const std::string& name) {
    if (!ctx->enclosing) return -1;   // خارج از هر تابع → global

    // اول در localsِ تابع محصورنده بگرد (یک سطح بالاتر)
    const int local = resolveLocal(ctx->enclosing, name);
    if (local != -1) {
        ctx->enclosing->locals[static_cast<std::size_t>(local)].isCaptured = true;
        return addUpvalue(ctx, local, true);
    }
    // وگرنه شاید خودِ آن تابع upvalue داشته باشد (زنجیرهٔ closureها)
    const int upvalue = resolveUpvalue(ctx->enclosing, name);
    if (upvalue != -1) return addUpvalue(ctx, upvalue, false);
    return -1;
}

void Compiler::declareLocal(const std::string& name, int) {
    ctx_->locals.push_back(Local{name, ctx_->scopeDepth, false});
}

// ============================================================
// entry
// ============================================================
ObjFunction* Compiler::compile(const std::vector<StmtPtr>& program) {
    ObjFunction* script = vm_.newFunction();
    script->name = "<script>";
    FnCtx root(script, FnType::Script);
    ctx_ = &root;
    declareLocal("", 0);   // slot 0: placeholder (در method این جای «this» است)

    for (const auto& s : program) compileStmt(s.get());

    emit(Op::Nil, 0);
    emit(Op::Return, 0);
    ctx_ = nullptr;
    return script;
}

// ============================================================
// expressions
// ============================================================
void Compiler::visit(const LiteralExpr& e) {
    if (e.isString) {
        const int idx = makeConstantString(e.str, e.line);
        emitBytes(Op::Constant, static_cast<std::uint8_t>(idx), e.line);
    } else {
        const int idx = makeConstant(e.value);
        emitBytes(Op::Constant, static_cast<std::uint8_t>(idx), e.line);
    }
}

void Compiler::visit(const VariableExpr& e) {
    if (const int slot = resolveLocal(ctx_, e.name); slot != -1)
        emitBytes(Op::GetLocal, static_cast<std::uint8_t>(slot), e.line);
    else if (const int uv = resolveUpvalue(ctx_, e.name); uv != -1)
        emitBytes(Op::GetUpvalue, static_cast<std::uint8_t>(uv), e.line);
    else {
        const int idx = makeConstantString(e.name, e.line);
        emitBytes(Op::GetGlobal, static_cast<std::uint8_t>(idx), e.line);
    }
}

void Compiler::visit(const AssignExpr& e) {
    compileExpr(e.value.get());   // مقدار روی stack — SetLocal/Global بدون pop می‌ماند

    if (const int slot = resolveLocal(ctx_, e.name); slot != -1)
        emitBytes(Op::SetLocal, static_cast<std::uint8_t>(slot), e.line);
    else if (const int uv = resolveUpvalue(ctx_, e.name); uv != -1)
        emitBytes(Op::SetUpvalue, static_cast<std::uint8_t>(uv), e.line);
    else {
        const int idx = makeConstantString(e.name, e.line);
        emitBytes(Op::SetGlobal, static_cast<std::uint8_t>(idx), e.line);
    }
}

void Compiler::visit(const UnaryExpr& e) {
    compileExpr(e.operand.get());
    emit(e.op == TokenType::Minus ? Op::Negate : Op::Not, e.line);
}

void Compiler::visit(const BinaryExpr& e) {
    compileExpr(e.left.get());
    compileExpr(e.right.get());
    switch (e.op) {
        case TokenType::Plus:         emit(Op::Add, e.line);      break;
        case TokenType::Minus:        emit(Op::Sub, e.line);      break;
        case TokenType::Star:         emit(Op::Mul, e.line);      break;
        case TokenType::Slash:        emit(Op::Div, e.line);      break;
        case TokenType::EqualEqual:   emit(Op::Equal, e.line);    break;
        case TokenType::BangEqual:    emit(Op::Not, e.line); emit(Op::Equal, e.line); break;
        case TokenType::Greater:      emit(Op::Greater, e.line);  break;
        case TokenType::Less:         emit(Op::Less, e.line);     break;
        case TokenType::GreaterEqual: emit(Op::Less, e.line); emit(Op::Not, e.line); break;
        case TokenType::LessEqual:    emit(Op::Greater, e.line); emit(Op::Not, e.line); break;
        default: error(e.line, "unknown binary operator"); break;
    }
}

// and / or با short-circuit — نتیجهٔ عبارت «مقدارِ» عملوند است نه bool
void Compiler::visit(const LogicalExpr& e) {
    compileExpr(e.left.get());

    if (e.op == TokenType::And) {
        const int endJump = emitJump(Op::JumpIfFalse, e.line);
        emit(Op::Pop, e.line);
        compileExpr(e.right.get());
        patchJump(endJump);
    } else {   // Or
        const int elseJump = emitJump(Op::JumpIfFalse, e.line);
        const int endJump  = emitJump(Op::Jump, e.line);
        patchJump(elseJump);
        emit(Op::Pop, e.line);
        compileExpr(e.right.get());
        patchJump(endJump);
    }
}

void Compiler::visit(const GroupingExpr& e) { compileExpr(e.inner.get()); }

void Compiler::visit(const CallExpr& e) {
    compileExpr(e.callee.get());
    for (const auto& a : e.args) compileExpr(a.get());
    emitBytes(Op::Call, static_cast<std::uint8_t>(e.args.size()), e.line);
}

void Compiler::visit(const GetExpr& e) {
    compileExpr(e.object.get());
    const int idx = makeConstantString(e.field, e.line);
    emitBytes(Op::GetProp, static_cast<std::uint8_t>(idx), e.line);
}

void Compiler::visit(const SetExpr& e) {
    compileExpr(e.object.get());   // stack: [obj, ...]
    compileExpr(e.value.get());    // stack: [obj, value]
    const int idx = makeConstantString(e.field, e.line);
    emitBytes(Op::SetProp, static_cast<std::uint8_t>(idx), e.line);
}

void Compiler::visit(const ThisExpr& e) {
    emitBytes(Op::GetLocal, 0, e.line);   // slot 0 در method همیشه «this» است
}

void Compiler::visit(const SuperExpr& e) {
    // receiver (this) سپس متدِ superclass
    emitBytes(Op::GetLocal, 0, e.line);
    const int uv = resolveUpvalue(ctx_, "superclass");
    if (uv == -1) { error(e.line, "internal: superclass upvalue not resolved"); return; }
    const int nameIdx = makeConstantString(e.method, e.line);
    emit(Op::GetSuper, e.line);
    emitByte(static_cast<std::uint8_t>(nameIdx), e.line);
    emitByte(static_cast<std::uint8_t>(uv), e.line);
}

// ============================================================
// statements
// ============================================================
void Compiler::visit(const ExprStmt& s) {
    compileExpr(s.expr.get());
    emit(Op::Pop, s.line);
}

void Compiler::visit(const PrintStmt& s) {
    compileExpr(s.expr.get());
    emit(Op::Print, s.line);
}

void Compiler::visit(const VarStmt& s) {
    // مقدار (یا nil)
    if (s.init) compileExpr(s.init.get());
    else        emit(Op::Nil, s.line);

    if (ctx_->scopeDepth > 0) {
        declareLocal(s.name, s.line);   // مقدار همین الان روی stack است = slot
    } else {
        const int idx = makeConstantString(s.name, s.line);
        emitBytes(Op::DefineGlobal, static_cast<std::uint8_t>(idx), s.line);
    }
}

void Compiler::visit(const BlockStmt& s) {
    beginScope();
    for (const auto& st : s.statements) compileStmt(st.get());
    endScope(s.line);
}

void Compiler::visit(const IfStmt& s) {
    compileExpr(s.cond.get());

    const int elseJump = emitJump(Op::JumpIfFalse, s.line);
    emit(Op::Pop, s.line);               // condition (true path)
    compileStmt(s.thenBranch.get());

    const int endJump = emitJump(Op::Jump, s.line);
    patchJump(elseJump);
    emit(Op::Pop, s.line);               // condition (false path)
    if (s.elseBranch) compileStmt(s.elseBranch.get());
    patchJump(endJump);
}

void Compiler::visit(const WhileStmt& s) {
    const int loopStart = static_cast<int>(currentFunction()->chunk->count());

    compileExpr(s.cond.get());
    const int exitJump = emitJump(Op::JumpIfFalse, s.line);
    emit(Op::Pop, s.line);
    compileStmt(s.body.get());
    emitLoop(loopStart, s.line);

    patchJump(exitJump);
    emit(Op::Pop, s.line);
}

void Compiler::compileFunctionBody(const FunctionStmt& fn, FnType type) {
    ObjFunction* function = vm_.newFunction();
    function->name = fn.name;
    function->arity = static_cast<int>(fn.params.size());

    FnCtx fnCtx(function, type);
    fnCtx.enclosing = ctx_;
    ctx_ = &fnCtx;

    // slot 0: this (متد) یا placeholder
    declareLocal(type == FnType::Function ? "" : "this", fn.line);
    for (const auto& p : fn.params) declareLocal(p, fn.line);

    // بدنهٔ تابع یک scope است: varهای داخل تابع local هستند نه global
    beginScope();
    for (const auto& st : fn.body) compileStmt(st.get());
    // endScope لازم نیست — OP_RETURN پشته را کامل بازنشانی می‌کند

    if (type == FnType::Initializer) {   // init همیشه this برمی‌گرداند
        emit(Op::GetLocal, fn.line); emitByte(0, fn.line);
        emit(Op::Return, fn.line);
    } else {
        emit(Op::Nil, fn.line);
        emit(Op::Return, fn.line);
    }

    ctx_ = fnCtx.enclosing;

    // Closure + توصیف upvalueها
    const int fnIdx = makeConstant(Value::ofObj(function));
    emit(Op::Closure, fn.line);
    emitByte(static_cast<std::uint8_t>(fnIdx), fn.line);
    emitByte(static_cast<std::uint8_t>(function->upvalueCount), fn.line);
    for (int i = 0; i < function->upvalueCount; ++i) {
        emitByte(fnCtx.upvalues[static_cast<std::size_t>(i)].isLocal ? 1 : 0, fn.line);
        emitByte(static_cast<std::uint8_t>(fnCtx.upvalues[static_cast<std::size_t>(i)].index), fn.line);
    }
}

void Compiler::visit(const FunctionStmt& s) {
    if (ctx_->scopeDepth > 0) {
        // تابع به‌عنوان local: مقدار closure روی stack می‌نشیند
        compileFunctionBody(s, FnType::Function);
        declareLocal(s.name, s.line);
    } else {
        const int idx = makeConstantString(s.name, s.line);
        compileFunctionBody(s, FnType::Function);
        emitBytes(Op::DefineGlobal, static_cast<std::uint8_t>(idx), s.line);
    }
}

void Compiler::visit(const ReturnStmt& s) {
    if (s.value) {
        compileExpr(s.value.get());
        emit(Op::Return, s.line);
    } else {
        emit(Op::Nil, s.line);
        emit(Op::Return, s.line);
    }
}

void Compiler::visit(const ClassStmt& s) {
    const int nameIdx = makeConstantString(s.name, s.line);

    const bool hasSuper = !s.superclass.empty();
    if (hasSuper) {
        beginScope();
        // اول superclass را push می‌کنیم → local «برای capture توسط متدها»
        auto superExpr = std::make_unique<VariableExpr>();
        superExpr->name = s.superclass;
        superExpr->line = s.line;
        compileExpr(superExpr.get());
        declareLocal("superclass", s.line);
    }

    // حالا class روی stack (بالا) — ترتیب: [super, class]
    emit(Op::Class, s.line);
    emitByte(static_cast<std::uint8_t>(nameIdx), s.line);

    if (hasSuper) {
        emit(Op::Inherit, s.line);   // متدهای super را در class کپی می‌کند (peek، بدون pop)
        if (ctx_->scopeDepth > 1) declareLocal(s.name, s.line);   // در scope محلی: local
    } else if (ctx_->scopeDepth > 0) {
        declareLocal(s.name, s.line);
    }

    for (const auto& m : s.methods) {
        if (const auto* fn = dynamic_cast<const FunctionStmt*>(m.get())) {
            compileFunctionBody(*fn, fn->name == "init" ? FnType::Initializer
                                                        : FnType::Method);
            const int mIdx = makeConstantString(fn->name, fn->line);
            emit(Op::Method, fn->line);
            emitByte(static_cast<std::uint8_t>(mIdx), fn->line);   // closure→pop، متد→attach
        }
    }

    if (hasSuper) {
        if (ctx_->scopeDepth == 1) {
            // کلاس در سطح سراسری تعریف شد (depth==۱ بعد از beginScope یعنی قبلش ۰ بود)
            emitBytes(Op::DefineGlobal, static_cast<std::uint8_t>(nameIdx), s.line);
        }
        endScope(s.line);   // بستن scope superclass (و class اگر local بود)
    } else if (ctx_->scopeDepth == 0) {
        // بدون وراثت و در سطح سراسری
        emitBytes(Op::DefineGlobal, static_cast<std::uint8_t>(nameIdx), s.line);
    }
}

} // namespace toycc
