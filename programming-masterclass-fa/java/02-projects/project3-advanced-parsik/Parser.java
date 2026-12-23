// Parser.java — پارسر پارسیک با تکنیک Pratt (اولویت عملگرها)
// دستورها recursive descent، عبارت‌ها precedence climbing
import java.util.ArrayList;
import java.util.List;

/**
 * Parser: توکن‌ها → AST.
 *
 * هسته‌ی Pratt: parseExpr(minPrec)
 *   1) یک «unary» اولیه می‌سازیم (شامل postfix: call/index/get)
 *   2) تا وقتی عملگر بعدی اولویت ≥ minPrec دارد: چپ‌گرا مصرف می‌کنیم
 *   3) سمت راست با prec+1 پارس می‌شود (چپ‌گرا بودن تضمین می‌شود)
 */
class Parser {

    private final List<Token> tokens;
    private int cur = 0;

    Parser(List<Token> tokens) { this.tokens = tokens; }

    // ═══════════ دستورها (Statements) ═══════════

    List<Ast.Stmt> parseProgram() {
        List<Ast.Stmt> stmts = new ArrayList<>();
        while (!check(TokenType.EOF)) stmts.add(statement());
        return stmts;
    }

    private Ast.Stmt statement() {
        if (match(TokenType.VAR))      return varStmt();
        if (match(TokenType.FUN))      return funStmt();
        if (match(TokenType.CLASS))    return classStmt();
        if (match(TokenType.RETURN))   return returnStmt();
        if (match(TokenType.IF))       return ifStmt();
        if (match(TokenType.WHILE))    return whileStmt();
        if (match(TokenType.FOR))      return forStmt();
        if (check(TokenType.LBRACE))    return new AstStmt.Block(block());   // بلوک { ... }
        if (match(TokenType.SEMICOLON)) return new AstStmt.ExprStmt(new AstExpr.Literal(null)); // ; خالی
        return exprStmtWithSemi();                          // عبارت + ;
    }

    private List<Ast.Stmt> block() {
        // { تا } — بدنه‌ی fun/class/if از این استفاده می‌کند
        List<Ast.Stmt> stmts = new ArrayList<>();
        consume(TokenType.LBRACE, "«{» انتظار می‌رفت");
        while (!check(TokenType.RBRACE) && !check(TokenType.EOF)) stmts.add(statement());
        consume(TokenType.RBRACE, "«}» انتظار می‌رفت");
        return stmts;
    }

    private Ast.Stmt varStmt() {
        Token name = consume(TokenType.IDENT, "نام متغیر بعد از var لازم است");
        Ast.Expr init = null;
        if (match(TokenType.ASSIGN)) init = expression();
        consume(TokenType.SEMICOLON, "«;» بعد از تعریف متغیر لازم است");
        return new AstStmt.VarStmt(name.lexeme(), init);
    }

    private AstStmt.Fun funStmt() {
        Token name = consume(TokenType.IDENT, "نام تابع بعد از fun لازم است");
        return funBody(name.lexeme());
    }

    /** تابع بی‌نام در بستر عبارت: fun(x) { ... } */
    private Ast.Expr anonFun() {
        consume(TokenType.LPAREN, "«(» بعد از fun لازم است");
        List<String> params = new ArrayList<>();
        if (!check(TokenType.RPAREN)) {
            do {
                Token p = consume(TokenType.IDENT, "نام پارامتر لازم است");
                if (params.contains(p.lexeme()))
                    throw err(p, "پارامتر تکراری: " + p.lexeme());
                params.add(p.lexeme());
            } while (match(TokenType.COMMA));
        }
        consume(TokenType.RPAREN, "«)» بعد از پارامترها لازم است");
        AstStmt.Block body = new AstStmt.Block(block());
        return new AstExpr.AnonFun(params, body);
    }

    /** تکس کوچک مشترک بین fun statement و متد کلاس */
    private AstStmt.Fun funBody(String name) {
        consume(TokenType.LPAREN, "«(» بعد از نام تابع لازم است");
        List<String> params = new ArrayList<>();
        if (!check(TokenType.RPAREN)) {
            do {
                Token p = consume(TokenType.IDENT, "نام پارامتر لازم است");
                if (params.contains(p.lexeme()))
                    throw err(p, "پارامتر تکراری: " + p.lexeme());
                params.add(p.lexeme());
            } while (match(TokenType.COMMA));
        }
        consume(TokenType.RPAREN, "«)» بعد از پارامترها لازم است");
        AstStmt.Block body = new AstStmt.Block(block());
        return new AstStmt.Fun(name, params, body);
    }

    private Ast.Stmt classStmt() {
        Token name = consume(TokenType.IDENT, "نام کلاس بعد از class لازم است");
        String superclass = null;
        if (match(TokenType.LT)) {                       // وراثت: class Dog < Animal
            Token sc = consume(TokenType.IDENT, "نام کلاس والد لازم است");
            superclass = sc.lexeme();
        }
        consume(TokenType.LBRACE, "«{» بعد از نام کلاس لازم است");
        List<AstStmt.Fun> methods = new ArrayList<>();
        while (!check(TokenType.RBRACE) && !check(TokenType.EOF)) {
            Token m = consume(TokenType.IDENT, "نام متد لازم است");
            methods.add(funBody(m.lexeme()));
        }
        consume(TokenType.RBRACE, "«}» برای بستن کلاس لازم است");
        return new AstStmt.Class(name.lexeme(), superclass, methods);
    }

