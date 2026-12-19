"""واژه‌کاو (Lexer/Tokenizer) زبان مهر.

ورودی: رشته کد مهر
خروجی: لیستی از Tokenها (نوع، مقدار، شماره خط)

نوع‌های توکن:
- IDENT / KEYWORD (کلیدواژه‌ها)
- INT / FLOAT / STRING
- PLUS, MINUS, STAR, SLASH, PERCENT
- EQ, EQEQ, BANGEQ, LT, LTE, GT, GTE
- LPAREN, RPAREN, LBRACE, RBRACE, LBRACKET, RBRACKET, COMMA, SEMI, DOT, COLON
- NEWLINE (پایان دستور), EOF
"""

from dataclasses import dataclass
from enum import auto, Enum
from typing import List


class TokenType(Enum):
    NEWLINE = auto()
    INT = auto()
    FLOAT = auto()
    STRING = auto()
    IDENT = auto()
    KEYWORD = auto()
    PLUS = auto()
    MINUS = auto()
    STAR = auto()
    SLASH = auto()
    PERCENT = auto()
    EQ = auto()
    EQEQ = auto()
    BANGEQ = auto()
    BANG = auto()
    LT = auto()
    LTE = auto()
    GT = auto()
    GTE = auto()
    LPAREN = auto()
    RPAREN = auto()
    LBRACE = auto()
    RBRACE = auto()
    LBRACKET = auto()
    RBRACKET = auto()
    COMMA = auto()
    SEMI = auto()
    DOT = auto()
    COLON = auto()
    AND = auto()
    OR = auto()
    EOF = auto()


@dataclass
class Token:
    type: 'TokenType'
    value: object
    line: int

    def __repr__(self) -> str:
        return f"Token({self.type.name}, {self.value!r}, line={self.line})"


KEYWORDS = {
    "var", "fun", "if", "else", "while", "for", "return",
    "break", "continue", "true", "false", "null",
    "print", "and", "or", "not", "in",
}

# کاراکترهای تک‌کاراکتری و دوتایی
SINGLE = {
    "+": TokenType.PLUS, "-": TokenType.MINUS, "*": TokenType.STAR,
    "/": TokenType.SLASH, "%": TokenType.PERCENT,
    "(": TokenType.LPAREN, ")": TokenType.RPAREN,
    "{": TokenType.LBRACE, "}": TokenType.RBRACE,
    "[": TokenType.LBRACKET, "]": TokenType.RBRACKET,
    ",": TokenType.COMMA, ";": TokenType.SEMI, ".": TokenType.DOT,
    ":": TokenType.COLON,
}

DOUBLE = {
    "==": TokenType.EQEQ, "!=": TokenType.BANGEQ,
    "<=": TokenType.LTE, ">=": TokenType.GTE,
    "!=": TokenType.BANGEQ,
}

TWO_CHAR_OPS = {"==", "!=", "<=", ">=", "&&", "||"}


class Lexer:
    def __init__(self, source: str):
        self.src = source
        self.pos = 0
        self.line = 1
        self.tokens: List[Token] = []

    def error(self, msg: str) -> None:
        raise SyntaxError(f"[مهر: واژه‌کاو] خط {self.line}: {msg}")

    def peek(self, offset: int = 0) -> str:
        i = self.pos + offset
        return self.src[i] if i < len(self.src) else "\0"

    def advance(self) -> str:
        ch = self.src[self.pos] if self.pos < len(self.src) else "\0"
        self.pos += 1
        if ch == "\n":
            self.line += 1
        return ch

    def tokenize(self) -> List[Token]:
        while self.pos < len(self.src):
            ch = self.peek()
            if ch in " \t\r":
                self.advance()
                continue
            if ch == "#":
                while self.peek() not in ("\n", "\0"):
                    self.advance()
                continue
            if ch == "\n":
                self.advance()
                self.tokens.append(Token(TokenType.NEWLINE, "\n", self.line))
                continue
            if ch.isdigit() or (ch == "." and self.peek(1).isdigit()):
                self.lex_number()
                continue
            if ch == '"' or ch == "'":
                self.lex_string()
                continue
            if ch.isalpha() or ch == "_":
                self.lex_name()
                continue
            # عملگرهای دوتایی
            pair = self.src[self.pos:self.pos + 2]
            if pair in TWO_CHAR_OPS:
                op_type = {"==": TokenType.EQEQ, "!=": TokenType.BANGEQ,
                           "<=": TokenType.LTE, ">=": TokenType.GTE,
                           "&&": TokenType.AND, "||": TokenType.OR}[pair]
                self.advance()
                self.advance()
                self.tokens.append(Token(op_type, pair, self.line))
                continue
            if ch in SINGLE:
                self.advance()
                self.tokens.append(Token(SINGLE[ch], ch, self.line))
                continue
            if ch == "!":
                self.advance()
                self.tokens.append(Token(TokenType.BANG, "!", self.line))
                continue
            if ch == "=":
                self.advance()
                self.tokens.append(Token(TokenType.EQ, "=", self.line))
                continue
            if ch == "<":
                self.advance()
                self.tokens.append(Token(TokenType.LT, "<", self.line))
                continue
            if ch == ">":
                self.advance()
                self.tokens.append(Token(TokenType.GT, ">", self.line))
                continue
            self.error(f"کاراکتر ناشناخته: {ch!r}")
        self.tokens.append(Token(TokenType.EOF, None, self.line))
        return self.tokens

    def lex_number(self) -> None:
        start = self.pos
        while self.peek().isdigit():
            self.advance()
        is_float = False
        if self.peek() == "." and self.peek(1).isdigit():
            is_float = True
            self.advance()  # نقطه
            while self.peek().isdigit():
                self.advance()
        text = self.src[start:self.pos]
        if is_float:
            self.tokens.append(Token(TokenType.FLOAT, float(text), self.line))
        else:
            self.tokens.append(Token(TokenType.INT, int(text), self.line))

    def lex_string(self) -> None:
        quote = self.advance()  # " یا '
        chars: list = []
        while True:
            if self.peek() == "\0":
                self.error("رشته بدون بسته‌شدن")
            if self.peek() == quote:
                self.advance()
                break
            if self.peek() == "\\":
                self.advance()
                esc = self.advance()
                escapes = {"n": "\n", "t": "\t", "\\": "\\", '"': '"', "'": "'"}
                chars.append(escapes.get(esc, esc))
                continue
            chars.append(self.advance())
        self.tokens.append(Token(TokenType.STRING, "".join(chars), self.line))

    def lex_name(self) -> None:
        start = self.pos
        while self.peek().isalnum() or self.peek() == "_":
            self.advance()
        text = self.src[start:self.pos]
        if text in KEYWORDS:
            self.tokens.append(Token(TokenType.KEYWORD, text, self.line))
        else:
            self.tokens.append(Token(TokenType.IDENT, text, self.line))
