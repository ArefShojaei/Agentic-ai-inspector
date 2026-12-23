// JsonStore.java — JSON serializer و parser کاملاً دستی (بدون کتابخانه!)
// هدف آموزشی: فهم عمیق فرمت JSON و تمرین recursive descent parsing
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

public class JsonStore {

    // ═══════════ بخش ۱: Serialize (Object → متن JSON) ═══════════

    /** escape کاراکترهای خاص JSON در رشته */
    static String escapeString(String s) {
        StringBuilder sb = new StringBuilder();
        for (int i = 0; i < s.length(); i++) {
            char c = s.charAt(i);
            switch (c) {
                case '"'  -> sb.append("\\\"");
                case '\\' -> sb.append("\\\\");
                case '\n' -> sb.append("\\n");
                case '\r' -> sb.append("\\r");
                case '\t' -> sb.append("\\t");
                default -> {
                    if (c < 0x20) sb.append("\\u%04x".formatted((int) c)); // کنترل‌ها
                    else sb.append(c);
                }
            }
        }
        return sb.toString();
    }

    /** ساخت JSON خوانا (pretty) از لیست تراکنش‌ها */
    public static String toJson(List<Transaction> txs) {
        StringBuilder sb = new StringBuilder("[\n");
        for (int i = 0; i < txs.size(); i++) {
            Transaction t = txs.get(i);
            sb.append("  {\n");
            sb.append("    \"date\": \"").append(escapeString(t.date().toString())).append("\",\n");
            sb.append("    \"type\": \"").append(escapeString(t.type().name())).append("\",\n");
            sb.append("    \"category\": \"").append(escapeString(t.category())).append("\",\n");
            sb.append("    \"description\": \"").append(escapeString(t.description())).append("\",\n");
            sb.append("    \"amount\": ").append(t.amount()).append('\n');
            sb.append("  }").append(i < txs.size() - 1 ? "," : "").append('\n');
        }
        sb.append("]");
        return sb.toString();
    }

    // ═══════════ بخش ۲: Parser (متن JSON → Object) ═══════════

    /** مقدار عمومی JSON: String | Double | Boolean | List<Object> | Map<String,Object> | null */
    public static Object parse(String json) {
        Parser p = new Parser(json);
        p.skipWs();
        Object v = p.parseValue();
        p.skipWs();
        if (!p.atEnd())
            throw p.error("کاراکتر اضافه بعد از مقدار JSON");
        return v;
    }

    /** JSON لیست تراکنش → List<Transaction> */
    @SuppressWarnings("unchecked")
    public static List<Transaction> fromJson(String json) {
        Object root = parse(json);
        if (!(root instanceof List<?> arr))
            throw new IllegalArgumentException("ریشه‌ی JSON باید آرایه باشد");
        List<Transaction> out = new ArrayList<>();
        for (Object o : arr) {
            if (!(o instanceof Map<?, ?> m))
                throw new IllegalArgumentException("هر عضو آرایه باید شیء باشد");
            Map<String, Object> obj = (Map<String, Object>) m;
            out.add(new Transaction(
                    LocalDate.parse((String) obj.get("date")),
                    TxType.of((String) obj.get("type")),
                    (String) obj.get("category"),
                    (String) obj.get("description"),
                    ((Number) obj.get("amount")).doubleValue()));
        }
        return out;
    }

    /** ذخیره در فایل */
    public static void save(Path path, List<Transaction> txs) throws IOException {
        try (var w = Files.newBufferedWriter(path, StandardCharsets.UTF_8)) {
            w.write(toJson(txs));
        }
    }

    /** بارگذاری از فایل */
    public static List<Transaction> load(Path path) throws IOException {
        return fromJson(Files.readString(path, StandardCharsets.UTF_8));
    }

    // ═══════════ Recursive-descent parser داخلی ═══════════

    static final class Parser {
        private final String src;
        private int pos = 0;

        Parser(String src) { this.src = src; }

        boolean atEnd() { return pos >= src.length(); }
        char peek() { return src.charAt(pos); }

