// toycc — main.cpp — نقطهٔ ورود: اجرای فایل .toy / REPL / --dump
// استفاده:
//   ./toycc file.toy          اجرای فایل
//   ./toycc                    REPL تعاملی
//   ./toycc --dump file.toy    نمایش bytecode (disassembly)
//   ./toycc --help
#include "common.hpp"
#include "compiler.hpp"
#include "lexer.hpp"
#include "parser.hpp"
#include "resolver.hpp"
#include "vm.hpp"

#include <fstream>
#include <iostream>
#include <sstream>
#include <string>

using namespace toycc;

namespace {

int usage() {
    std::cout <<
        "toycc — کامپایلر و ماشین مجازی زبان Toy\n"
        "استفاده:\n"
        "  toycc <file.toy>      اجرای فایل\n"
        "  toycc                 REPL تعاملی (خروج با :quit)\n"
        "  toycc --dump <file>   نمایش bytecode\n"
        "  toycc --help\n";
    return 0;
}

// خواندن کامل فایل
bool readFile(const std::string& path, std::string& out) {
    std::ifstream in(path, std::ios::binary);
    if (!in) {
        std::cerr << "خطا: فایل باز نشد: " << path << '\n';
        return false;
    }
    std::ostringstream buf;
    buf << in.rdbuf();
    out = buf.str();
    return true;
}

ExitCode runFile(const std::string& path) {
    std::string source;
    if (!readFile(path, source)) return ExitCode::CompileError;

    VM vm;
    return vm.interpret(source);
}

// disassembly مستقل: lex → parse → resolve → compile → dump
int dumpFile(const std::string& path) {
    std::string source;
    if (!readFile(path, source)) return 1;

    ErrorReporter errors;
    auto tokens = Lexer(source).scanTokens(errors);
    Parser parser(std::move(tokens), errors);
    auto program = parser.parseProgram();
    Resolver resolver(errors);
    resolver.resolveProgram(program);

    VM vm;
    Compiler compiler(vm, errors);
    ObjFunction* script = compiler.compile(program);

    if (errors.hadError()) {
        errors.printAll("compile");
        return static_cast<int>(ExitCode::CompileError);
    }
    disassembleChunk(*script->chunk, "<script>");
    return 0;
}

int repl() {
    VM vm;   // globals بین خط‌ها حفظ می‌شود
    std::cout << "toycc REPL — زبان Toy. خروج: :quit\n";

    std::string line;
    int lineno = 0;
    while (true) {
        std::cout << "toy:" << lineno << "> " << std::flush;
        if (!std::getline(std::cin, line)) break;   // EOF (Ctrl+D)
        ++lineno;

        if (line == ":quit" || line == ":q") break;
        if (line.empty()) continue;
        if (line == ":help") {
            std::cout << "var x = 5; print x + 1;\n"
                         "fun f(n) { if (n <= 1) return 1; return n * f(n-1); }\n"
                         "class P < Q { init() { ... } m() { ... } }\n";
            continue;
        }
        vm.interpret(line);   // خطاها داخل interpret گزارش می‌شوند
    }
    std::cout << "خداحافظ!\n";
    return 0;
}

} // namespace

int main(int argc, char** argv) {
    if (argc >= 2 && std::string(argv[1]) == "--help") return usage();
    if (argc >= 2 && std::string(argv[1]) == "--dump") {
        if (argc < 3) { std::cerr << "استفاده: toycc --dump <file.toy>\n"; return 1; }
        return dumpFile(argv[2]);
    }
    if (argc >= 2) {
        const ExitCode code = runFile(argv[1]);
        return static_cast<int>(code);
    }
    return repl();
}
