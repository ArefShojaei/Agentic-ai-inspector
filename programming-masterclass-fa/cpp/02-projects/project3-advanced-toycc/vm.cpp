// toycc — vm.cpp — ماشین مجازی: interpret loop + closures + GC (mark-sweep)
#include "vm.hpp"

#include "compiler.hpp"
#include "lexer.hpp"
#include "parser.hpp"
#include "resolver.hpp"

#include <iostream>
#include <utility>

namespace toycc {

namespace {
// استثنای داخلی برای unwind از interpret loop به run()
struct RtError {
    std::string message;
};
} // namespace

VM::VM() {
    // reserve پایدار: pointerهای داخل stack (upvalueها) هرگز invalid نمی‌شوند
    stack_.reserve(kStackMax);
    frames_.reserve(kFramesMax);
}

VM::~VM() {
    // آزادسازی همهٔ اشیاء — intrusive list
    Obj* obj = objects_;
    while (obj) {
        Obj* next = obj->next;
        delete obj;
        obj = next;
    }
}

// ============================================================
// pipeline کامل: lex → parse → resolve → compile → run
// ============================================================
ExitCode VM::interpret(const std::string& source) {
    ErrorReporter errors;

    auto tokens = Lexer(source).scanTokens(errors);
    Parser parser(std::move(tokens), errors);
    auto program = parser.parseProgram();

    Resolver resolver(errors);
    resolver.resolveProgram(program);

    if (errors.hadError()) {
        errors.printAll("compile");
        return ExitCode::CompileError;
    }

    // در فاز کامپایل GC خاموش است: ثابت‌ها هنوز از هیچ root قابل‌دسترس نیستند
    gcDisabled_ = true;
    Compiler compiler(*this, errors);
    ObjFunction* script = compiler.compile(program);
    gcDisabled_ = false;

    if (errors.hadError() || !script) {
        errors.printAll("compile");
        return ExitCode::CompileError;
    }
    return run(script);
}

// ============================================================
// stack helpers
// ============================================================
void VM::push(Value v) {
    if (stack_.size() >= kStackMax)
        throw RtError{"stack overflow"};
    stack_.push_back(v);
}

Value VM::pop() {
    const Value v = stack_.back();
    stack_.pop_back();
    return v;
}

Value VM::peek(std::size_t distance) const {
    return stack_[stack_.size() - 1 - distance];
}

bool VM::isFalsy(const Value& v) const {
    return v.kind == Value::Kind::Nil ||
          (v.kind == Value::Kind::Bool && !v.boolean);
}

void VM::runtimeError(int line, const std::string& msg) {
    if (line > 0) std::fprintf(stderr, "[toycc:runtime] خط %d: %s\n", line, msg.c_str());
    else          std::fprintf(stderr, "[toycc:runtime] %s\n", msg.c_str());
    throw RtError{msg};
}

// ============================================================
// allocation + GC (mark & sweep)
// ============================================================
ObjString* VM::newString(std::string s) {
    return allocate<ObjString>(std::move(s));
}

ObjFunction* VM::newFunction() {
    return allocate<ObjFunction>();
}

void VM::maybeGC() {
    if (!gcDisabled_ && objectCount_ >= gcThreshold_)
        collectGarbage();
}

void VM::runGC() { collectGarbage(); }

void VM::markValue(const Value& v) {
    if (v.kind == Value::Kind::Obj && v.obj) markObj(v.obj);
}

void VM::markObj(Obj* obj) {
    if (!obj || obj->marked) return;
    obj->marked = true;

    switch (obj->type) {
        case Obj::Type::String:
            break;   // leaf — فرزندی ندارد
        case Obj::Type::Function: {
            const auto* f = static_cast<ObjFunction*>(obj);
            for (const auto& c : f->chunk->constants()) markValue(c);
            break;
        }
        case Obj::Type::Closure: {
            const auto* c = static_cast<ObjClosure*>(obj);
            markObj(c->function);
            for (const auto& uv : c->upvalues) if (uv) markObj(uv);
            break;
        }
        case Obj::Type::Upvalue:
            markValue(static_cast<ObjUpvalue*>(obj)->closed);
            break;
        case Obj::Type::Class: {
            const auto* k = static_cast<ObjClass*>(obj);
            for (const auto& [name, m] : k->methods) markObj(m);
            break;
        }
        case Obj::Type::Instance: {
            const auto* inst = static_cast<ObjInstance*>(obj);
            if (inst->klass) markObj(inst->klass);
            for (const auto& [name, v] : inst->fields) markValue(v);
            break;
        }
        case Obj::Type::BoundMethod: {
            const auto* bm = static_cast<ObjBoundMethod*>(obj);
            markValue(bm->receiver);
            if (bm->method) markObj(bm->method);
            break;
        }
    }
}

void VM::markRoots() {
    for (const auto& v : stack_) markValue(v);          // ۱. پشتهٔ مقدارها
    for (const auto& f : frames_) markObj(f.closure);   // ۲. فریم‌های فعال
    for (const auto& [name, v] : globals_) markValue(v);// ۳. متغیرهای سراسری
    for (const auto& uv : openUpvalues_) markObj(uv);   // ۴. upvalueهای باز
}

void VM::sweep() {
    Obj** ptr = &objects_;
    while (*ptr) {
        Obj* obj = *ptr;
        if (obj->marked) {
            obj->marked = false;   // ریست برای دور بعدی
            ptr = &obj->next;
        } else {
            *ptr = obj->next;
            delete obj;
            --objectCount_;
        }
    }
}

void VM::collectGarbage() {
    markRoots();
    sweep();
    gcThreshold_ = objectCount_ * 2 > 1024 ? objectCount_ * 2 : 1024;
}

// ============================================================
// upvalues
// ============================================================
ObjUpvalue* VM::captureUpvalue(std::size_t stackIndex) {
    // اگر همین slot قبلاً capture شده، همان را برگردان (اشتراک)
    for (ObjUpvalue* uv : openUpvalues_)
        if (uv->location == &stack_[stackIndex]) return uv;

    ObjUpvalue* uv = allocate<ObjUpvalue>(&stack_[stackIndex]);
    openUpvalues_.push_back(uv);
    return uv;
}

void VM::closeUpvalues(std::size_t fromIndex) {
    // هر upvalue که به slotهای >= fromIndex اشاره می‌کند را «ببند»
    const Value* from = &stack_[fromIndex];
    std::size_t w = 0;
    for (std::size_t r = 0; r < openUpvalues_.size(); ++r) {
        ObjUpvalue* uv = openUpvalues_[r];
        if (uv->location >= from) {
            uv->closed = *uv->location;
            uv->location = &uv->closed;   // از این پس به خودش اشاره می‌کند
        } else {
            openUpvalues_[w++] = uv;
        }
    }
    openUpvalues_.resize(w);
}

// ============================================================
// calls
// ============================================================
bool VM::call(ObjClosure* closure, int argc, int line) {
    if (argc != closure->function->arity)
        runtimeError(line, "expected " + std::to_string(closure->function->arity) +
                           " arguments but got " + std::to_string(argc));
    if (frames_.size() >= kFramesMax)
        runtimeError(line, "stack overflow (too many nested calls)");

    CallFrame fr;
    fr.closure = closure;
    fr.ip = 0;
    fr.base = stack_.size() - static_cast<std::size_t>(argc) - 1;   // slot 0 = callee/this
    frames_.push_back(fr);
    return true;
}

void VM::callClosure(ObjClosure* closure, int argc) {
    call(closure, argc, 0);
}

void VM::callValue(Value callee, int argc) {
    if (callee.kind != Value::Kind::Obj)
        runtimeError(0, "can only call functions and classes");

    switch (callee.obj->type) {
        case Obj::Type::Closure:
            call(static_cast<ObjClosure*>(callee.obj), argc, 0);
            return;

        case Obj::Type::Class: {
            auto* klass = static_cast<ObjClass*>(callee.obj);
            // جای callee را با instance عوض می‌کنیم → slot 0 = this
            auto* inst = allocate<ObjInstance>(klass);
            stack_[stack_.size() - static_cast<std::size_t>(argc) - 1] = Value::ofObj(inst);

            if (ObjClosure* init = klass->findMethod("init")) {
                call(init, argc, 0);   // init با receiver=instance اجرا می‌شود
            } else if (argc != 0) {
                runtimeError(0, "expected 0 arguments but got " + std::to_string(argc));
            }
            return;
        }

        case Obj::Type::BoundMethod: {
            auto* bound = static_cast<ObjBoundMethod*>(callee.obj);
            // receiver جای callee می‌نشیند → slot 0 = this
            stack_[stack_.size() - static_cast<std::size_t>(argc) - 1] = bound->receiver;
            call(bound->method, argc, 0);
            return;
        }

        default:
            runtimeError(0, "can only call functions and classes");
    }
}

// ============================================================
// run — interpret loop
// ============================================================
ExitCode VM::run(ObjFunction* script) {
    stack_.clear();
    frames_.clear();
    openUpvalues_.clear();

    // ساخت closure اسکریپت — GC موقتاً خاموش چون script هنوز root نشده
    gcDisabled_ = true;
    auto* closure = allocate<ObjClosure>(script);
    gcDisabled_ = false;

    push(Value::ofObj(closure));
    callClosure(closure, 0);

    // frame به‌صورت macro: هر بار frames_.back() — امن در برابر push/pop فریم
#define FRAME()     (frames_.back())
#define READ_BYTE() (FRAME().closure->function->chunk->raw()[FRAME().ip++])
#define READ_CONST()(FRAME().closure->function->chunk->constantAt(READ_BYTE()))
#define CUR_LINE()  (FRAME().closure->function->chunk->lineAt(FRAME().ip - 1))
#define PUSH(v)     push(v)
#define POP()       pop()
#define BINARY_NUM(op) do {                                      \
        if (peek(0).kind != Value::Kind::Number ||               \
            peek(1).kind != Value::Kind::Number) {               \
            runtimeError(static_cast<int>(CUR_LINE()),           \
                         "operands must be numbers");            \
        }                                                        \
        const double b = POP().number, a = POP().number;         \
        PUSH(Value::ofNum(a op b));                              \
    } while (false)

#define BINARY_CMP(op) do {                                       \
        if (peek(0).kind != Value::Kind::Number ||                \
            peek(1).kind != Value::Kind::Number) {                \
            runtimeError(static_cast<int>(CUR_LINE()),            \
                         "operands must be numbers");             \
        }                                                         \
        const double b = POP().number, a = POP().number;          \
        PUSH(Value::ofBool(a op b));                              \
    } while (false)

    try {
        while (true) {
            const Op instruction = static_cast<Op>(READ_BYTE());
            switch (instruction) {
                case Op::Constant:  PUSH(READ_CONST());           break;
                case Op::Nil:       PUSH(Value::nil());           break;
                case Op::True:      PUSH(Value::ofBool(true));    break;
                case Op::False:     PUSH(Value::ofBool(false));   break;
                case Op::Pop:       (void)POP();                  break;

                case Op::GetLocal: {
                    const std::uint8_t slot = READ_BYTE();
                    PUSH(stack_[FRAME().base + slot]);
                    break;
                }
                case Op::SetLocal: {
                    const std::uint8_t slot = READ_BYTE();
                    stack_[FRAME().base + slot] = peek(0);   // بدون pop
                    break;
                }
                case Op::GetGlobal: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);
                    if (const auto it = globals_.find(name->str); it != globals_.end())
                        PUSH(it->second);
                    else
                        runtimeError(static_cast<int>(CUR_LINE()),
                                     "undefined variable '" + name->str + "'");
                    break;
                }
                case Op::DefineGlobal: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);
                    globals_[name->str] = peek(0);
                    (void)POP();
                    break;
                }
                case Op::SetGlobal: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);
                    if (const auto it = globals_.find(name->str); it != globals_.end()) {
                        it->second = peek(0);              // بدون pop
                    } else {
                        runtimeError(static_cast<int>(CUR_LINE()),
                                     "undefined variable '" + name->str + "'");
                    }
                    break;
                }
                case Op::GetUpvalue: {
                    const std::uint8_t idx = READ_BYTE();
                    PUSH(*FRAME().closure->upvalues[idx]->location);
                    break;
                }
                case Op::SetUpvalue: {
                    const std::uint8_t idx = READ_BYTE();
                    *FRAME().closure->upvalues[idx]->location = peek(0);
                    break;
                }

                case Op::GetProp: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);

                    if (peek(0).kind == Value::Kind::Obj &&
                        peek(0).obj->type == Obj::Type::Instance) {
                        auto* inst = static_cast<ObjInstance*>(peek(0).obj);
                        // ۱) field؟
                        if (const auto it = inst->fields.find(name->str);
                            it != inst->fields.end()) {
                            (void)POP();
                            PUSH(it->second);
                            break;
                        }
                        // ۲) متد؟ → bind با receiver
                        ObjClosure* method =
                            inst->klass ? inst->klass->findMethod(name->str) : nullptr;
                        if (method) {
                            const Value receiver = POP();
                            auto* bound = allocate<ObjBoundMethod>(receiver, method);
                            PUSH(Value::ofObj(bound));
                            break;
                        }
                        runtimeError(static_cast<int>(CUR_LINE()),
                                     "undefined property '" + name->str + "'");
                    }
                    runtimeError(static_cast<int>(CUR_LINE()),
                                 "only instances have properties");
                }
                case Op::SetProp: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);
                    if (peek(1).kind == Value::Kind::Obj &&
                        peek(1).obj->type == Obj::Type::Instance) {
                        auto* inst = static_cast<ObjInstance*>(peek(1).obj);
                        inst->fields[name->str] = peek(0);   // value
                        (void)POP();                               // instance حذف؛ value می‌ماند
                        break;
                    }
                    runtimeError(static_cast<int>(CUR_LINE()),
                                 "only instances have fields");
                }
                case Op::GetSuper: {
                    const std::uint8_t nameIdx = READ_BYTE();
                    const std::uint8_t uvIdx   = READ_BYTE();
                    const auto& nameStr =
                        static_cast<const ObjString*>(
                            FRAME().closure->function->chunk->constantAt(nameIdx).obj)->str;

                    const Value superV = *FRAME().closure->upvalues[uvIdx]->location;
                    auto* superclass = static_cast<ObjClass*>(superV.obj);

                    const Value receiver = POP();
                    ObjClosure* method = superclass->findMethod(nameStr);
                    if (!method)
                        runtimeError(static_cast<int>(CUR_LINE()),
                                     "undefined property '" + nameStr + "'");
                    auto* bound = allocate<ObjBoundMethod>(receiver, method);
                    PUSH(Value::ofObj(bound));
                    break;
                }

                case Op::Equal: {
                    const Value b = POP(), a = POP();
                    PUSH(Value::ofBool(a.equals(b)));
                    break;
                }
                case Op::Greater: BINARY_CMP(>); break;
                case Op::Less:    BINARY_CMP(<); break;

                case Op::Add: {
                    if (peek(0).kind == Value::Kind::Number &&
                        peek(1).kind == Value::Kind::Number) {
                        const double b = POP().number, a = POP().number;
                        PUSH(Value::ofNum(a + b));
                    } else if ((peek(0).kind == Value::Kind::Obj &&
                                peek(0).obj && peek(0).obj->type == Obj::Type::String) ||
                               (peek(1).kind == Value::Kind::Obj &&
                                peek(1).obj && peek(1).obj->type == Obj::Type::String)) {
                        // اکستنشن Toy نسبت به Lox: رشته + هر چیز → concat
                        // عملوندها روی stack → قبل از allocation محافظت‌شده‌اند
                        const std::string s1 = peek(1).toString();
                        const std::string s2 = peek(0).toString();
                        auto* result = allocate<ObjString>(s1 + s2);
                        (void)POP(); (void)POP();
                        PUSH(Value::ofObj(result));
                    } else {
                        runtimeError(static_cast<int>(CUR_LINE()),
                                     "operands must be two numbers or two strings");
                    }
                    break;
                }
                case Op::Sub: BINARY_NUM(-); break;
                case Op::Mul: BINARY_NUM(*); break;
                case Op::Div: {
                    if (peek(0).kind != Value::Kind::Number ||
                        peek(1).kind != Value::Kind::Number)
                        runtimeError(static_cast<int>(CUR_LINE()), "operands must be numbers");
                    const double b = POP().number, a = POP().number;
                    if (b == 0)
                        runtimeError(static_cast<int>(CUR_LINE()), "division by zero");
                    PUSH(Value::ofNum(a / b));
                    break;
                }

                case Op::Not: {
                    const Value v = POP();
                    PUSH(Value::ofBool(isFalsy(v)));
                    break;
                }
                case Op::Negate: {
                    if (peek(0).kind != Value::Kind::Number)
                        runtimeError(static_cast<int>(CUR_LINE()), "operand must be a number");
                    const Value v = POP();
                    PUSH(Value::ofNum(-v.number));
                    break;
                }

                case Op::Jump: {
                    const std::uint16_t off =
                        static_cast<std::uint16_t>((READ_BYTE() << 8) | READ_BYTE());
                    FRAME().ip += off;
                    break;
                }
                case Op::JumpIfFalse: {
                    const std::uint16_t off =
                        static_cast<std::uint16_t>((READ_BYTE() << 8) | READ_BYTE());
                    if (isFalsy(peek(0))) FRAME().ip += off;   // peek — pop نمی‌کند
                    break;
                }
                case Op::Loop: {
                    const std::uint16_t off =
                        static_cast<std::uint16_t>((READ_BYTE() << 8) | READ_BYTE());
                    FRAME().ip -= off;
                    break;
                }

                case Op::Call: {
                    const std::uint8_t argc = READ_BYTE();
                    callValue(peek(static_cast<std::size_t>(argc)), argc);
                    break;
                }

                case Op::Closure: {
                    const std::uint8_t fnIdx = READ_BYTE();
                    const std::uint8_t uvCount = READ_BYTE();
                    auto* fn = static_cast<ObjFunction*>(
                        FRAME().closure->function->chunk->constantAt(fnIdx).obj);
                    auto* newClosure = allocate<ObjClosure>(fn);
                    for (int i = 0; i < uvCount; ++i) {
                        const std::uint8_t isLocal = READ_BYTE();
                        const std::uint8_t index = READ_BYTE();
                        if (isLocal) {
                            // capture از stack همین فریم
                            newClosure->upvalues[static_cast<std::size_t>(i)] =
                                captureUpvalue(FRAME().base + index);
                        } else {
                            // به اشتراک با closure محصورکننده
                            newClosure->upvalues[static_cast<std::size_t>(i)] =
                                FRAME().closure->upvalues[index];
                        }
                    }
                    PUSH(Value::ofObj(newClosure));
                    break;
                }
                case Op::CloseUpvalue:
                    // بستن upvalueهای سطح بالا + pop خودِ local
                    closeUpvalues(stack_.size() - 1);
                    (void)POP();
                    break;

                case Op::Class: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);
                    auto* klass = allocate<ObjClass>(name->str);
                    PUSH(Value::ofObj(klass));
                    break;
                }
                case Op::Inherit: {
                    // stack: [super, class] — بدون pop (super برای capture محلی می‌ماند)
                    if (peek(1).kind != Value::Kind::Obj ||
                        peek(1).obj->type != Obj::Type::Class)
                        runtimeError(static_cast<int>(CUR_LINE()),
                                     "superclass must be a class");
                    auto* super = static_cast<ObjClass*>(peek(1).obj);
                    auto* sub   = static_cast<ObjClass*>(peek(0).obj);
                    // کپی متدهای superclass (که subclass خودش override نکرده)
                    for (const auto& [mname, m] : super->methods)
                        if (!sub->methods.count(mname)) sub->methods[mname] = m;
                    break;
                }
                case Op::Method: {
                    const Value nameV = READ_CONST();
                    const auto* name = static_cast<const ObjString*>(nameV.obj);
                    const Value closureV = POP();
                    auto* methodClosure = static_cast<ObjClosure*>(closureV.obj);
                    auto* klass = static_cast<ObjClass*>(peek(0).obj);
                    klass->methods[name->str] = methodClosure;
                    break;
                }

                case Op::Return: {
                    const Value result = POP();
                    const std::size_t base = FRAME().base;
                    closeUpvalues(base);
                    stack_.resize(base);          // callee + args حذف
                    frames_.pop_back();
                    if (frames_.empty())
                        return ExitCode::Ok;     // پایان اسکریپت
                    PUSH(result);
                    break;
                }

                case Op::Print: {
                    const Value v = POP();
                    std::cout << v.toString() << '\n';
                    break;
                }
            }
        }
    } catch (const RtError&) {
        return ExitCode::RuntimeError;
    }

