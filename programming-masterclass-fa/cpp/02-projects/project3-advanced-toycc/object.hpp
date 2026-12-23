// toycc — object.hpp — اشیاء زمان اجرا (GC-managed) و Value
#pragma once

#include <cstddef>
#include <map>
#include <memory>
#include <string>
#include <vector>

namespace toycc {

class Chunk;   // forward

// ------------------------------------------------------------
// Value — نوع مقدار در زمان اجرا: nil / bool / number / obj
struct Obj;

struct Value {
    enum class Kind { Nil, Bool, Number, Obj } kind = Kind::Nil;
    bool        boolean = false;
    double      number  = 0.0;
    Obj*        obj     = nullptr;    // GC-managed

    static Value nil() { return {}; }
    static Value ofBool(bool b) { Value v; v.kind = Kind::Bool; v.boolean = b; return v; }
    static Value ofNum(double d) { Value v; v.kind = Kind::Number; v.number = d; return v; }
    static Value ofObj(Obj* o) { Value v; v.kind = Kind::Obj; v.obj = o; return v; }

    [[nodiscard]] bool isObj() const { return kind == Kind::Obj; }
    [[nodiscard]] bool isNil() const { return kind == Kind::Nil; }

    [[nodiscard]] bool equals(const Value& other) const;   // معادل‌سازی Toy (==)
    [[nodiscard]] std::string toString() const;            // نمایش قابل‌چاپ
};

// ------------------------------------------------------------
// Obj — والد همهٔ اشیاء heap
struct Obj {
    enum class Type { String, Function, Closure, Upvalue, Class, Instance, BoundMethod };
    Type type;
    bool marked = false;
    Obj* next = nullptr;             // intrusive list برای GC sweep
    explicit Obj(Type t) : type(t) {}
    virtual ~Obj() = default;
};

// رشته
struct ObjString final : Obj {
    std::string str;
    explicit ObjString(std::string s) : Obj(Type::String), str(std::move(s)) {}
};

// تابع: امضا + bytecode
struct ObjFunction final : Obj {
    int arity = 0;
    int upvalueCount = 0;
    std::string name = "<script>";
    std::unique_ptr<Chunk> chunk;
    ObjFunction() : Obj(Type::Function), chunk(std::make_unique<Chunk>()) {}
};

// upvalue: اشاره به local زنده یا مقدار بسته‌شده
struct ObjUpvalue final : Obj {
    Value* location = nullptr;   // به داخل stack (open) اشاره می‌کند
    Value closed{};              // بعد از close شدن (capture by value)
    explicit ObjUpvalue(Value* loc) : Obj(Type::Upvalue), location(loc) {}
};

// closure: تابع + upvalueهای گرفته‌شده
struct ObjClosure final : Obj {
    ObjFunction* function = nullptr;
    std::vector<ObjUpvalue*> upvalues;
    explicit ObjClosure(ObjFunction* f) : Obj(Type::Closure), function(f) {
        if (f) upvalues.resize(static_cast<std::size_t>(f->upvalueCount), nullptr);
    }
};

// کلاس
class ObjClosure;   // forward — متدها به‌صورت closure ذخیره می‌شوند
struct ObjClass final : Obj {
    std::string name;
    std::map<std::string, ObjClosure*> methods;
    explicit ObjClass(std::string n) : Obj(Type::Class), name(std::move(n)) {}
    [[nodiscard]] ObjClosure* findMethod(const std::string& name) const;   // با وراثت (کپی در Inherit)
};

// نمونهٔ کلاس
struct ObjInstance final : Obj {
    ObjClass* klass = nullptr;
    std::map<std::string, Value> fields;
    explicit ObjInstance(ObjClass* k) : Obj(Type::Instance), klass(k) {}
};

// متد bound: receiver + closure
struct ObjBoundMethod final : Obj {
    Value receiver;
    ObjClosure* method = nullptr;
    ObjBoundMethod(Value r, ObjClosure* m) : Obj(Type::BoundMethod), receiver(r), method(m) {}
};

// ------------------------------------------------------------
// Opcodeها — bytecode استک‌محور
enum class Op : std::uint8_t {
    Constant,        // [const idx]
    Nil, True, False,
    Pop,
    GetLocal,        // [slot]
    SetLocal,        // [slot]
    GetGlobal,       // [const idx: name]
    DefineGlobal,    // [const idx: name]
    SetGlobal,       // [const idx: name]
    GetUpvalue,      // [idx]
    SetUpvalue,      // [idx]
    GetProp,         // [const idx: name]
    SetProp,         // [const idx: name]
    GetSuper,        // [const idx: name]
    Equal, Greater, Less,
    Add, Sub, Mul, Div,
    Not, Negate,
    Jump,            // [offset 2 bytes]
    JumpIfFalse,     // [offset 2 bytes]
    Loop,            // [offset 2 bytes]
    Call,            // [argc]
    Closure,         // [const idx: fn] [uvCount] × [isLocal, idx]
    CloseUpvalue,
    Class,           // [const idx: name]
    Inherit,
    Method,          // [const idx: name]
    Return,
    Print,
};

// ------------------------------------------------------------
// Chunk — bytecode + ثابت‌ها + شمارهٔ خط (برای پیام خطای runtime)
class Chunk {
public:
    void write(Op op, int line);
    void writeByte(std::uint8_t b, int line);          // عملوندها
    [[nodiscard]] std::size_t count() const { return code_.size(); }

    [[nodiscard]] std::uint8_t operator[](std::size_t i) const { return code_[i]; }
    [[nodiscard]] Op opAt(std::size_t i) const { return static_cast<Op>(code_[i]); }
    [[nodiscard]] std::vector<std::uint8_t>& raw() { return code_; }   // برای patchJump

    // افزودن ثابت؛ اگر تکراری باشد index قبلی (deduplication سبک)
    [[nodiscard]] int addConstant(Value v);

    [[nodiscard]] const std::vector<Value>& constants() const { return constants_; }

    [[nodiscard]] const Value& constantAt(std::size_t i) const { return constants_[i]; }
    [[nodiscard]] int lineAt(std::size_t i) const { return lines_[i]; }

private:
    std::vector<std::uint8_t> code_;
    std::vector<int> lines_;
    std::vector<Value> constants_;
};

} // namespace toycc
