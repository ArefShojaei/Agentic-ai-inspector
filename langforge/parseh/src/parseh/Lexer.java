package parseh;

import java.util.ArrayList;
import java.util.List;

/**
 * واژه‌کاو (Lexer) زبان پارسه.
 *
 * ورودی: رشتهٔ کد پارسه. خروجی: لیست توکن‌ها.
 *
 * تفاوت با مهر (که مفسر بود): این خروجی فقط مادهٔ خام برای تحلیل‌گر است؛
 * کامپایلر بعد از آن کد را به بایت‌کد تبدیل می‌کند.
 *
 * توکن‌ها: INT / FLOAT / STRING / IDENT / کلیدواژه‌ها / عملگرها
 */
public class Lexer {

    /** نوع توکن */
    public enum T {
        INT, FLOAT, STRING, IDENT,
        VAR, FUN, IF, ELSE, WHILE, FOR, RETURN, TRUE, FALSE, NULL,
        PRINT,
        PLUS, MINUS, STAR, SLASH, PERCENT,
        EQ, EQEQ, BANGEQ, BANG, LT, LTE, GT, GTE,
        LPAREN, RPAREN, LBRACE, RBRACE, SEMI, COMMA,
        EOF
    }

    /** یک توکن: نوع + مقدار + شماره خط */
    public record Tok(T type, Object value, int line) {
        /** متن توکن به‌صورت رشته (برای IDENT/STRING) */
        public String text() {
            return value == null ? "" : value.toString();
        }
        @Override public String toString() {
            return type + "(" + value + ")@" + line;
        }
    }

    private final String src;
    private int pos = 0;
    private int line = 1;
    private final List<Tok> out = new ArrayList<>();

    public Lexer(String src) {
        this.src = src;
    }

    public List<Tok> tokenize() {
        while (pos < src.length()) {
            char c = src.charAt(pos);
            if (c == ' ' || c == '\t' || c == '\r') { pos++; continue; }
            if (c == '\n') { line++; pos++; continue; }
            if (c == '/' && peek(1) == '/') {              // کامنت تا آخر خط
                while (pos < src.length() && src.charAt(pos) != '\n') pos++;
                continue;
            }
            if (c == '/' && peek(1) == '*') {              // کامنت بلوکی
                pos += 2;
                while (pos + 1 < src.length() && !(src.charAt(pos) == '*' && src.charAt(pos + 1) == '/')) {
                    if (src.charAt(pos) == '\n') line++;
                    pos++;
                }
                pos = Math.min(pos + 2, src.length());
                continue;
            }
            if (Character.isDigit(c)) { lexNumber(); continue; }
            if (c == '"' || c == '\'') { lexString(); continue; }
            if (Character.isLetter(c) || c == '_') { lexName(); continue; }
            if (c == '=') {
                if (peek(1) == '=') { add(T.EQEQ, "=="); pos += 2; }
                else { add(T.EQ, "="); pos++; }
                continue;
            }
            if (c == '!') {
                if (peek(1) == '=') { add(T.BANGEQ, "!="); pos += 2; }
                else { add(T.BANG, "!"); pos++; }
                continue;
            }
            if (c == '<') {
                if (peek(1) == '=') { add(T.LTE, "<="); pos += 2; }
                else { add(T.LT, "<"); pos++; }
                continue;
            }
            if (c == '>') {
                if (peek(1) == '=') { add(T.GTE, ">="); pos += 2; }
                else { add(T.GT, ">"); pos++; }
                continue;
            }
            switch (c) {
                case '+' -> { add(T.PLUS, "+"); pos++; }
                case '-' -> { add(T.MINUS, "-"); pos++; }
                case '*' -> { add(T.STAR, "*"); pos++; }
                case '/' -> { add(T.SLASH, "/"); pos++; }
                case '%' -> { add(T.PERCENT, "%"); pos++; }
                case '(' -> { add(T.LPAREN, "("); pos++; }
                case ')' -> { add(T.RPAREN, ")"); pos++; }
                case '{' -> { add(T.LBRACE, "{"); pos++; }
                case '}' -> { add(T.RBRACE, "}"); pos++; }
                case ';' -> { add(T.SEMI, ";"); pos++; }
                case ',' -> { add(T.COMMA, ","); pos++; }
                default -> throw err("کاراکتر ناشناخته: '" + c + "'");
            }
        }
        out.add(new Tok(T.EOF, null, line));
        return out;
    }

    private void lexNumber() {
        int start = pos;
        while (pos < src.length() && Character.isDigit(src.charAt(pos))) pos++;
        boolean isFloat = false;
        if (pos + 1 < src.length() && src.charAt(pos) == '.' && Character.isDigit(src.charAt(pos + 1))) {
            isFloat = true;
            pos++;                                            // نقطه
            while (pos < src.length() && Character.isDigit(src.charAt(pos))) pos++;
        }
        String text = src.substring(start, pos);
        // توجه: ternary با double/long ترویج عددی می‌گیرد و همیشه double می‌شد؛
        // برای همین if/else صریح می‌نویسیم تا نوع درست (Long/Double) حفظ شود.
        if (isFloat) add(T.FLOAT, Double.parseDouble(text));
        else add(T.INT, Long.parseLong(text));
    }

    private void lexString() {
        char quote = src.charAt(pos);
        pos++;                                                // باز کردن گیومه
        StringBuilder sb = new StringBuilder();
        while (true) {
            if (pos >= src.length()) throw err("رشته بدون بسته شدن");
            char c = src.charAt(pos);
            if (c == quote) { pos++; break; }
            if (c == '\\') {
                pos++;
                if (pos >= src.length()) throw err("اسکیپ ناقص");
                char e = src.charAt(pos++);
                sb.append(switch (e) {
                    case 'n' -> '\n';
                    case 't' -> '\t';
                    case '\\' -> '\\';
                    case '"' -> '"';
                    case '\'' -> '\'';
                    default -> e;
                });
                continue;
            }
            if (c == '\n') line++;
            sb.append(c);
            pos++;
        }
        add(T.STRING, sb.toString());
    }

    private void lexName() {
        int start = pos;
        while (pos < src.length() && (Character.isLetterOrDigit(src.charAt(pos)) || src.charAt(pos) == '_')) pos++;
        String text = src.substring(start, pos);
        switch (text) {
            case "var" -> add(T.VAR, text);
            case "fun" -> add(T.FUN, text);
            case "if" -> add(T.IF, text);
            case "else" -> add(T.ELSE, text);
            case "while" -> add(T.WHILE, text);
            case "for" -> add(T.FOR, text);
            case "return" -> add(T.RETURN, text);
            case "true" -> add(T.TRUE, text);
            case "false" -> add(T.FALSE, text);
            case "null" -> add(T.NULL, text);
            case "print" -> add(T.PRINT, text);
            default -> add(T.IDENT, text);
        }
    }

    // ----- ابزارهای کمکی -----

    private char peek(int offset) {
        int i = pos + offset;
        return i < src.length() ? src.charAt(i) : '\0';
    }

    private void add(T type, Object value) {
        out.add(new Tok(type, value, line));
    }

    private RuntimeException err(String msg) {
        return new RuntimeException("[پارسه: واژه‌کاو] خط " + line + ": " + msg);
    }
}