#undef FRAME
#undef READ_BYTE
#undef READ_CONST
#undef CUR_LINE
#undef PUSH
#undef POP
#undef BINARY_NUM
#undef BINARY_CMP
}

// ============================================================
// disassembler — برای --dump
// ============================================================
namespace {
const char* opName(Op op) {
    switch (op) {
        case Op::Constant:     return "CONSTANT";
        case Op::Nil:          return "NIL";
        case Op::True:         return "TRUE";
        case Op::False:        return "FALSE";
        case Op::Pop:          return "POP";
        case Op::GetLocal:     return "GET_LOCAL";
        case Op::SetLocal:     return "SET_LOCAL";
        case Op::GetGlobal:    return "GET_GLOBAL";
        case Op::DefineGlobal: return "DEFINE_GLOBAL";
        case Op::SetGlobal:    return "SET_GLOBAL";
        case Op::GetUpvalue:   return "GET_UPVALUE";
        case Op::SetUpvalue:   return "SET_UPVALUE";
        case Op::GetProp:      return "GET_PROP";
        case Op::SetProp:      return "SET_PROP";
        case Op::GetSuper:     return "GET_SUPER";
        case Op::Equal:        return "EQUAL";
        case Op::Greater:      return "GREATER";
        case Op::Less:         return "LESS";
        case Op::Add:          return "ADD";
        case Op::Sub:          return "SUB";
        case Op::Mul:          return "MUL";
        case Op::Div:          return "DIV";
        case Op::Not:          return "NOT";
        case Op::Negate:       return "NEGATE";
        case Op::Jump:         return "JUMP";
        case Op::JumpIfFalse:  return "JUMP_IF_FALSE";
        case Op::Loop:         return "LOOP";
        case Op::Call:         return "CALL";
        case Op::Closure:      return "CLOSURE";
        case Op::CloseUpvalue: return "CLOSE_UPVALUE";
        case Op::Class:        return "CLASS";
        case Op::Inherit:      return "INHERIT";
        case Op::Method:       return "METHOD";
        case Op::Return:       return "RETURN";
        case Op::Print:        return "PRINT";
    }
    return "?";
}
} // namespace

