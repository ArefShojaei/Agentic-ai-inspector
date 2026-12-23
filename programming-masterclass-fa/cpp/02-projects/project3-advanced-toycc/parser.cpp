// toycc — parser.cpp
#include "parser.hpp"

#include <initializer_list>
#include <utility>

namespace toycc {

const Token& Parser::advance() {
    if (!check(TokenType::Eof)) ++pos_;
    return previous();
}

bool Parser::match(TokenType t) {
    if (check(t)) { advance(); return true; }
    return false;
}

bool Parser::matchAny(std::initializer_list<TokenType> types) {
    for (TokenType t : types)
        if (check(t)) { advance(); return true; }
    return false;
}

void Parser::errorAt(const Token& tok, std::string msg) {
    errors_.error(tok.line, std::move(msg));
}

void Parser::errorAtCurrent(std::string msg) { errorAt(peek(), std::move(msg)); }

const Token& Parser::consume(TokenType t, std::string msg) {
    if (check(t)) return advance();
    errorAtCurrent(std::move(msg));
    return peek();   // ادامه برای cascade؛ caller باید synchronize کند
}

void Parser::synchronize() {
    // panic-mode recovery: توکن جاری را رد کن تا به مرز statement برسیم
    advance();
    while (!check(TokenType::Eof)) {
        if (previous().type == TokenType::Semicolon) return;
        switch (peek().type) {
            case TokenType::Class:
            case TokenType::Fun:
            case TokenType::Var:
            case TokenType::For:
            case TokenType::If:
            case TokenType::While:
            case TokenType::Print:
            case TokenType::Return:
                return;
            default:
                advance();
        }
    }
}

std::vector<StmtPtr> Parser::parseProgram() {
    std::vector<StmtPtr> statements;
    while (!check(TokenType::Eof)) {
        if (auto stmt = declaration())
            statements.push_back(std::move(stmt));
        else
            synchronize();
    }
    return statements;
}

StmtPtr Parser::declaration() {
    if (match(TokenType::Var))    return varDeclaration();
    if (match(TokenType::Fun))    return functionDeclaration();
    if (match(TokenType::Class))  return classDeclaration();
    return statement();
}

// statement level
StmtPtr Parser::statement() {
    if (match(TokenType::Print)) {
        ExprPtr expr = expression();
        if (!match(TokenType::Semicolon)) errorAtCurrent("expected ';' after value");
        auto s = std::make_unique<PrintStmt>();
        s->expr = std::move(expr);
        return s;
    }
    if (match(TokenType::LeftBrace)) return blockStatement();
    if (match(TokenType::If))     return ifStatement();
    if (match(TokenType::While))  return whileStatement();
    if (match(TokenType::For))    return forStatement();
    if (match(TokenType::Return)) return returnStatement();
    return expressionStatement();
}

StmtPtr Parser::expressionStatement() {
    ExprPtr expr = expression();
    if (!check(TokenType::Semicolon)) { errorAtCurrent("expected ';' after expression"); synchronize(); return nullptr; }
    advance();
    auto s = std::make_unique<ExprStmt>();
    s->expr = std::move(expr);
    return s;
}

StmtPtr Parser::varDeclaration() {
    const Token name = consume(TokenType::Identifier, "expected variable name");
    ExprPtr init;
    if (match(TokenType::Equal)) init = expression();
    if (!match(TokenType::Semicolon)) { errorAtCurrent("expected ';' after variable declaration"); }
    auto s = std::make_unique<VarStmt>();
    s->line = name.line;
    s->name = name.text;
    s->init = std::move(init);
    return s;
}

std::vector<StmtPtr> Parser::block() {
    std::vector<StmtPtr> statements;
    while (!check(TokenType::RightBrace) && !check(TokenType::Eof)) {
        if (auto stmt = declaration())
            statements.push_back(std::move(stmt));
    }
    consume(TokenType::RightBrace, "expected '}' after block");
    return statements;
}

StmtPtr Parser::blockStatement() {
    auto s = std::make_unique<BlockStmt>();
    s->statements = block();
    return s;
}

StmtPtr Parser::ifStatement() {
    consume(TokenType::LeftParen, "expected '(' after 'if'");
    ExprPtr cond = expression();
    consume(TokenType::RightParen, "expected ')' after if condition");

    StmtPtr thenB = statement();
    StmtPtr elseB;
    if (match(TokenType::Else)) elseB = statement();

    auto s = std::make_unique<IfStmt>();
    s->cond = std::move(cond);
    s->thenBranch = std::move(thenB);
    s->elseBranch = std::move(elseB);
    return s;
}

StmtPtr Parser::whileStatement() {
    consume(TokenType::LeftParen, "expected '(' after 'while'");
    ExprPtr cond = expression();
    consume(TokenType::RightParen, "expected ')' after while condition");
    StmtPtr body = statement();

    auto s = std::make_unique<WhileStmt>();
    s->cond = std::move(cond);
    s->body = std::move(body);
    return s;
}

// for → desugar به: { var i = init; while (cond) { body; incr; } }
StmtPtr Parser::forStatement() {
    consume(TokenType::LeftParen, "expected '(' after 'for'");

    // initializer
    StmtPtr initializer;
    if (match(TokenType::Semicolon)) {
        initializer = nullptr;
    } else if (match(TokenType::Var)) {
        initializer = varDeclaration();          // خودش ; را مصرف می‌کند
    } else {
        initializer = expressionStatement();
    }

    // condition (خالی → true)
    ExprPtr cond;
    if (!check(TokenType::Semicolon)) cond = expression();
    consume(TokenType::Semicolon, "expected ';' after loop condition");

    // increment
    ExprPtr incr;
    if (!check(TokenType::RightParen)) incr = expression();
    consume(TokenType::RightParen, "expected ')' after for clauses");

    StmtPtr body = statement();

    // incr بعد از body
    if (incr) {
        auto incrStmt = std::make_unique<ExprStmt>();
        incrStmt->expr = std::move(incr);
        auto seq = std::make_unique<BlockStmt>();
        seq->statements.push_back(std::move(body));
        seq->statements.push_back(std::move(incrStmt));
        body = std::move(seq);
    }

    auto loop = std::make_unique<WhileStmt>();
    if (!cond) {   // while(true)
        auto lit = std::make_unique<LiteralExpr>();
        lit->value = Value::ofBool(true);
        loop->cond = std::move(lit);
    } else {
        loop->cond = std::move(cond);
    }
    loop->body = std::move(body);

    if (initializer) {
        auto outer = std::make_unique<BlockStmt>();
        outer->statements.push_back(std::move(initializer));
        outer->statements.push_back(std::move(loop));
        return outer;
    }
    return loop;
}

StmtPtr Parser::returnStatement() {
    const Token kw = previous();
    ExprPtr value;
    if (!check(TokenType::Semicolon)) value = expression();
    if (!match(TokenType::Semicolon)) errorAtCurrent("expected ';' after return value");

    auto s = std::make_unique<ReturnStmt>();
    s->line = kw.line;
    s->value = std::move(value);
    return s;
}

StmtPtr Parser::finishFunctionBody(const Token& name, std::vector<std::string>& params) {
    consume(TokenType::LeftBrace, "expected '{' before function body");
    auto fn = std::make_unique<FunctionStmt>();
    fn->line = name.line;
    fn->name = name.text;
    fn->params = std::move(params);
    fn->body = block();
    return fn;
}

StmtPtr Parser::functionDeclaration() {
    const Token name = consume(TokenType::Identifier, "expected function name");
    consume(TokenType::LeftParen, "expected '(' after function name");

    std::vector<std::string> params;
    if (!check(TokenType::RightParen)) {
        do {
            const Token p = consume(TokenType::Identifier, "expected parameter name");
            params.push_back(p.text);
            if (params.size() > 255) errorAt(p, "can't have more than 255 parameters");
        } while (match(TokenType::Comma));
    }
    consume(TokenType::RightParen, "expected ')' after parameters");
    return finishFunctionBody(name, params);
}

StmtPtr Parser::classDeclaration() {
    const Token name = consume(TokenType::Identifier, "expected class name");

    std::string superclass;
    if (match(TokenType::Less)) {   // class Child < Parent
        const Token sc = consume(TokenType::Identifier, "expected superclass name");
        superclass = sc.text;
    }

    consume(TokenType::LeftBrace, "expected '{' before class body");

    auto cls = std::make_unique<ClassStmt>();
    cls->line = name.line;
    cls->name = name.text;
    cls->superclass = superclass;

    while (!check(TokenType::RightBrace) && !check(TokenType::Eof)) {
        const Token mname = consume(TokenType::Identifier, "expected method name");
        consume(TokenType::LeftParen, "expected '(' after method name");
        std::vector<std::string> params;
        if (!check(TokenType::RightParen)) {
            do {
                params.push_back(consume(TokenType::Identifier, "expected parameter name").text);
            } while (match(TokenType::Comma));
        }
        consume(TokenType::RightParen, "expected ')' after parameters");
        cls->methods.push_back(finishFunctionBody(mname, params));
    }
    consume(TokenType::RightBrace, "expected '}' after class body");
    return cls;
}

// ---------------- expressions: precedence climbing ----------------
ExprPtr Parser::expression() { return assignment(); }

ExprPtr Parser::assignment() {
    ExprPtr expr = logicOr();

    if (match(TokenType::Equal)) {
        const Token equals = previous();
        ExprPtr value = assignment();   // راست‌گرا (right-associative)

        if (auto* var = dynamic_cast<VariableExpr*>(expr.get())) {
            auto a = std::make_unique<AssignExpr>();
            a->line = equals.line;
            a->name = var->name;
            a->value = std::move(value);
            return a;
        }
        if (auto* get = dynamic_cast<GetExpr*>(expr.get())) {
            // obj.field = value → SetExpr
            auto s = std::make_unique<SetExpr>();
            s->line = equals.line;
            s->object = std::move(get->object);
            s->field = get->field;
            s->value = std::move(value);
            return s;
        }
        if (auto* set = dynamic_cast<SetExpr*>(expr.get())) {
            auto s = std::make_unique<SetExpr>();
            s->line = equals.line;
            s->object = std::move(set->object);
            s->field = set->field;
            s->value = std::move(value);
            return s;
        }
        errorAt(equals, "invalid assignment target");
    }
    return expr;
}

ExprPtr Parser::logicOr() {
    ExprPtr expr = logicAnd();
    while (match(TokenType::Or)) {
        const Token op = previous();
        ExprPtr right = logicAnd();
        auto e = std::make_unique<LogicalExpr>();
        e->line = op.line;
        e->op = TokenType::Or;
        e->left = std::move(expr);
        e->right = std::move(right);
        expr = std::move(e);
    }
    return expr;
}

ExprPtr Parser::logicAnd() {
    ExprPtr expr = equality();
    while (match(TokenType::And)) {
        const Token op = previous();
        ExprPtr right = equality();
        auto e = std::make_unique<LogicalExpr>();
        e->line = op.line;
        e->op = TokenType::And;
        e->left = std::move(expr);
        e->right = std::move(right);
        expr = std::move(e);
    }
    return expr;
}

// هر سطح: فراخوانی سطح پایین‌تر + حلقهٔ عملگر هم‌سطح
ExprPtr Parser::equality() {
    ExprPtr expr = comparison();
    while (matchAny({TokenType::BangEqual, TokenType::EqualEqual})) {
        const Token op = previous();
        ExprPtr right = comparison();
        auto e = std::make_unique<BinaryExpr>();
        e->line = op.line;
        e->op = op.type;
        e->left = std::move(expr);
        e->right = std::move(right);
        expr = std::move(e);
    }
    return expr;
}

ExprPtr Parser::comparison() {
    ExprPtr expr = term();
    while (matchAny({TokenType::Greater, TokenType::GreaterEqual,
                     TokenType::Less, TokenType::LessEqual})) {
        const Token op = previous();
        ExprPtr right = term();
        auto e = std::make_unique<BinaryExpr>();
        e->line = op.line;
        e->op = op.type;
        e->left = std::move(expr);
        e->right = std::move(right);
        expr = std::move(e);
    }
    return expr;
}

ExprPtr Parser::term() {
    ExprPtr expr = factor();
    while (matchAny({TokenType::Plus, TokenType::Minus})) {
        const Token op = previous();
        ExprPtr right = factor();
        auto e = std::make_unique<BinaryExpr>();
        e->line = op.line;
        e->op = op.type;
        e->left = std::move(expr);
        e->right = std::move(right);
        expr = std::move(e);
    }
    return expr;
}

ExprPtr Parser::factor() {
    ExprPtr expr = unary();
    while (matchAny({TokenType::Slash, TokenType::Star})) {
        const Token op = previous();
        ExprPtr right = unary();
        auto e = std::make_unique<BinaryExpr>();
        e->line = op.line;
        e->op = op.type;
        e->left = std::move(expr);
        e->right = std::move(right);
        expr = std::move(e);
    }
    return expr;
}

ExprPtr Parser::unary() {
    if (matchAny({TokenType::Bang, TokenType::Minus})) {
        const Token op = previous();
        ExprPtr operand = unary();   // unary راست‌گرا
        auto e = std::make_unique<UnaryExpr>();
        e->line = op.line;
        e->op = op.type;
        e->operand = std::move(operand);
        return e;
    }
    return call();
}

ExprPtr Parser::finishCall(ExprPtr callee) {
    std::vector<ExprPtr> args;
    if (!check(TokenType::RightParen)) {
        do {
            args.push_back(expression());
            if (args.size() > 255) errorAt(previous(), "can't have more than 255 arguments");
        } while (match(TokenType::Comma));
    }
    const Token paren = consume(TokenType::RightParen, "expected ')' after arguments");

    auto e = std::make_unique<CallExpr>();
    e->line = paren.line;
    e->callee = std::move(callee);
    e->args = std::move(args);
    return e;
}

ExprPtr Parser::call() {
    ExprPtr expr = primary();

    while (true) {
        if (match(TokenType::LeftParen)) {
            expr = finishCall(std::move(expr));
        } else if (match(TokenType::Dot)) {
            const Token name = consume(TokenType::Identifier, "expected property name after '.'");
            auto e = std::make_unique<GetExpr>();
            e->line = name.line;
            e->object = std::move(expr);
            e->field = name.text;
            expr = std::move(e);
        } else {
            break;
        }
    }
    return expr;
}

ExprPtr Parser::primary() {
    const Token tok = peek();

    switch (tok.type) {
        case TokenType::Number: {
            advance();
            auto e = std::make_unique<LiteralExpr>();
            e->line = tok.line;
            e->value = Value::ofNum(tok.number);
            return e;
        }
        case TokenType::String: {
            advance();
            auto e = std::make_unique<LiteralExpr>();
            e->line = tok.line;
            e->isString = true;
            e->str = tok.text;
            return e;
        }
        case TokenType::True:  { advance(); auto e = std::make_unique<LiteralExpr>(); e->line = tok.line; e->value = Value::ofBool(true);  return e; }
        case TokenType::False: { advance(); auto e = std::make_unique<LiteralExpr>(); e->line = tok.line; e->value = Value::ofBool(false); return e; }
        case TokenType::Nil:   { advance(); auto e = std::make_unique<LiteralExpr>(); e->line = tok.line; e->value = Value::nil(); return e; }
        case TokenType::Identifier: {
            advance();
            auto e = std::make_unique<VariableExpr>();
            e->line = tok.line;
            e->name = tok.text;
            return e;
        }
        case TokenType::This: {
            advance();
            auto e = std::make_unique<ThisExpr>();
            e->line = tok.line;
            return e;
        }
        case TokenType::Super: {
            advance();
            consume(TokenType::Dot, "expected '.' after 'super'");
            const Token m = consume(TokenType::Identifier, "expected superclass method name");
            auto e = std::make_unique<SuperExpr>();
            e->line = tok.line;
            e->method = m.text;
            return e;
        }
        case TokenType::LeftParen: {
            advance();
            ExprPtr inner = expression();
            consume(TokenType::RightParen, "expected ')' after expression");
            auto e = std::make_unique<GroupingExpr>();
            e->line = tok.line;
            e->inner = std::move(inner);
            return e;
        }
        default:
            errorAtCurrent("expected expression");
            synchronize();
            return std::make_unique<LiteralExpr>();   // expr خالی برای ادامه
    }
}

} // namespace toycc
