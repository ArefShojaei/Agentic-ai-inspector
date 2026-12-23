// Lexer.java — تحلیل‌گر واژه‌ای زبان پارسیک
// ورودی: متن خام → خروجی: جریان Token (با شماره خط/ستون برای خطاها)
import java.util.ArrayList;
import java.util.List;

/** خطای واژه‌ای: شامل محل دقیق (خط/ستون) */
class LexError extends RuntimeException {
    final int line, col;
    LexError(int line, int col, String msg) {
        super("%s (خط %d، ستون %d)".formatted(msg, line, col));
        this.line = line;
        this.col = col;
    }
}

/** نوع توکن — sealed برای switch های exhaust در Parser */
enum TokenType {
    // literal ها
    NUMBER, STRING, IDENT,
    // کلیدواژه‌ها
    VAR, FUN, CLASS, THIS, SUPER, RETURN, IF, ELSE, WHILE, FOR, IN,
    TRUE, FALSE, NIL, AND, OR, NOT,
    // عملگرها و نشانه‌ها
    PLUS, MINUS, STAR, SLASH, PERCENT,
    ASSIGN, EQ, NEQ, LT, LE, GT, GE,
    BANG, AMPAMP, BARBAR,
    COMMA, SEMICOLON, DOT, COLON,
    LPAREN, RPAREN, LBRACE, RBRACE, LBRACKET, RBRACKET,
    EOF
}

/** یک توکن: نوع + متن خام + مقدار literal + موقعیت */
record Token(TokenType type, String lexeme, Object literal, int line, int col) {
    @Override public String toString() {
        return type + " «" + lexeme + "»" + (literal != null ? " = " + literal : "");
    }
}

/**
 * Lexer: متن را کاراکتر-به-کاراکتر می‌خواند و توکن می‌سازد.
 * حروف فارسی در شناسه‌ها و رشته‌ها کاملاً مجازند (Character.isLetter یونیکد است).
 */
class Lexer {

    private final String src;
    private int pos = 0, line = 1, col = 1;

    Lexer(String src) { this.src = src; }

    /** تحلیل کامل → لیست توکن‌ها (آخرین توکن EOF) */
    List<Token> tokenize() {
        List<Token> tokens = new ArrayList<>();
        while (pos < src.length()) {
            char c = src.charAt(pos);
            if (c == '\n') { advance(); line++; col = 1; continue; }
            if (Character.isWhitespace(c)) { advance(); continue; }
            if (c == '/' && peek(1) == '/') {                 // کامنت تک‌خطی
                while (pos < src.length() && src.charAt(pos) != '\n') advance();
                continue;
            }
            if (c == '#' ) { // کامنت به سبک اسکریپتی
                while (pos < src.length() && src.charAt(pos) != '\n') advance();
                continue;
            }
            if (c == '/' && peek(1) == '*') {                 // کامنت بلوکی
                advance(); advance();
                while (pos < src.length() && !(src.charAt(pos) == '*' && peek(1) == '/')) {
                    if (src.charAt(pos) == '\n') { line++; col = 1; }
                    advance();
                }
                if (pos >= src.length()) throw new LexError(line, col, "کامنت /* بسته نشد");
                advance(); advance();
                continue;
            }
            tokens.add(next());
        }
        tokens.add(new Token(TokenType.EOF, "", null, line, col));
        return tokens;
    }

    private Token next() {
        char c = src.charAt(pos);
        if (Character.isDigit(c)) return number();
        if (c == '"') return string();
        if (isIdentStart(c)) return identifierOrKeyword();
        return operator();
    }

    // ─── literal ها ───

    private Token number() {
        int start = pos, line0 = line, col0 = col;
        while (pos < src.length() && (Character.isDigit(src.charAt(pos)) || src.charAt(pos) == '.')) advance();
        String text = src.substring(start, pos);
        if (text.chars().filter(ch -> ch == '.').count() > 1)
            throw new LexError(line0, col0, "عدد با دو نقطه: «" + text + "»");
        return new Token(TokenType.NUMBER, text, Double.parseDouble(text), line0, col0);
    }

