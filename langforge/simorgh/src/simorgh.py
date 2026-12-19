#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""سیمرغ — زبان برنامه‌نویسی میکروکنترلر (ترنسپایلر به C++ آردوینو/ESP32).

نحوه کار:
    python simorgh.py input.simorgh -o output.cpp        → ترنسپایل
    python simorgh.py input.simorgh --run               → ترنسپایل + کامپایل + اجرا (با stub)

زبان سیمرغ برای ESP32/Arduino طراحی شده:
    setup { ... }          → void setup()
    loop { ... }           → void loop()
    pin(2, OUTPUT)         → pinMode(2, OUTPUT)
    write(2, HIGH)        → digitalWrite(2, HIGH)
    read(A0)              → analogRead(A0)
    delay_ms(500)         → delay(500)
    print("...")          → Serial.println("...")
    on(pin, fn)           → attachInterrupt-like (ساده‌شده)

این نسخه از ترنسپایلر: lexer + parser + codegen (بدون AST جدا — مستقیم به C++).

گرامر:
    program  → (varDecl | funDef | setupBlock | loopBlock | stmt)*
    setupBlock → "setup" "{" stmt* "}"
    loopBlock  → "loop" "{" stmt* "}"
    varDecl  → "var" IDENT "=" expr ";"
    funDef   → "fun" IDENT "(" params ")" "{" stmt* "}"
    stmt     → "if" "(" expr ")" block ("else" block)?
             | "while" "(" expr ")" block
             | "for" "(" IDENT "=" expr "," expr ")" block
             | "return" expr? ";"
             | "delay_ms" "(" expr ")" ";"
             | "print" "(" expr ")" ";"
             | IDENT "(" args ")" ";"      → فراخوانی تابع
             | IDENT "=" expr ";"          → تخصیص
             | expr ";"
    expr     → مقایسه/جمع/ضرب/عدد/رشته/IDENT/فراخوانی