        void skipWs() {
            while (!atEnd() && Character.isWhitespace(peek())) pos++;
        }

        IllegalArgumentException error(String msg) {
            // محاسبه‌ی خط/ستون برای پیام خطای مفید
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

        Object parseValue() {
            if (atEnd()) throw error("ورودی ناقص");
            return switch (peek()) {
                case '{'   -> parseObject();
                case '['   -> parseArray();
                case '"'   -> parseString();
                case 't'   -> parseKeyword("true", Boolean.TRUE);
                case 'f'   -> parseKeyword("false", Boolean.FALSE);
                case 'n'   -> parseKeyword("null", null);
                default    -> parseNumber();
            };
        }

        Map<String, Object> parseObject() {
            expect('{');
            Map<String, Object> map = new LinkedHashMap<>();   // ترتیب کلیدها حفظ می‌شود
            skipWs();
            if (!atEnd() && peek() == '}') { pos++; return map; }
            while (true) {
                skipWs();
                if (atEnd()) throw error("«}» بسته نشده");
                String key = parseString();
                skipWs();
                expect(':');
                skipWs();
                map.put(key, parseValue());
                skipWs();
                if (atEnd()) throw error("«}» بسته نشده");
                if (peek() == ',') { pos++; continue; }
                if (peek() == '}') { pos++; return map; }
                throw error("«,» یا «}» انتظار می‌رفت");
            }
        }

        List<Object> parseArray() {
            expect('[');
            List<Object> list = new ArrayList<>();
            skipWs();
            if (!atEnd() && peek() == ']') { pos++; return list; }
            while (true) {
                skipWs();
                if (atEnd()) throw error("«]» بسته نشده");
                list.add(parseValue());
                skipWs();
                if (atEnd()) throw error("«]» بسته نشده");
                if (peek() == ',') { pos++; continue; }
                if (peek() == ']') { pos++; return list; }
                throw error("«,» یا «]» انتظار می‌رفت");
            }
        }

        String parseString() {
            expect('"');
            StringBuilder sb = new StringBuilder();
            while (!atEnd()) {
                char c = src.charAt(pos++);
                if (c == '"') return sb.toString();
                if (c == '\\') {                 // escape sequence
                    if (atEnd()) throw error("escape ناقص");
                    char e = src.charAt(pos++);
                    sb.append(switch (e) {
                        case '"'  -> '"';
                        case '\\' -> '\\';
                        case '/'  -> '/';
                        case 'n'  -> '\n';
                        case 'r'  -> '\r';
                        case 't'  -> '\t';
                        case 'b'  -> '\b';
                        case 'f'  -> '\f';
                        case 'u'  -> parseUnicodeEscape();
                        default -> throw error("escape ناشناخته: \\" + e);
                    });
                } else {
                    sb.append(c);
                }
            }
            throw error("رشته بسته نشد");
        }

        char parseUnicodeEscape() {
            if (pos + 4 > src.length()) throw error("\\uXXXX ناقص");
            String hex = src.substring(pos, pos + 4);
            pos += 4;
            try {
                return (char) Integer.parseInt(hex, 16);
            } catch (NumberFormatException e) {
                throw error("\\u نامعتبر: " + hex);
            }
        }

        Object parseKeyword(String kw, Object value) {
            if (pos + kw.length() > src.length()) throw error("کلیدواژه ناقص");
            if (!src.startsWith(kw, pos)) throw error("کلیدواژه ناشناخته");
            pos += kw.length();
            return value;
        }

        Double parseNumber() {
            int start = pos;
            if (!atEnd() && peek() == '-') pos++;
            while (!atEnd() && (Character.isDigit(peek()) || "+-.eE".indexOf(peek()) >= 0)) pos++;
            String num = src.substring(start, pos);
            if (num.isEmpty() || num.equals("-")) throw error("عدد نامعتبر");
            try {
                return Double.parseDouble(num);
            } catch (NumberFormatException e) {
                throw error("عدد نامعتبر: " + num);
            }
        }
    }
}
