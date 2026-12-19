package parseh;

import java.util.ArrayList;
import java.util.List;

import static parseh.Lexer.Tok;
import static parseh.Lexer.T;

/**
 * تحلیل‌گر نحوی (Parser) زبان پارسه — بازگشتی نزولی.
 *
 * گرامر زبان پارسه:
 *
 *   program    → stmt* EOF
 *   stmt       → varDecl | funDecl | ifStmt | whileStmt | forStmt
 *              | returnStmt | printStmt | block | (expr | assign) ";"
 *   varDecl    → "var" IDENT "=" expr ";"
 *   assign     → IDENT "=" expr ";"
 *   funDecl    → "fun" IDENT "(" params? ")" block
 *   ifStmt     → "if" "(" expr ")" block ("else" (ifStmt | block))?
 *   whileStmt  → "while" "(" expr ")" block
 *   forStmt    → "for" "(" IDENT "=" expr "," expr ")" block    // عددی: from..to-1
 *   block      → "{" stmt* "}"
 *   expr       → logicOr
 *   logicOr    → logicAnd ("||" logicAnd)*
 *   logicAnd   → equality ("&&" equality)*
 *   equality   → comparison (("=="|"!=") comparison)*
 *   comparison → term (("<"|"<="|">"|">=") term)*
 *   term       → factor (("+"|"-") factor)*
 *   factor     → unary (("*"|"/"|"%") unary)*
 *   unary      → ("!"|"-") unary | primary
 *   primary    → INT | FLOAT | STRING | true | false | null | IDENT | "(" expr ")"
 */
public class Parser {

    private final List<Tok> toks;
    private int pos = 0;

    public Parser(List<Tok> toks) { this.toks = toks; }

    public Ast.Program parse() {
        List<Ast.Stmt> stmts = new ArrayList<>();
        while (!at(T.EOF)) stmts.add(statement());
        return new Ast.Program(stmts);
    }

    // ---------- دستورات ----------

    Ast.Stmt statement() {
        if (at(T.VAR)) return varDecl();
        if (at(T.FUN)) return funDecl();
        if (at(T.IF)) return ifStmt();
        if (at(T.WHILE)) return whileStmt();
        if (at(T.FOR)) return forStmt();
        if (at(T.RETURN)) {
            int line = advance().line();
            Ast.Expr e = null;
            if (!at(T.SEMI)) e = expr();
            eat(T.SEMI, "';' بعد از return");
            return new Ast.Return(e, line);
        }
        if (at(T.PRINT)) {
            int line = advance().line();
            Ast.Expr e = expr();
            eat(T.SEMI, "';' بعد از print");
            return new Ast.Print(e, line);
        }
        if (at(T.LBRACE)) return block();
        return exprOrAssign();
    }

    Ast.Stmt varDecl() {
        int line = advance().line();                       // var
        Tok name = eat(T.IDENT, "نام متغیر");
        eat(T.EQ, "'=' برای مقداردهی");
        Ast.Expr value = expr();
        eat(T.SEMI, "';' پایان var");
        return new Ast.VarDecl(name.text(), value, line);
    }

    Ast.Stmt funDecl() {
        int line = advance().line();                       // fun
        Tok name = eat(T.IDENT, "نام تابع");
        eat(T.LPAREN, "'(' بعد از نام تابع");
        List<String> params = new ArrayList<>();
        if (!at(T.RPAREN)) {
            while (true) {
                params.add(eat(T.IDENT, "نام پارامتر").text());
                if (!match(T.COMMA)) break;
            }
        }
        eat(T.RPAREN, "')' بعد از پارامترها");
        Ast.Block body = block();
        return new Ast.FunDef(name.text(), params, body, line);
    }

    Ast.Stmt ifStmt() {
        int line = advance().line();                       // if
        eat(T.LPAREN, "'(' بعد از if");
        Ast.Expr cond = expr();
        eat(T.RPAREN, "')' بعد از شرط");
        Ast.Block then = block();
        Ast.Stmt otherwise = null;
        if (match(T.ELSE)) {
            if (at(T.IF)) otherwise = ifStmt();            // else if زنجیره‌ای
            else otherwise = block();
        }
        return new Ast.If(cond, then, otherwise, line);
    }

    Ast.Stmt whileStmt() {
        int line = advance().line();                       // while
        eat(T.LPAREN, "'(' بعد از while");
        Ast.Expr cond = expr();
        eat(T.RPAREN, "')' بعد از شرط");
        return new Ast.While(cond, block(), line);
    }