void disassembleChunk(const Chunk& chunk, const std::string& name) {
    std::printf("== %s ==\n", name.c_str());
    for (std::size_t offset = 0; offset < chunk.count();) {
        std::printf("%04zu %-16s", offset, opName(chunk.opAt(offset)));
        const Op op = chunk.opAt(offset);
        ++offset;
        switch (op) {
            case Op::Constant:
            case Op::GetGlobal: case Op::DefineGlobal: case Op::SetGlobal:
            case Op::GetProp:  case Op::SetProp:
            case Op::Class:    case Op::Method:
            case Op::GetLocal: case Op::SetLocal:
            case Op::GetUpvalue: case Op::SetUpvalue:
            case Op::Call:
                std::printf(" %d", chunk[offset]);
                ++offset;
                break;
            case Op::GetSuper:
                std::printf(" %d %d", chunk[offset], chunk[offset + 1]);
                offset += 2;
                break;
            case Op::Jump: case Op::JumpIfFalse: case Op::Loop:
                std::printf(" %+d", (chunk[offset] << 8) | chunk[offset + 1]);
                offset += 2;
                break;
            case Op::Closure: {
                const int fnIdx = chunk[offset++];
                const int uvCount = chunk[offset++];
                std::printf(" fn=%d upvalues=%d", fnIdx, uvCount);
                for (int i = 0; i < uvCount; ++i) {
                    const int isLocal = chunk[offset++];
                    const int index = chunk[offset++];
                    std::printf(" [%s %d]", isLocal ? "local" : "upvalue", index);
                }
                break;
            }
            default: break;
        }
        std::printf("\n");
    }
    // توابع تودرتو (constantهای function) را هم dump کن
    for (const auto& c : chunk.constants()) {
        if (c.kind == Value::Kind::Obj && c.obj && c.obj->type == Obj::Type::Function) {
            const auto* f = static_cast<const ObjFunction*>(c.obj);
            disassembleChunk(*f->chunk, "fn " + f->name);
        }
    }
}

void disassembleInstruction(const Chunk& chunk, std::size_t offset) {
    std::printf("%04zu %s\n", offset, opName(chunk.opAt(offset)));
}

} // namespace toycc