    private Ast.Stmt returnStmt() {
        Token kw = previous();
        Ast.Expr value = check(TokenType.SEMICOLON) ? null : expression();
        consume(TokenType.SEMICOLON, "«;» بعد از return لازم است");
        return new AstStmt.Return(value, kw.line());
    }

    private Ast.Stmt ifStmt() {
        consume(TokenType.LPAREN, "«(» بعد از if لازم است");
        Ast.Expr cond = expression();
        consume(TokenType.RPAREN, "«)» بعد از شرط لازم است");
        Ast.Stmt then = statement();
        Ast.Stmt otherwise = match(TokenType.ELSE) ? statement() : null;
        return new AstStmt.If(cond, then, otherwise);
    }

    private Ast.Stmt whileStmt() {
        consume(TokenType.LPAREN, "«(» بعد از while لازم است");
        Ast.Expr cond = expression();
        consume(TokenType.RPAREN, "«)» بعد از شرط لازم است");
        return new AstStmt.While(cond, statement());
    }

    private Ast.Stmt forStmt() {
        consume(TokenType.LPAREN, "«(» بعد از for لازم است");

        // شکل ۲: foreach — for (x in seq)
        if (check(TokenType.IDENT) && checkPeek(1, TokenType.IN)) {
            String var = advance().lexeme();
            advance();                                    // in
            Ast.Expr seq = expression();
            consume(TokenType.RPAREN, "«)» لازم است");
            return new AstStmt.ForEach(var, seq, statement());
        }

        // شکل ۱: کلاسیک — for (init; cond; step)
        Ast.Stmt init = null;
        if (match(TokenType.SEMICOLON)) {
            // بدون init
        } else if (match(TokenType.VAR)) {
            init = varStmt();                             // خودش ; می‌خورد
        } else {
            init = exprStmtWithSemi();
        }
        Ast.Expr cond = check(TokenType.SEMICOLON) ? null : expression();
        consume(TokenType.SEMICOLON, "«;» بعد از شرط for لازم است");
        Ast.Expr step = check(TokenType.RPAREN) ? null : expression();
        consume(TokenType.RPAREN, "«)» بعد از for لازم است");
        return new AstStmt.For(init, cond, step, statement());
    }

    private Ast.Stmt exprStmtWithSemi() {
        Ast.Expr e = expression();
        consume(TokenType.SEMICOLON, "«;» بعد از عبارت لازم است");
        return new AstStmt.ExprStmt(e);
    }

    // ═══════════ عبارت‌ها (Pratt) ═══════════

    /** اولویت عملگرها — هرچه بیشتر، محکم‌تر */
    private int precedence(TokenType t) {
        return switch (t) {
            case OR, BARBAR -> 1;                         // کم‌محکم‌ترین
            case AND, AMPAMP -> 2;
            case EQ, NEQ -> 3;                            // == !=
            case LT, LE, GT, GE -> 4;                     // < <= > >=
            case PLUS, MINUS -> 5;                        // + -
            case STAR, SLASH, PERCENT -> 6;               // * / %
            default -> 0;                                 // عملگر نیست
        };
    }

    /** ورودی اصلی پارس عبارت با حداقل اولویت */
    private Ast.Expr expression() { return parseExpr(1); }

    private Ast.Expr parseExpr(int minPrec) {
        Ast.Expr left = unary();
        // انتساب به‌عنوان عبارت: x = v , obj.f = v , seq[i] = v (راست‌گرا)
        if (minPrec == 1 && check(TokenType.ASSIGN)) {
            Token eq = advance();
            Ast.Expr value = parseExpr(1);                 // راست‌گرا: a = b = c
            if (left instanceof AstExpr.Variable v)
                return new AstExpr.Assign(v.name(), value, v.line());
            if (left instanceof AstExpr.Get g)
                return new AstExpr.Set(g.object(), g.name(), value, g.line());
            if (left instanceof AstExpr.IndexGet ig)
                return new AstExpr.IndexSet(ig.object(), ig.index(), value, ig.line());
            throw err(eq, "طرف چپ انتساب نامعتبر است");
        }
        while (true) {
            TokenType t = peek().type();
            int prec = precedence(t);
            if (prec < minPrec || prec == 0) break;
            Token op = advance();
            // && و || Logical می‌سازند چون short-circuit دارند (سمت راست شاید اجرا نشود)
            if (t == TokenType.AND || t == TokenType.OR
                    || t == TokenType.AMPAMP || t == TokenType.BARBAR) {
                Ast.Expr right = parseExpr(prec + 1);
                left = new AstExpr.Logical(op.lexeme(), left, right);
            } else {
                // سمت راست با اولویتِ بیشتر → چپ‌گرا (left-associative)
                Ast.Expr right = parseExpr(prec + 1);
                left = new AstExpr.Binary(op.lexeme(), left, right, op.line());
            }
        }
        return left;
    }

