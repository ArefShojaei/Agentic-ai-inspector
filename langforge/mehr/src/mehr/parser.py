"""تحلیل‌گر نحوی (Parser) زبان مهر — بازگشتی نزولی (Recursive Descent).

قواعد نحوی زبان مهر (به‌صورت غیررسمی):

    program    → statement* EOF
    statement  → varDecl | funDecl | ifStmt | whileStmt | forStmt
               | returnStmt | breakStmt | continueStmt | printStmt
               | block | exprOrAssign ";"
    varDecl    → "var" IDENT "=" expression NEWLINE
    funDecl    → "fun" IDENT "(" params? ")" block
    ifStmt     → "if" "(" expr ")" block ("else" (ifStmt | block))?
    whileStmt  → "while" "(" expr ")" block
    forStmt    → "for" IDENT "in" expr block
    block      → "{" statement* "}"

اولویت عملگرها (از کم به زیاد):
    or  → and  → equality (== !=)  → comparison (< <= > >=)
    → term (+ -)  → factor (* / %)  → unary (! -)  → call/index (())
"""

from typing import List, Optional

from .lexer import Token, TokenType
from .ast_nodes import (
    Program, Block, VarDecl, Assign, ExprStmt, Print, If, While, For,
    FunDef, Return, Break, Continue, Literal, Variable, ListLiteral,
    DictLiteral, Index, BinaryOp, UnaryOp, Call, MethodCall,
)


class ParseError(SyntaxError):
    pass