"""

import argparse
import sys
import re
import subprocess
import os
from pathlib import Path


# ============================ واژه‌کاو ============================

TOKEN_SPEC = [
    ("COMMENT", r"//[^\n]*"),                 # کامنت باید قبل از OP باشد وگرنه // → دو OP می‌شود
    ("FLOAT",   r"\d+\.\d+"),
    ("INT",    r"\d+"),
    ("STRING", r'"[^"\n]*"'),
    ("IDENT",  r"[A-Za-z_][A-Za-z0-9_]*"),
    ("OP",     r"[+\-*/%<>=!]=?|&&|\|\||&"),
    ("PUNCT",  r"[{}();,]"),
    ("WS",     r"\s+"),
]

KEYWORDS = {"setup", "loop", "var", "fun", "if", "else", "while", "for",
            "return", "true", "false", "HIGH", "LOW", "INPUT", "OUTPUT",
            "INPUT_PULLUP", "RISING", "FALLING", "CHANGE"}


def tokenize(src: str):
    tokens = []
    i, line = 0, 1
    pattern = re.compile("|".join(f"(?P<{n}>{p})" for n, p in TOKEN_SPEC))
    while i < len(src):
        m = pattern.match(src, i)
        if not m:
            raise SyntaxError(f"[سیمرغ] خط {line}: کاراکتر ناشناخته {src[i]!r}")
        kind = m.lastgroup
        text = m.group()
        if kind == "WS":
            line += text.count("\n")
        elif kind == "COMMENT":
            pass
        elif kind == "INT":
            tokens.append(("INT", int(text), line))
        elif kind == "FLOAT":
            tokens.append(("FLOAT", float(text), line))
        elif kind == "STRING":
            tokens.append(("STRING", text[1:-1], line))
        elif kind == "IDENT":
            if text in KEYWORDS:
                tokens.append((text, text, line))
            else:
                tokens.append(("IDENT", text, line))
        elif kind == "OP":
            tokens.append((text, text, line))
        else:
            tokens.append((text, text, line))
        i = m.end()
    tokens.append(("EOF", None, line))
    return tokens


# ============================ تحلیل‌گر + تولید C++ ============================

class Transpiler:
    """تحلیل‌گر نزولی که همزمان C++ تولید می‌کند (syntax-directed translation)."""

    BUILTIN_FUNCS = {
        # (نام سیمرغ, الگوی C++, نوع خروجی)
        "pin_mode":  ("pinMode({0}, {1})", "void"),
        "digital_write": ("digitalWrite({0}, {1})", "void"),
        "digital_read": ("digitalRead({0})", "int"),
        "analog_read": ("analogRead({0})", "int"),
        "analog_write": ("analogWrite({0}, {1})", "void"),
        "delay_ms":  ("delay({0})", "void"),
        "delay_us":  ("delayMicroseconds({0})", "void"),
        "millis":    ("millis()", "unsigned long"),
        "print":     ("Serial.println({0})", "void"),
        "map":       ("map({0}, {1}, {2}, {3}, {4})", "long"),
        "random":    ("random({0}, {1})", "long"),
    }

    def __init__(self, tokens):
        self.toks = tokens
        self.pos = 0
        # جمع‌آوری بخش‌های برنامه
        self.decls = []       # متغیرهای سراسری
        self.funcs = []       # توابع کاربر
        self.setup_body = []
        self.loop_body = []
        self.setup_seen = False
        self.loop_seen = False

    # ----- ابزار -----
    def peek(self, k=0):
        return self.toks[min(self.pos + k, len(self.toks) - 1)]

    def at(self, kind):
        return self.peek()[0] == kind

    def at_op(self, op):
        # توکن‌های عملگری با kind == خود عملگر ذخیره می‌شوند (نه "OP")
        return self.peek()[0] == op

    def advance(self):
        t = self.toks[self.pos]
        if t[0] != "EOF":
            self.pos += 1
        return t

    def error(self, msg):
        raise SyntaxError(f"[سیمرغ] خط {self.peek()[2]}: {msg} (در {self.peek()[1]!r})")

    def expect(self, kind, what):
        if self.at(kind):
            return self.advance()
        self.error(f"انتظار {what}")

    def expect_op(self, op):
        if self.at_op(op):
            return self.advance()
        self.error(f"انتظار عملگر '{op}'")

    # ----- برنامه -----
    def transpile(self):
        while not self.at("EOF"):
            if self.at("setup"):
                self.parse_setup()
            elif self.at("loop"):
                self.parse_loop()
            elif self.at("var"):
                self.parse_global_var()
            elif self.at("fun"):
                self.parse_fun()
            else:
                # دستور سطح بالا (شاید تخصیص یا فراخوانی) → در setup
                self.setup_body.append(self.parse_stmt())
        if not self.setup_seen:
            self.error("برنامهٔ سیمرغ باید بلاک setup داشته باشد")
        if not self.loop_seen:
            self.error("برنامهٔ سیمرغ باید بلاک loop داشته باشد")
        return self.emit_cpp()

    def parse_setup(self):
        self.advance()  # setup
        self.expect("{", "'{'")
        while not self.at("}"):
            self.setup_body.append(self.parse_stmt())
        self.advance()  # }
        self.setup_seen = True

    def parse_loop(self):
        self.advance()  # loop
        self.expect("{", "'{'")
        while not self.at("}"):
            self.loop_body.append(self.parse_stmt())
        self.advance()  # }
        self.loop_seen = True

    def parse_global_var(self):
        self.advance()  # var
        name = self.expect("IDENT", "نام متغیر")[1]
        self.expect_op("=")
        val = self.parse_expr()
        self.expect(";", "';'")
        self.decls.append(f"float {name} = {val};")

    def parse_fun(self):
        self.advance()  # fun
        name = self.expect("IDENT", "نام تابع")[1]
        self.expect("(", "'('")
        params = []
        while not self.at(")"):
            params.append(self.expect("IDENT", "نام پارامتر")[1])
            if self.at(","):
                self.advance()
        self.expect(")", "')'")
        body, _ = self.parse_block()
        # همه توابع سیمرغ float برمی‌گردانند (ساده‌سازی آموزشی)
        plist = ", ".join(f"float {p}" for p in params)
        self.funcs.append(f"float {name}({plist}) {{\n{body}\n}}")

    def parse_block(self):
        self.expect("{", "'{'")
        lines = []
        while not self.at("}"):
            lines.append(self.parse_stmt())
        self.advance()  # }
        return "\n".join(f"  {l}" for l in lines), lines

    # ----- دستورات -----
    def parse_stmt(self):
        if self.at("if"):
            return self.parse_if()
        if self.at("while"):
            return self.parse_while()
        if self.at("for"):
            return self.parse_for()
        if self.at("var"):
            return self.parse_local_var()
        if self.at("return"):
            self.advance()
            if self.at(";"):
                self.advance()
                return "return 0;"
            val = self.parse_expr()
            self.expect(";", "';'")
            return f"return {val};"
        # تخصیص به متغیر موجود: IDENT = expr ;
        if self.at("IDENT") and self.peek(1)[0] == "=":
            name = self.advance()[1]
            self.advance()  # =
            val = self.parse_expr()
            self.expect(";", "';'")
            return f"{name} = {val};"
        # فراخوانی یا عبارت
        expr = self.parse_expr()
        self.expect(";", "';'")
        return f"{expr};"

    def parse_local_var(self):
        self.advance()  # var
        name = self.expect("IDENT", "نام متغیر")[1]
        self.expect_op("=")
        val = self.parse_expr()
        self.expect(";", "';'")
        return f"float {name} = {val};"

    def parse_if(self):
        self.advance()  # if
        self.expect("(", "'('")
        cond = self.parse_expr()
        self.expect(")", "')'")
        then_lines, _ = self.parse_block()
        s = f"if ({cond}) {{\n{then_lines}\n}}"
        if self.at("else"):
            self.advance()
            if self.at("if"):  # else if زنجیره‌ای
                s += " else " + self.parse_if()
            else:
                else_lines, _ = self.parse_block()
                s += f" else {{\n{else_lines}\n}}"
        return s

    def parse_while(self):
        self.advance()  # while
        self.expect("(", "'('")
        cond = self.parse_expr()
        self.expect(")", "')'")
        body, _ = self.parse_block()
        return f"while ({cond}) {{\n{body}\n}}"

    def parse_for(self):
        self.advance()  # for
        self.expect("(", "'('")
        name = self.expect("IDENT", "نام متغیر")[1]
        self.expect_op("=")
        start = self.parse_expr()
        self.expect(",", "','")
        end = self.parse_expr()
        self.expect(")", "')'")
        body, _ = self.parse_block()
        # سیمرغ: for (i = a, b) → از a تا b-1
        return (f"for (int {name} = {start}; {name} < {end}; {name}++) {{\n{body}\n}}")

    # ----- عبارت‌ها -----
    def parse_expr(self):
        return self.parse_or()

    def parse_or(self):
        e = self.parse_and()
        while self.at_op("||"):
            self.advance()
            e = f"({e} || {self.parse_and()})"
        return e

    def parse_and(self):
        e = self.parse_equality()
        while self.at_op("&&"):
            self.advance()
            e = f"({e} && {self.parse_equality()})"
        return e

    def parse_equality(self):
        e = self.parse_comparison()
        while self.at_op("==") or self.at_op("!="):
            op = self.advance()[1]
            e = f"{e} {op} {self.parse_comparison()}"
        return e

    def parse_comparison(self):
        e = self.parse_term()
        while self.at_op("<") or self.at_op(">") or self.at_op("<=") or self.at_op(">="):
            op = self.advance()[1]
            e = f"{e} {op} {self.parse_term()}"
        return e

    def parse_term(self):
        e = self.parse_factor()
        while self.at_op("+") or self.at_op("-"):
            op = self.advance()[1]
            e = f"{e} {op} {self.parse_factor()}"
        return e

    def parse_factor(self):
        e = self.parse_unary()
        while self.at_op("*") or self.at_op("/") or self.at_op("%"):
            op = self.advance()[1]
            e = f"{e} {op} {self.parse_unary()}"
        return e

    def parse_unary(self):
        if self.at_op("!") or self.at_op("-"):
            op = self.advance()[1]
            return f"{op}{self.parse_unary()}"
        return self.parse_primary()

    def parse_primary(self):
        t = self.peek()
        if t[0] in ("INT", "FLOAT"):
            self.advance()
            return str(t[1])
        if t[0] == "STRING":
            self.advance()
            return f'"{t[1]}"'
        if t[0] in ("true", "false"):
            self.advance()
            return "true" if t[0] == "true" else "false"
        if t[0] in ("HIGH", "LOW", "INPUT", "OUTPUT", "INPUT_PULLUP", "RISING", "FALLING", "CHANGE"):
            self.advance()
            return t[0]
        if t[0] == "IDENT":
            self.advance()
            if self.at("("):  # فراخوانی
                self.advance()
                args = []
                while not self.at(")"):
                    args.append(self.parse_expr())
                    if self.at(","):
                        self.advance()
                self.expect(")", "')'")
                return self.emit_call(t[1], args)
            return t[1]
        if t[0] == "(":
            self.advance()
            e = self.parse_expr()
            self.expect(")", "')'")
            return f"({e})"
        self.error("عبارت ناقص")

    def emit_call(self, name, args):
        if name in self.BUILTIN_FUNCS:
            fmt, _ = self.BUILTIN_FUNCS[name]
            return fmt.format(*args)
        # تابع کاربر
        return f"{name}({', '.join(args)})"

    # ----- تولید خروجی C++ -----
    def emit_cpp(self):
        setup_code = "\n".join(f"  {l}" for l in self.setup_body)
        loop_code = "\n".join(f"  {l}" for l in self.loop_body)
        funcs_code = "\n\n".join(self.funcs) if self.funcs else ""
        decls_code = "\n".join(self.decls)

        parts = []
        parts.append("// تولیدشده توسط ترنسپایلر سیمرغ — ویرایش نکنید")
        parts.append("#include <Arduino.h>")
        if decls_code:
            parts.append(f"// ---------- متغیرهای سراسری ----------\n{decls_code}")
        if funcs_code:
            parts.append(f"// ---------- توابع ----------\n{funcs_code}")
        parts.append(f"""// ---------- setup ----------
void setup() {{
  Serial.begin(115200);
{setup_code}
}}

// ---------- loop ----------
void loop() {{
{loop_code}
}}""")
        return "\n\n".join(parts) + "\n"


# ============================ CLI ============================

def main():
    ap = argparse.ArgumentParser(description="سیمرغ — ترنسپایلر به C++ آردوینو/ESP32")
    ap.add_argument("input", help="فایل ورودی .simorgh")
    ap.add_argument("-o", "--output", help="فایل خروجی .cpp")
    ap.add_argument("--run", action="store_true", help="کامپایل با stub و اجرا (تست بدون سخت‌افزار)")
    ap.add_argument("--dis", action="store_true", help="نمایش C++ تولیدی به‌جای فایل")
    args = ap.parse_args()

    src = Path(args.input).read_text(encoding="utf-8")
    tokens = tokenize(src)
    t = Transpiler(tokens)
    cpp = t.transpile()

    if args.dis:
        print(cpp)
        return 0

    out = args.output or str(Path(args.input).with_suffix(".cpp"))
    Path(out).write_text(cpp, encoding="utf-8")
    print(f"✓ سیمرغ: {out} تولید شد")
    return 0


if __name__ == "__main__":
    sys.exit(main())
