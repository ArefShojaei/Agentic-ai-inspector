// toycc — vm.hpp — ماشین مجازی استک‌محور + GC (mark-sweep)
#pragma once

#include "common.hpp"
#include "object.hpp"

#include <cstdio>
#include <map>
#include <string>
#include <vector>

namespace toycc {

class VM {
public:
    static constexpr std::size_t kStackMax   = 256 * 256;   // سقف پشته (هم reserve)
    static constexpr std::size_t kFramesMax  = 256;

    VM();
    ~VM();

    // کامپایل و اجرای کامل یک source (فایل یا خط REPL)
    // خروجی: ExitCode — خطاها روی stderr گزارش می‌شوند
    ExitCode interpret(const std::string& source);

    // اجرای یک function کامپایل‌شده (اسکریپت)
    ExitCode run(ObjFunction* script);

    // ---- allocation (heapِ مدیریت‌شده) ----
    [[nodiscard]] ObjString*   newString(std::string s);
    [[nodiscard]] ObjFunction* newFunction();
    template <typename T, typename... Args>
    [[nodiscard]] T* allocate(Args&&... args);

    // فقط برای تست‌ها/آمار
    [[nodiscard]] std::size_t objectCount() const { return objectCount_; }
    void runGC();   // manual trigger (در تست‌ها)

private:
    struct CallFrame {
        ObjClosure* closure = nullptr;
        std::size_t ip = 0;             // ایندکس در chunk->code
        std::size_t base = 0;           // ایندکس slot 0 فریم در stack
    };

    std::vector<Value> stack_;          // reserve شده در ctor → pointerها پایدارند
    std::vector<CallFrame> frames_;
    std::map<std::string, Value> globals_;

    Obj* objects_ = nullptr;            // intrusive linked list (rootهای sweep)
    std::vector<ObjUpvalue*> openUpvalues_;

    std::size_t objectCount_ = 0;
    std::size_t gcThreshold_ = 1024;
    bool gcDisabled_ = false;           // در فاز کامپایل GC خاموش است

    // ---- runtime helpers ----
    void push(Value v);
    [[nodiscard]] Value pop();
    [[nodiscard]] Value peek(std::size_t distance) const;
    [[nodiscard]] bool isFalsy(const Value& v) const;

    [[noreturn]] void runtimeError(int line, const std::string& msg);

    void callValue(Value callee, int argc);
    void callClosure(ObjClosure* closure, int argc);
    bool call(ObjClosure* closure, int argc, int line);

    [[nodiscard]] ObjUpvalue* captureUpvalue(std::size_t stackIndex);
    void closeUpvalues(std::size_t fromIndex);

    // ---- GC: mark & sweep ----
    void maybeGC();
    void collectGarbage();
    void markRoots();
    void markObj(Obj* obj);
    void markValue(const Value& v);
    void sweep();
};

// ---- template member: باید در هدر باشد ----
template <typename T, typename... Args>
T* VM::allocate(Args&&... args) {
    maybeGC();   // قبل از ساختِ شیء جدید — تا شیءِ در حال ساخت sweep نشود
    T* obj = new T(std::forward<Args>(args)...);
    obj->next = objects_;
    objects_ = obj;
    ++objectCount_;
    return obj;
}

// ---- disassembler (برای --dump) ----
void disassembleChunk(const Chunk& chunk, const std::string& name);
void disassembleInstruction(const Chunk& chunk, std::size_t offset);

} // namespace toycc