    Ast.Stmt forStmt() {
        int line = advance().line();                       // for
        eat(T.LPAREN, "'(' بعد از for");
        Tok var = eat(T.IDENT, "نام متغیر حلقه");
        eat(T.EQ, "'=' در حلقه for");
        Ast.Expr from = expr();
        eat(T.COMMA, "',' بین ابتدا و پایان حلقه");
        Ast.Expr to = expr();
        eat(T.RPAREN, "')' بعد از محدودهٔ حلقه");
        return new Ast.For(var.text(), from, to, block(), line);
    }

    Ast.Block block() {
        int line = eat(T.LBRACE, "'{'").line();
        List<Ast.Stmt> body = new ArrayList<>();
        while (!at(T.RBRACE) && !at(T.EOF)) body.add(statement());
        eat(T.RBRACE, "'}' پایان بلاک");
        return new Ast.Block(body, line);
    }

    Ast.Stmt exprOrAssign() {
        if (at(T.IDENT) && peek(1).type() == T.EQ) {
            Tok name = advance();                          // IDENT
            advance();                                     // =
            Ast.Expr value = expr();
            eat(T.SEMI, "';' پایان تخصیص");
            return new Ast.Assign(name.text(), value, name.line());
        }
        Ast.Expr e = expr();
        eat(T.SEMI, "';' پایان دستور");
        return new Ast.ExprStmt(e, 0);
    }

    // ---------- عبارت‌ها ----------

    Ast.Expr expr() { return or(); }

    Ast.Expr or() {
        Ast.Expr e = and();
        return e;
    }

    Ast.Expr and() { return equality(); }

    Ast.Expr equality() {
        Ast.Expr e = comparison();
        while (at(T.EQEQ) || at(T.BANGEQ)) {
            Tok opTok = advance();
            e = new Ast.Binary(opTok.text(), e, comparison(), opTok.line());
        }
        return e;
    }

    Ast.Expr comparison() {
        Ast.Expr e = term();
        while (at(T.LT) || at(T.LTE) || at(T.GT) || at(T.GTE)) {
            Tok opTok = advance();
            e = new Ast.Binary(opTok.text(), e, term(), opTok.line());
        }
        return e;
    }

    Ast.Expr term() {
        Ast.Expr e = factor();
        while (at(T.PLUS) || at(T.MINUS)) {
            Tok opTok = advance();
            e = new Ast.Binary(opTok.text(), e, factor(), opTok.line());
        }
        return e;
    }

    Ast.Expr factor() {
        Ast.Expr e = unary();
        while (at(T.STAR) || at(T.SLASH) || at(T.PERCENT)) {
            Tok opTok = advance();
            e = new Ast.Binary(opTok.text(), e, unary(), opTok.line());
        }
        return e;
    }

    Ast.Expr unary() {
        if (at(T.BANG) || at(T.MINUS)) {
            Tok op = advance();
            return new Ast.Unary(op.text(), unary(), op.line());
        }
        return primary();
    }

    Ast.Expr primary() {
        Tok t = peek();
        switch (t.type()) {
            case INT, FLOAT -> { advance(); return new Ast.Num(t.value(), t.line()); }
            case STRING -> { advance(); return new Ast.Str(t.text(), t.line()); }
            case TRUE -> { advance(); return new Ast.Bool(true, t.line()); }
            case FALSE -> { advance(); return new Ast.Bool(false, t.line()); }
            case NULL -> { advance(); return new Ast.Null(t.line()); }
            case IDENT -> {
                advance();
                if (at(T.LPAREN)) {                        // فراخوانی تابع
                    advance();
                    List<Ast.Expr> args = new ArrayList<>();
                    if (!at(T.RPAREN)) {
                        while (true) {
                            args.add(expr());
                            if (!match(T.COMMA)) break;
                        }
                    }
                    eat(T.RPAREN, "')' بعد از آرگومان‌ها");
                    return new Ast.Call(t.text(), args, t.line());
                }
                return new Ast.VarRef(t.text(), t.line());
            }
            case LPAREN -> {
                advance();
                Ast.Expr e = expr();
                eat(T.RPAREN, "')' بعد از عبارت");
                return e;
            }
            default -> throw error("توکن غیرمنتظره: " + t);
        }
    }

    // ---------- ابزارها ----------

    private Tok peek() { return toks.get(pos); }
    private Tok peek(int offset) { return toks.get(Math.min(pos + offset, toks.size() - 1)); }
    private Tok advance() { return toks.get(pos++); }
    private boolean at(T type) { return peek().type() == type; }
    private boolean match(T type) { if (at(type)) { pos++; return true; } return false; }

    private Tok eat(T type, String what) {
        if (at(type)) return advance();
        throw error("انتظار " + what + " بود اما '" + peek() + "' آمد");
    }

    private RuntimeException error(String msg) {
        return new RuntimeException("[پارسه: تحلیل‌گر] خط " + peek().line() + ": " + msg);
    }
}
