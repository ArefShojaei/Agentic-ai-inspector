// Ast.java — درخت نحو انتزاعی پارسیک
// Expr و Stmt هر دو sealed هستند تا Interpreter با pattern matching switch کار کند
import java.util.List;

/** عبارت‌ها (Expression) — مقداری برمی‌گردانند */
sealed interface Ast {
    sealed interface Expr extends Ast permits
            AstExpr.Literal, AstExpr.Grouping, AstExpr.Unary, AstExpr.Binary,
            AstExpr.Logical, AstExpr.Variable, AstExpr.Assign,
            AstExpr.ArrayLit, AstExpr.MapLit, AstExpr.AnonFun,
            AstExpr.Call, AstExpr.Get, AstExpr.Set,
            AstExpr.IndexGet, AstExpr.IndexSet, AstExpr.This, AstExpr.Super {
    }

    sealed interface Stmt extends Ast permits
            AstStmt.ExprStmt, AstStmt.VarStmt, AstStmt.Block, AstStmt.If,
            AstStmt.While, AstStmt.For, AstStmt.ForEach, AstStmt.Fun, AstStmt.Return,
            AstStmt.Class {
    }
}

/** گره‌های عبارت */
final class AstExpr {

    /** مقدار ثابت: عدد/رشته/boolean/nil */
    record Literal(Object value) implements Ast.Expr {}

    /** پرانتز: (expr) */
    record Grouping(Ast.Expr inner) implements Ast.Expr {}

    /** عملگری یک‌جانبه: -x یا !x */
    record Unary(String op, Ast.Expr right, int line) implements Ast.Expr {}

    /** عملگری دو‌جانبه: x + y */
    record Binary(String op, Ast.Expr left, Ast.Expr right, int line) implements Ast.Expr {}

    /** منطقی با short-circuit: && و || (و and/or) */
    record Logical(String op, Ast.Expr left, Ast.Expr right) implements Ast.Expr {}

    /** خواندن متغیر */
    record Variable(String name, int line) implements Ast.Expr {}

    /** انتساب به متغیر: name = value */
    record Assign(String name, Ast.Expr value, int line) implements Ast.Expr {}

    /** literal آرایه: [a, b, c] */
    record ArrayLit(List<Ast.Expr> items) implements Ast.Expr {}

    /** literal نگاشت: {"کلید": مقدار} */
    record MapLit(List<String> keys, List<Ast.Expr> values) implements Ast.Expr {}

    /** تابع بی‌نام: fun(x) { ... } در بستر عبارت */
    record AnonFun(List<String> params, AstStmt.Block body) implements Ast.Expr {}

    /** فراخوانی: callee(args) */
    record Call(Ast.Expr callee, List<Ast.Expr> args, int line) implements Ast.Expr {}

    /** خواندن ویژگی: obj.field */
    record Get(Ast.Expr object, String name, int line) implements Ast.Expr {}

    /** نوشتن ویژگی: obj.field = value */
    record Set(Ast.Expr object, String name, Ast.Expr value, int line) implements Ast.Expr {}

    /** خواندن اندیس: seq[index] */
    record IndexGet(Ast.Expr object, Ast.Expr index, int line) implements Ast.Expr {}

    /** نوشتن اندیس: seq[index] = value */
    record IndexSet(Ast.Expr object, Ast.Expr index, Ast.Expr value, int line) implements Ast.Expr {}

    /** this درون متد */
    record This(int line) implements Ast.Expr {}

    /** super.method درون متد کلاس فرزند */
    record Super(String method, int line) implements Ast.Expr {}
}

/** گره‌های دستور */
final class AstStmt {

    /** دستور-عبارت: expr; */
    record ExprStmt(Ast.Expr expr) implements Ast.Stmt {}

    /** تعریف متغیر: var name = init; */
    record VarStmt(String name, Ast.Expr init) implements Ast.Stmt {}

    /** بلوک: { stmts } */
    record Block(List<Ast.Stmt> statements) implements Ast.Stmt {}

    /** if / else */
    record If(Ast.Expr cond, Ast.Stmt then, Ast.Stmt otherwise) implements Ast.Stmt {}

    /** while */
    record While(Ast.Expr cond, Ast.Stmt body) implements Ast.Stmt {}

    /** for کلاسیک: for (init; cond; step) body */
    record For(Ast.Stmt init, Ast.Expr cond, Ast.Expr step, Ast.Stmt body) implements Ast.Stmt {}

    /** foreach: for (x in seq) body */
    record ForEach(String var, Ast.Expr seq, Ast.Stmt body) implements Ast.Stmt {}

    /** تعریف تابع: fun name(params) { body } */
    record Fun(String name, List<String> params, AstStmt.Block body) implements Ast.Stmt {}

    /** return expr; */
    record Return(Ast.Expr value, int line) implements Ast.Stmt {}

    /** class Name < Base { methods } */
    record Class(String name, String superclass,
                 List<AstStmt.Fun> methods) implements Ast.Stmt {}
}

/** سیگنال داخلی برای پیاده‌سازی return — از استک عبور می‌کند */
final class ReturnSignal extends RuntimeException {
    final Object value;
    ReturnSignal(Object value) {
        super(null, null, false, false);   // بدون stack trace — سبک و سریع
        this.value = value;
    }
}

/** خطای زمان اجرا با شماره خط */
class ParsikRuntimeError extends RuntimeException {
    final int line;
    ParsikRuntimeError(int line, String msg) {
        super("خط " + line + ": " + msg);
        this.line = line;
    }
}

/** خطای پارس */
class ParseError extends RuntimeException {
    ParseError(String msg) { super(msg); }
}