    private Token string() {
        int line0 = line, col0 = col;
        advance();                                             // پرانگیز "
        StringBuilder sb = new StringBuilder();
        while (pos < src.length() && src.charAt(pos) != '"') {
            char c = src.charAt(pos);
            if (c == '\\') {                                   // escape
                advance();
                if (pos >= src.length()) throw new LexError(line, col, "escape ناقص");
                char e = src.charAt(pos);
                sb.append(switch (e) {
                    case 'n' -> '\n'; case 't' -> '\t';
                    case '"' -> '"'; case '\\' -> '\\';
                    default -> throw new LexError(line, col, "escape ناشناخته: \\" + e);
                });
                advance();
            } else {
                sb.append(c);
                advance();
            }
        }
        if (pos >= src.length()) throw new LexError(line0, col0, "رشته بسته نشد");
        advance();                                             // پرانگیز پایانی "
        return new Token(TokenType.STRING, "\"" + sb + "\"", sb.toString(), line0, col0);
    }

    // ─── شناسه‌ها و کلیدواژه‌ها (حروف فارسی مجازند!) ───

    private static boolean isIdentStart(char c) {
        return Character.isLetter(c) || c == '_' || c == '\u200C';   // نیم‌فاصله (ZWNJ) مجاز
    }
    private static boolean isIdentPart(char c) {
        return Character.isLetterOrDigit(c) || c == '_' || c == '\u200C';
    }

    private Token identifierOrKeyword() {
        int start = pos, line0 = line, col0 = col;
        while (pos < src.length() && isIdentPart(src.charAt(pos))) advance();
        String text = src.substring(start, pos);
        TokenType type = switch (text) {                       // جدول کلیدواژه‌ها
            case "var" -> TokenType.VAR;
            case "fun" -> TokenType.FUN;
            case "class" -> TokenType.CLASS;
            case "this" -> TokenType.THIS;
            case "super" -> TokenType.SUPER;
            case "return" -> TokenType.RETURN;
            case "if" -> TokenType.IF;
            case "else" -> TokenType.ELSE;
            case "while" -> TokenType.WHILE;
            case "for" -> TokenType.FOR;
            case "in" -> TokenType.IN;
            case "true" -> TokenType.TRUE;
            case "false" -> TokenType.FALSE;
            case "nil" -> TokenType.NIL;
            case "and" -> TokenType.AND;
            case "or" -> TokenType.OR;
            case "not" -> TokenType.NOT;
            default -> TokenType.IDENT;
        };
        return new Token(type, text, null, line0, col0);
    }

    // ─── عملگرها ───

    private Token operator() {
        char c = src.charAt(pos);
        int line0 = line, col0 = col;
        // دو-کاراکتری‌ها اول چک می‌شوند
        if (c == '=' && peek(1) == '=') { advance(); advance(); return tok(TokenType.EQ, "=="); }
        if (c == '!' && peek(1) == '=') { advance(); advance(); return tok(TokenType.NEQ, "!="); }
        if (c == '<' && peek(1) == '=') { advance(); advance(); return tok(TokenType.LE, "<="); }
        if (c == '>' && peek(1) == '=') { advance(); advance(); return tok(TokenType.GE, ">="); }
        if (c == '&' && peek(1) == '&') { advance(); advance(); return tok(TokenType.AMPAMP, "&&"); }
        if (c == '|' && peek(1) == '|') { advance(); advance(); return tok(TokenType.BARBAR, "||"); }

        TokenType t = switch (c) {
            case '+' -> TokenType.PLUS;
            case '-' -> TokenType.MINUS;
            case '*' -> TokenType.STAR;
            case '/' -> TokenType.SLASH;
            case '%' -> TokenType.PERCENT;
            case '=' -> TokenType.ASSIGN;
            case '<' -> TokenType.LT;
            case '>' -> TokenType.GT;
            case '!' -> TokenType.BANG;
            case ',' -> TokenType.COMMA;
            case ';' -> TokenType.SEMICOLON;
            case '.' -> TokenType.DOT;
            case ':' -> TokenType.COLON;
            case '(' -> TokenType.LPAREN;
            case ')' -> TokenType.RPAREN;
            case '{' -> TokenType.LBRACE;
            case '}' -> TokenType.RBRACE;
            case '[' -> TokenType.LBRACKET;
            case ']' -> TokenType.RBRACKET;
            default -> throw new LexError(line0, col0, "کاراکتر ناشناخته: «" + c + "»");
        };
        advance();
        return new Token(t, String.valueOf(c), null, line0, col0);
    }

    // ─── کمکی‌ها ───

    private void advance() { pos++; col++; }

    /** نگاه به j کاراکتر جلوتر بدون مصرف */
    private char peek(int j) {
        return pos + j < src.length() ? src.charAt(pos + j) : '\0';
    }

    private Token tok(TokenType type, String lexeme) {
        return new Token(type, lexeme, null, line, col - lexeme.length());
    }
}