class Parser:
    def __init__(self, tokens: List[Token]):
        self.tokens = tokens
        self.pos = 0

    # ----- ابزارهای کمکی -----

    def peek(self) -> Token:
        return self.tokens[self.pos]

    def previous(self) -> Token:
        return self.tokens[self.pos - 1]

    def at(self, *types: TokenType) -> bool:
        return self.peek().type in types

    def check_kw(self, kw: str) -> bool:
        t = self.peek()
        return t.type == TokenType.KEYWORD and t.value == kw

    def advance(self) -> Token:
        tok = self.peek()
        if tok.type != TokenType.EOF:
            self.pos += 1
        return tok

    def match(self, *types: TokenType) -> Optional[Token]:
        if self.at(*types):
            return self.advance()
        return None

    def match_kw(self, *kws: str) -> Optional[Token]:
        t = self.peek()
        if t.type == TokenType.KEYWORD and t.value in kws:
            self.pos += 1
            return t
        return None

    def error(self, msg: str) -> None:
        raise ParseError(f"[مهر: تحلیل‌گر] خط {self.peek().line}: {msg} (در {self.peek().value!r})")

    def expect(self, type_: TokenType, what: str) -> Token:
        if self.at(type_):
            return self.advance()
        self.error(f"انتظار {what} بود")

    def expect_kw(self, kw: str) -> Token:
        if self.check_kw(kw):
            return self.advance()
        # کلیدواژه‌هایی مثل 'in' ممکن است به‌صورت IDENT هم آمده باشند
        t = self.peek()
        if t.type == TokenType.IDENT and t.value == kw:
            return self.advance()
        self.error(f"انتظار کلیدواژه '{kw}' بود")

    def skip_newlines(self) -> None:
        while self.at(TokenType.NEWLINE):
            self.advance()

    # ----- برنامه و دستورات -----

    def parse_program(self) -> Program:
        statements: List = []
        self.skip_newlines()
        while not self.at(TokenType.EOF):
            statements.append(self.parse_statement())
            self.skip_newlines()
        return Program(statements, line=1)

    def parse_statement(self) -> object:
        self.skip_newlines()
        if self.at(TokenType.EOF):
            self.error("دستور ناقص")
        # کلیدواژه‌های دستوری
        if self.check_kw("var"):
            return self.parse_var_decl()
        if self.check_kw("fun"):
            return self.parse_fun_decl()
        if self.check_kw("if"):
            return self.parse_if()
        if self.check_kw("while"):
            return self.parse_while()
        if self.check_kw("for"):
            return self.parse_for()
        if self.check_kw("return"):
            return self.parse_return()
        if self.check_kw("print"):
            return self.parse_print()
        if self.check_kw("break"):
            tok = self.advance()
            self.end_statement()
            return Break(line=tok.line)
        if self.check_kw("continue"):
            tok = self.advance()
            self.end_statement()
            return Continue(line=tok.line)
        if self.at(TokenType.LBRACE):
            return self.parse_block()
        return self.parse_expr_or_assign()

    def end_statement(self) -> None:
        """پایان دستور: NEWLINE یا ; یا EOF — هر کدام بود."""
        if self.at(TokenType.NEWLINE) or self.at(TokenType.SEMI):
            self.advance()

    def parse_var_decl(self) -> VarDecl:
        kw = self.advance()  # var
        name_tok = self.expect(TokenType.IDENT, "نام متغیر")
        self.expect(TokenType.EQ, "'=' برای مقداردهی")
        expr = self.parse_expression()
        self.end_statement()
        return VarDecl(name_tok.value, expr, line=kw.line)

    def parse_fun_decl(self) -> FunDef:
        kw = self.advance()  # fun
        name_tok = self.expect(TokenType.IDENT, "نام تابع")
        self.expect(TokenType.LPAREN, "'(' بعد از نام تابع")
        params: List[str] = []
        if not self.at(TokenType.RPAREN):
            while True:
                p = self.expect(TokenType.IDENT, "نام پارامتر")
                params.append(p.value)
                if not self.match(TokenType.COMMA):
                    break
        self.expect(TokenType.RPAREN, "')' بعد از پارامترها")
        body = self.parse_block()
        return FunDef(name_tok.value, params, body, line=kw.line)

    def parse_block(self) -> Block:
        open_tok = self.expect(TokenType.LBRACE, "'{' برای شروع بلاک")
        self.skip_newlines()
        statements: List = []
        while not self.at(TokenType.RBRACE):
            if self.at(TokenType.EOF):
                self.error(f"بلاک از خط {open_tok.line} بسته نشده است")
            statements.append(self.parse_statement())
            self.skip_newlines()
        self.advance()  # }
        return Block(statements, line=open_tok.line)

    def parse_if(self) -> If:
        kw = self.advance()  # if
        self.expect(TokenType.LPAREN, "'(' بعد از if")
        cond = self.parse_expression()
        self.expect(TokenType.RPAREN, "')' بعد از شرط")
        then_branch = self.parse_block()
        else_branch = None
        self.skip_newlines()
        if self.check_kw("else"):
            self.advance()
            if self.check_kw("if"):
                else_branch = self.parse_if()
            else:
                else_branch = self.parse_block()
        return If(cond, then_branch, else_branch, line=kw.line)

    def parse_while(self) -> While:
        kw = self.advance()  # while
        self.expect(TokenType.LPAREN, "'(' بعد از while")
        cond = self.parse_expression()
        self.expect(TokenType.RPAREN, "')' بعد از شرط")
        body = self.parse_block()
        return While(cond, body, line=kw.line)

    def parse_for(self) -> For:
        kw = self.advance()  # for
        # هر دو شکل پذیرفته می‌شود: for x in list  و  for (x in list)
        had_paren = False
        if self.at(TokenType.LPAREN):
            self.advance()
            had_paren = True
        var_tok = self.expect(TokenType.IDENT, "نام متغیر حلقه")
        self.expect_kw("in")  # for x in list
        iterable = self.parse_expression()
        if had_paren:
            self.expect(TokenType.RPAREN, "')' بعد از مجموعه حلقه")
        body = self.parse_block()
        return For(var_tok.value, iterable, body, line=kw.line)

    def parse_return(self) -> Return:
        kw = self.advance()  # return
        if self.at(TokenType.NEWLINE) or self.at(TokenType.SEMI) or self.at(TokenType.EOF) or self.at(TokenType.RBRACE):
            self.end_statement()
            return Return(None, line=kw.line)
        expr = self.parse_expression()
        self.end_statement()
        return Return(expr, line=kw.line)

    def parse_print(self) -> Print:
        kw = self.advance()  # print
        expr = self.parse_expression()
        self.end_statement()
        return Print(expr, line=kw.line)

    def parse_expr_or_assign(self) -> object:
        expr = self.parse_expression()
        if self.at(TokenType.EQ):
            eq_tok = self.advance()
            value = self.parse_expression()
            self.end_statement()
            if isinstance(expr, Variable):
                return Assign(expr, value, line=eq_tok.line)
            if isinstance(expr, Index):
                return Assign(expr, value, line=eq_tok.line)
            self.error("سمت چپ تخصیص باید متغیر یا اندیس باشد")
        self.end_statement()
        return ExprStmt(expr, line=expr.line)

    # ----- عبارت‌ها -----

    def parse_expression(self) -> object:
        return self.parse_or()

    def parse_or(self) -> object:
        expr = self.parse_and()
        while self.at(TokenType.OR):
            tok = self.advance()
            right = self.parse_and()
            expr = BinaryOp("||", expr, right, line=tok.line)
        return expr

    def parse_and(self):
        expr = self.parse_equality()
        while self.at(TokenType.AND):
            tok = self.advance()
            right = self.parse_equality()
            expr = BinaryOp("&&", expr, right, line=tok.line)
        return expr

    def parse_equality(self) -> object:
        expr = self.parse_comparison()
        while self.at(TokenType.EQEQ, TokenType.BANGEQ):
            tok = self.advance()
            right = self.parse_comparison()
            expr = BinaryOp(tok.value, expr, right, line=tok.line)
        return expr

    def parse_comparison(self) -> object:
        expr = self.parse_term()
        while self.at(TokenType.LT, TokenType.LTE, TokenType.GT, TokenType.GTE):
            tok = self.advance()
            right = self.parse_term()
            expr = BinaryOp(tok.value, expr, right, line=tok.line)
        return expr

    def parse_term(self):
        expr = self.parse_factor()
        while self.at(TokenType.PLUS, TokenType.MINUS):
            tok = self.advance()
            right = self.parse_factor()
            expr = BinaryOp(tok.value, expr, right, line=tok.line)
        return expr

    def parse_factor(self) -> object:
        expr = self.parse_unary()
        while self.at(TokenType.STAR, TokenType.SLASH, TokenType.PERCENT):
            tok = self.advance()
            right = self.parse_unary()
            expr = BinaryOp(tok.value, expr, right, line=tok.line)
        return expr

    def parse_unary(self) -> object:
        if self.at(TokenType.BANG, TokenType.MINUS):
            tok = self.advance()
            operand = self.parse_unary()
            return UnaryOp(tok.value, operand, line=tok.line)
        return self.parse_call()

    def parse_call(self) -> object:
        expr = self.parse_primary()
        while True:
            if self.at(TokenType.LPAREN):  # فراخوانی تابع
                tok = self.advance()
                args: List = []
                if not self.at(TokenType.RPAREN):
                    while True:
                        args.append(self.parse_expression())
                        if not self.match(TokenType.COMMA):
                            break
                self.expect(TokenType.RPAREN, "')' بعد از آرگومان‌ها")
                expr = Call(expr, args, line=tok.line)
            elif self.at(TokenType.DOT):  # فراخوانی متد
                tok = self.advance()
                name_tok = self.expect(TokenType.IDENT, "نام متد")
                self.expect(TokenType.LPAREN, "'(' بعد از نام متد")
                args = []
                if not self.at(TokenType.RPAREN):
                    while True:
                        args.append(self.parse_expression())
                        if not self.match(TokenType.COMMA):
                            break
                self.expect(TokenType.RPAREN, "')' بعد از آرگومان‌ها")
                expr = MethodCall(expr, name_tok.value, args, line=tok.line)
            elif self.at(TokenType.LBRACKET):  # اندیس‌گذاری
                tok = self.advance()
                index = self.parse_expression()
                self.expect(TokenType.RBRACKET, "']' بعد از اندیس")
                expr = Index(expr, index, line=tok.line)
            else:
                return expr

    def parse_primary(self) -> object:
        tok = self.peek()
        if tok.type == TokenType.INT or tok.type == TokenType.FLOAT:
            self.advance()
            return Literal(tok.value, line=tok.line)
        if tok.type == TokenType.STRING:
            self.advance()
            return Literal(tok.value, line=tok.line)
        if self.check_kw("true"):
            self.advance()
            return Literal(True, line=tok.line)
        if self.check_kw("false"):
            self.advance()
            return Literal(False, line=tok.line)
        if self.check_kw("null"):
            self.advance()
            return Literal(None, line=tok.line)
        if tok.type == TokenType.IDENT:
            self.advance()
            return Variable(tok.value, line=tok.line)
        if tok.type == TokenType.LPAREN:
            self.advance()
            expr = self.parse_expression()
            self.expect(TokenType.RPAREN, "')' بعد از عبارت")
            return expr
        if tok.type == TokenType.LBRACKET:  # لیترال لیست
            self.advance()
            items: List = []
            self.skip_newlines()
            if not self.at(TokenType.RBRACKET):
                while True:
                    items.append(self.parse_expression())
                    self.skip_newlines()
                    if not self.match(TokenType.COMMA):
                        break
                    self.skip_newlines()
                    if self.at(TokenType.RBRACKET):  # کامای انتهایی مجاز
                        break
            self.expect(TokenType.RBRACKET, "']' برای بستن لیست")
            return ListLiteral(items, line=tok.line)
        if tok.type == TokenType.LBRACE:  # لیترال دیکشنری
            self.advance()
            keys: List = []
            values: List = []
            self.skip_newlines()
            if not self.at(TokenType.RBRACE):
                while True:
                    key = self.parse_expression()
                    self.expect(TokenType.COLON, "':' بین کلید و مقدار")
                    value = self.parse_expression()
                    keys.append(key)
                    values.append(value)
                    self.skip_newlines()
                    if not self.match(TokenType.COMMA):
                        break
                    self.skip_newlines()
                    if self.at(TokenType.RBRACE):  # کامای انتهایی مجاز
                        break
            self.expect(TokenType.RBRACE, "'}' برای بستن دیکشنری")
            return DictLiteral(keys, values, line=tok.line)
        if tok.type == TokenType.NEWLINE:
            self.error("عبارت ناقص — دستور خالی")
        self.error(f"توکن غیرمنتظره")