    /** unary و postfix: -x , !x , call , index , get */
    private Ast.Expr unary() {
        if (match(TokenType.MINUS, TokenType.BANG, TokenType.NOT)) {
            Token op = previous();
            Ast.Expr right = unary();                     // unary راست‌گرا: --x
            return new AstExpr.Unary(op.lexeme(), right, op.line());
        }
        return postfix();
    }

    /** زنجیره‌ی postfix: expr(args) , expr[i] , expr.field */
    private Ast.Expr postfix() {
        Ast.Expr e = primary();
        while (true) {
            if (match(TokenType.LPAREN)) {
                List<Ast.Expr> args = new ArrayList<>();
                if (!check(TokenType.RPAREN)) {
                    do { args.add(expression()); } while (match(TokenType.COMMA));
                }
                Token paren = consume(TokenType.RPAREN, "«)» بعد از آرگومان‌ها لازم است");
                e = new AstExpr.Call(e, args, paren.line());
            } else if (match(TokenType.LBRACKET)) {
                Ast.Expr idx = expression();
                Token br = consume(TokenType.RBRACKET, "«]» بعد از اندیس لازم است");
                e = new AstExpr.IndexGet(e, idx, br.line());
            } else if (match(TokenType.DOT)) {
                Token name = consume(TokenType.IDENT, "نام ویژگی بعد از «.» لازم است");
                e = new AstExpr.Get(e, name.lexeme(), name.line());
            } else {
                return e;
            }
        }
    }

    /** اتم‌های عبارت */
    private Ast.Expr primary() {
        if (match(TokenType.FUN)) return anonFun();              // تابع بی‌نام: fun(x) { }
        if (match(TokenType.NUMBER, TokenType.STRING))
            return new AstExpr.Literal(previous().literal());
        if (match(TokenType.TRUE))  return new AstExpr.Literal(Boolean.TRUE);
        if (match(TokenType.FALSE)) return new AstExpr.Literal(Boolean.FALSE);
        if (match(TokenType.NIL))   return new AstExpr.Literal(null);

        if (match(TokenType.IDENT))
            return new AstExpr.Variable(previous().lexeme(), previous().line());

        if (match(TokenType.THIS)) return new AstExpr.This(previous().line());
        if (match(TokenType.SUPER)) {
            consume(TokenType.DOT, "«.» بعد از super لازم است");
            Token m = consume(TokenType.IDENT, "نام متد بعد از super. لازم است");
            return new AstExpr.Super(m.lexeme(), m.line());
        }

        if (match(TokenType.LPAREN)) {                    // گروه‌بندی
            Ast.Expr inner = expression();
            consume(TokenType.RPAREN, "«)» انتظار می‌رفت");
            return new AstExpr.Grouping(inner);
        }

        if (match(TokenType.LBRACKET)) {                  // آرایه literal
            List<Ast.Expr> items = new ArrayList<>();
            if (!check(TokenType.RBRACKET)) {
                do { items.add(expression()); } while (match(TokenType.COMMA));
            }
            consume(TokenType.RBRACKET, "«]» برای آرایه لازم است");
            return new AstExpr.ArrayLit(items);
        }

        if (match(TokenType.LBRACE)) {                    // نگاشت literal — در بستر عبارت
            List<String> keys = new ArrayList<>();
            List<Ast.Expr> values = new ArrayList<>();
            if (!check(TokenType.RBRACE)) {
                do {
                    Token k = consume(TokenType.STRING, "کلید نگاشت باید رشته باشد");
                    consume(TokenType.COLON, "«:» بعد از کلید لازم است");
                    keys.add((String) k.literal());
                    values.add(expression());
                } while (match(TokenType.COMMA));
            }
            consume(TokenType.RBRACE, "«}» برای نگاشت لازم است");
            return new AstExpr.MapLit(keys, values);
        }

        throw err(peek(), "عبارت نامعتبر — این‌جا «" + peek().lexeme() + "»");
    }

    // ═══════════ کمکی‌ها ═══════════

    private Token peek()     { return tokens.get(cur); }
    private Token previous() { return tokens.get(cur - 1); }
    private Token advance()  { return tokens.get(cur++); }

    private boolean check(TokenType t) { return peek().type() == t; }
    private boolean checkPeek(int j, TokenType t) {
        return cur + j < tokens.size() && tokens.get(cur + j).type() == t;
    }

    private boolean match(TokenType... types) {
        for (TokenType t : types) {
            if (check(t)) { advance(); return true; }
        }
        return false;
    }

    private Token consume(TokenType t, String msg) {
        if (check(t)) return advance();
        throw err(peek(), msg + " اما «" + peek().lexeme() + "» (خط " + peek().line() + ") پیدا شد");
    }

    private ParseError err(Token tk, String msg) {
        return new ParseError("خط " + tk.line() + ": " + msg);
    }
}
