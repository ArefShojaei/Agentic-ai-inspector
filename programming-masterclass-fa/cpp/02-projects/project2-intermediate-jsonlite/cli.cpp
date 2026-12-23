// cli.cpp — ابزار خط فرمان jsonlite
// کاربردها:
//   jsonlite pretty  <file.json> [indent]
//   jsonlite compact <file.json>
//   jsonlite get     <file.json> "a.b[0].c"
//   jsonlite check   <file.json>
//   jsonlite type    <file.json> "a.b"
#include "json.hpp"

#include <cstdlib>
#include <fstream>
#include <iostream>
#include <sstream>
#include <string>

using jsonlite::Json;

namespace {

int usage() {
    std::cerr <<
        "jsonlite — ابزار JSON سبک\n"
        "استفاده:\n"
        "  jsonlite pretty  <file.json> [indent=2]\n"
        "  jsonlite compact <file.json>\n"
        "  jsonlite get     <file.json> <path مثل a.b[0].c>\n"
        "  jsonlite check   <file.json>\n"
        "  jsonlite type    <file.json> <path>\n";
    return 2;
}

// خواندن کامل فایل؛ خروجی کد خطا در صورت نبود فایل
int readFile(const std::string& path, std::string& out) {
    std::ifstream in(path, std::ios::binary);
    if (!in) {
        std::cerr << "خطا: فایل باز نشد: " << path << '\n';
        return 1;
    }
    std::ostringstream buf;
    buf << in.rdbuf();
    out = buf.str();
    return 0;
}

// پارس با پیام خطای خط/ستون؛ کد خروج ۱ در خطا
bool parseOrExit(const std::string& text, const std::string& path, Json& out) {
    jsonlite::ParseError err;
    if (auto parsed = Json::tryParse(text, &err)) {
        out = std::move(*parsed);
        return true;
    }
    std::cerr << "خطای پارس در " << path << " → " << err.formatted() << '\n';
    return false;
}

// چاپ مقدار یک Json برای get (با dump compact)
void printValue(const Json& j, bool prettyPrint = false) {
    if (j.isString()) {
        std::cout << j.asString() << '\n';      // خروجی خام string برای pipe راحت‌تر
    } else if (prettyPrint) {
        std::cout << j.dump(2) << '\n';
    } else {
        std::cout << j.dump() << '\n';
    }
}

} // namespace

int main(int argc, char** argv) {
    if (argc < 3) return usage();

    const std::string cmd = argv[1];
    const std::string file = argv[2];

    std::string text;
    if (readFile(file, text) != 0) return 1;

    Json doc;

    if (cmd == "check") {
        if (!parseOrExit(text, file, doc)) return 1;
        std::cout << "معتبر است ✅  (root type: " << doc.typeName() << ")\n";
        return 0;
    }

    if (cmd == "pretty" || cmd == "compact") {
        if (!parseOrExit(text, file, doc)) return 1;
        if (cmd == "compact") {
            std::cout << doc.dump() << '\n';
        } else {
            int indent = 2;
            if (argc >= 4) indent = std::atoi(argv[3]);
            std::cout << doc.dump(indent) << '\n';
        }
        return 0;
    }

    if (cmd == "get" || cmd == "type") {
        if (argc < 4) return usage();
        if (!parseOrExit(text, file, doc)) return 1;
        const std::string path = argv[3];

        if (const Json* found = doc.findPath(path); found) {
            if (cmd == "type") {
                std::cout << found->typeName() << '\n';
            } else {
                printValue(*found);
            }
            return 0;
        }
        std::cerr << "مسیر پیدا نشد: \"" << path << "\"\n";
        return 1;
    }

    return usage();
}
