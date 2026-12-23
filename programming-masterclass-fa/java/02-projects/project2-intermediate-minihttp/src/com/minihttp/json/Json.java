package com.minihttp.json;

import java.util.ArrayList;
import java.util.List;
import java.util.Map;

/**
 * JSON دست‌ساز: serialize و parse — بدون هیچ کتابخانه‌ای.
 * پشتیبانی: Map/List/String/Number/Boolean/null (هر دو جهت).
 */
public final class Json {

    private Json() {}

    // ─────────── Serialize (Object → متن) ───────────

    public static String serialize(Object value) {
        StringBuilder sb = new StringBuilder();
        write(value, sb);
        return sb.toString();
    }

    private static void write(Object v, StringBuilder sb) {
        if (v == null)                    { sb.append("null"); }
        else if (v instanceof String s)   { writeString(s, sb); }
        else if (v instanceof Boolean b)  { sb.append(b); }
        else if (v instanceof Double d)   { sb.append(d.isNaN() || d.isInfinite() ? "null" : d); }
        else if (v instanceof Float f)    { sb.append(f.isNaN() || f.isInfinite() ? "null" : f); }
        else if (v instanceof Number n)   { sb.append(n); }
        else if (v instanceof Map<?, ?> m) {
            sb.append('{');
            boolean first = true;
            for (var e : m.entrySet()) {
                if (!first) sb.append(',');
                first = false;
                writeString(String.valueOf(e.getKey()), sb);
                sb.append(':');
                write(e.getValue(), sb);
            }
            sb.append('}');
        }
        else if (v instanceof Iterable<?> it) {
            sb.append('[');
            boolean first = true;
            for (Object o : it) {
                if (!first) sb.append(',');
                first = false;
                write(o, sb);
            }
            sb.append(']');
        }
        else {                              // fallback: toString به‌عنوان رشته
            writeString(String.valueOf(v), sb);
        }
    }

    private static void writeString(String s, StringBuilder sb) {
        sb.append('"');
        for (int i = 0; i < s.length(); i++) {
            char c = s.charAt(i);
            switch (c) {
                case '"'  -> sb.append("\\\"");
                case '\\' -> sb.append("\\\\");
                case '\n' -> sb.append("\\n");
                case '\r' -> sb.append("\\r");
                case '\t' -> sb.append("\\t");
                default -> {
                    if (c < 0x20) sb.append("\\u%04x".formatted((int) c));
                    else sb.append(c);
                }
            }
        }
        sb.append('"');
    }

    // ─────────── Parse (متن → Object) ───────────

    @SuppressWarnings("unchecked")
    public static Map<String, Object> parseObject(String json) {
        Object v = parse(json);
        if (!(v instanceof Map))
            throw new IllegalArgumentException("ریشه‌ی JSON باید شیء باشد");
        return (Map<String, Object>) v;
    }

    public static Object parse(String json) {
        Parser p = new Parser(json);
        p.skipWs();
        Object v = p.value();
        p.skipWs();
        if (!p.atEnd()) throw p.error("کاراکتر اضافه در انتها");
        return v;
    }

    static final class Parser {
        private final String src;
        private int pos;

        Parser(String src) { this.src = src; }

        boolean atEnd() { return pos >= src.length(); }
        char peek() { return src.charAt(pos); }

        void skipWs() {
            while (!atEnd() && Character.isWhitespace(peek())) pos++;
        }

        IllegalArgumentException error(String msg) {
            int line = 1, col = 1;
            for (int i = 0; i < Math.min(pos, src.length()); i++) {
                if (src.charAt(i) == '\n') { line++; col = 1; } else col++;
            }
            return new IllegalArgumentException("%s (خط %d، ستون %d)".formatted(msg, line, col));
        }

        void expect(char c) {
            if (atEnd() || peek() != c) throw error("«%c» انتظار می‌رفت".formatted(c));
            pos++;
        }

        Object value() {
            if (atEnd()) throw error("ورودی ناقص");
            return switch (peek()) {
                case '{' -> object();
                case '[' -> array();
                case '"' -> string();
                case 't' -> keyword("true", Boolean.TRUE);
                case 'f' -> keyword("false", Boolean.FALSE);
                case 'n' -> keyword("null", null);
                default  -> number();
            };
        }

        Map<String, Object> object() {
            expect('{');
            Map<String, Object> map = new java.util.LinkedHashMap<>();
            skipWs();
            if (!atEnd() && peek() == '}') { pos++; return map; }
            while (true) {
                skipWs();
                if (atEnd()) throw error("«}» بسته نشده");
                String key = string();
                skipWs();
                expect(':');
                skipWs();
                map.put(key, value());
                skipWs();
                if (atEnd()) throw error("«}» بسته نشده");
                if (peek() == ',') { pos++; continue; }
                if (peek() == '}') { pos++; return map; }
                throw error("«,» یا «}» انتظار می‌رفت");
            }
        }

        List<Object> array() {
            expect('[');
            List<Object> list = new ArrayList<>();
            skipWs();
            if (!atEnd() && peek() == ']') { pos++; return list; }
            while (true) {
                skipWs();
                if (atEnd()) throw error("«]» بسته نشده");
                list.add(value());
                skipWs();
                if (atEnd()) throw error("«]» بسته نشده");
                if (peek() == ',') { pos++; continue; }
                if (peek() == ']') { pos++; return list; }
                throw error("«,» یا «]» انتظار می‌رفت");
            }
        }

        String string() {
            expect('"');
            StringBuilder sb = new StringBuilder();
            while (!atEnd()) {
                char c = src.charAt(pos++);
                if (c == '"') return sb.toString();
                if (c == '\\') {
                    if (atEnd()) throw error("escape ناقص");
                    char e = src.charAt(pos++);
                    sb.append(switch (e) {
                        case '"' -> '"'; case '\\' -> '\\'; case '/' -> '/';
                        case 'n' -> '\n'; case 'r' -> '\r'; case 't' -> '\t';
                        case 'u' -> unicode();
                        default -> throw error("escape ناشناخته \\" + e);
                    });
                } else sb.append(c);
            }
            throw error("رشته بسته نشد");
        }

        char unicode() {
            if (pos + 4 > src.length()) throw error("\\uXXXX ناقص");
            String hex = src.substring(pos, pos + 4);
            pos += 4;
            return (char) Integer.parseInt(hex, 16);
        }

        Object keyword(String kw, Object val) {
            if (!src.startsWith(kw, pos)) throw error("کلیدواژه ناشناخته");
            pos += kw.length();
            return val;
        }

        Object number() {
            int start = pos;
            if (!atEnd() && peek() == '-') pos++;
            while (!atEnd() && (Character.isDigit(peek()) || "+-.eE".indexOf(peek()) >= 0)) pos++;
            String n = src.substring(start, pos);
            if (n.isEmpty() || n.equals("-")) throw error("عدد نامعتبر");
            return Double.parseDouble(n);
        }
    }
}
