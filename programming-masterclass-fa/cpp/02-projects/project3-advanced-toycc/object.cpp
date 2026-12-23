// toycc — object.cpp — پیاده‌سازی Chunk و Value و متدهای Obj
#include "object.hpp"

#include <cmath>
#include <cstdio>

namespace toycc {

// ---------------- Chunk ----------------
void Chunk::write(Op op, int line) {
    code_.push_back(static_cast<std::uint8_t>(op));
    lines_.push_back(line);
}

void Chunk::writeByte(std::uint8_t b, int line) {
    code_.push_back(b);
    lines_.push_back(line);
}

int Chunk::addConstant(Value v) {
    // جستجوی خطی برای deduplication — در فاز کامپایل، نه runtime
    for (std::size_t i = 0; i < constants_.size(); ++i)
        if (constants_[i].equals(v)) return static_cast<int>(i);
    constants_.push_back(std::move(v));
    return static_cast<int>(constants_.size() - 1);
}

// ---------------- Value ----------------
bool Value::equals(const Value& other) const {
    // معادل‌سازی Toy: مقایسهٔ نوع-محور؛ اشیاء با identity
    if (kind != other.kind) return false;
    switch (kind) {
        case Kind::Nil:    return true;
        case Kind::Bool:   return boolean == other.boolean;
        case Kind::Number: return number == other.number;
        case Kind::Obj:    return obj == other.obj;
    }
    return false;
}

namespace {

// فرمت عدد به سبک Toy: عدد صحیح بدون ممیز (3 نه 3.0)
void numberToString(std::string& out, double d) {
    if (std::isnan(d)) { out += "nan"; return; }
    if (std::isinf(d)) { out += (d < 0 ? "-inf" : "inf"); return; }
    if (d == std::floor(d) && std::fabs(d) < 1e15) {
        char buf[32];
        std::snprintf(buf, sizeof buf, "%lld", static_cast<long long>(d));
        out += buf;
    } else {
        char buf[32];
        std::snprintf(buf, sizeof buf, "%.15g", d);
        out += buf;
    }
}

void functionToString(std::string& out, const ObjFunction* f) {
    if (!f || f->name == "<script>") { out += "<script>"; return; }
    out += "<fn ";
    out += f->name;
    out += '>';
}

void valueToStringImpl(std::string& out, const Value& v) {
    switch (v.kind) {
        case Value::Kind::Nil:    out += "nil"; break;
        case Value::Kind::Bool:   out += v.boolean ? "true" : "false"; break;
        case Value::Kind::Number: numberToString(out, v.number); break;
        case Value::Kind::Obj: {
            const Obj* obj = v.obj;
            switch (obj->type) {
                case Obj::Type::String:
                    out += static_cast<const ObjString*>(obj)->str; break;
                case Obj::Type::Function:
                    functionToString(out, static_cast<const ObjFunction*>(obj)); break;
                case Obj::Type::Closure:
                    functionToString(out, static_cast<const ObjClosure*>(obj)->function); break;
                case Obj::Type::Upvalue:
                    out += "<upvalue>"; break;
                case Obj::Type::Class:
                    out += static_cast<const ObjClass*>(obj)->name; break;
                case Obj::Type::Instance: {
                    const auto* inst = static_cast<const ObjInstance*>(obj);
                    out += inst->klass ? inst->klass->name + " instance" : "instance";
                    break;
                }
                case Obj::Type::BoundMethod: {
                    const auto* bm = static_cast<const ObjBoundMethod*>(obj);
                    out += "<bound ";
                    out += (bm->method && bm->method->function) ? bm->method->function->name : "?";
                    out += '>';
                    break;
                }
            }
            break;
        }
    }
}

} // namespace

std::string Value::toString() const {
    std::string out;
    valueToStringImpl(out, *this);
    return out;
}

// ---------------- ObjClass ----------------
// جستجوی متد فقط در خود کلاس — وراثت با کپی متدها در OP_INHERIT انجام می‌شود
ObjClosure* ObjClass::findMethod(const std::string& mname) const {
    if (const auto it = methods.find(mname); it != methods.end()) return it->second;
    return nullptr;
}

} // namespace toycc
