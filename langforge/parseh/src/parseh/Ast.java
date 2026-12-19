package parseh;

import java.util.List;

/**
 * گره‌های درخت نحوی (AST) زبان پارسه.
 *
 * کامپایلر (Compiler.java) این درخت را می‌پیماید و بایت‌کد تولید می‌کند.
 * این تر با مهر تفاوتی ندارد — تفاوت اصلی در مرحلهٔ بعد (کدسازی) است.
 */
public sealed interface Ast {

    record Program(List<Stmt> stmts) implements Ast {}

    // ---------- دستورات ----------

    sealed interface Stmt extends Ast {}

    record VarDecl(String name, Expr value, int line) implements Stmt {}
    record Assign(String name, Expr value, int line) implements Stmt {}
    record ExprStmt(Expr expr, int line) implements Stmt {}
    record Print(Expr expr, int line) implements Stmt {}
    record Block(List<Stmt> stmts, int line) implements Stmt {}
    record If(Expr cond, Block then, Stmt otherwise, int line) implements Stmt {}
    record While(Expr cond, Block body, int line) implements Stmt {}
    record For(String var, Expr from, Expr to, Block body, int line) implements Stmt {}
    record FunDef(String name, List<String> params, Block body, int line) implements Stmt {}
    record Return(Expr value, int line) implements Stmt {}

    // ---------- عبارت‌ها ----------

    sealed interface Expr extends Ast {}

    record Num(Object value, int line) implements Expr {}               // Long یا Double
    record Str(String value, int line) implements Expr {}
    record Bool(boolean value, int line) implements Expr {}
    record Null(int line) implements Expr {}
    record VarRef(String name, int line) implements Expr {}
    record Binary(String op, Expr left, Expr right, int line) implements Expr {}
    record Unary(String op, Expr operand, int line) implements Expr {}
    record Call(String name, List<Expr> args, int line) implements Expr {}
}
