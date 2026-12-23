// CsvStore.java — ذخیره/بارگذاری CSV دستی با escaping مطابق RFC 4180
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;

/** پایدارسازی CSV — بدون هیچ کتابخانه‌ای */
public class CsvStore {

    public static final String HEADER = "date,type,category,description,amount";

    /** escape یک فیلد: اگر شامل , یا " یا newline بود در "…" با تکرار quote ها */
    static String escape(String field) {
        if (field == null) return "";
        boolean needQuotes = field.contains(",") || field.contains("\"")
                || field.contains("\n") || field.contains("\r");
        String escaped = field.replace("\"", "\"\"");   // " → ""
        return needQuotes ? "\"" + escaped + "\"" : escaped;
    }

    /** unescape برعکس عمل escape */
    static String unescape(String field) {
        String f = field.strip();
        if (f.startsWith("\"") && f.endsWith("\"") && f.length() >= 2) {
            f = f.substring(1, f.length() - 1);
            return f.replace("\"\"", "\"");
        }
        return f;
    }

    /** تفکیک یک خط CSV به فیلدها (با در نظرگرفتن quote های چندبخشی) */
    static List<String> splitLine(String line) {
        List<String> out = new ArrayList<>();
        StringBuilder cur = new StringBuilder();
        boolean inQuotes = false;
        for (int i = 0; i < line.length(); i++) {
            char c = line.charAt(i);
            if (inQuotes) {
                if (c == '"') {
                    if (i + 1 < line.length() && line.charAt(i + 1) == '"') {
                        cur.append('"');   // "" داخل quote = یک "
                        i++;
                    } else {
                        inQuotes = false;
                    }
                } else {
                    cur.append(c);
                }
            } else {
                if (c == '"') inQuotes = true;
                else if (c == ',') { out.add(cur.toString()); cur.setLength(0); }
                else cur.append(c);
            }
        }
        out.add(cur.toString());
        return out;
    }

    /** ساخت رشته‌ی CSV کامل از لیست تراکنش‌ها */
    public static String toCsv(List<Transaction> txs) {
        StringBuilder sb = new StringBuilder(HEADER).append('\n');
        for (Transaction t : txs) {
            sb.append(escape(t.date().toString())).append(',')
              .append(escape(t.type().name())).append(',')
              .append(escape(t.category())).append(',')
              .append(escape(t.description())).append(',')
              .append(t.amount())
              .append('\n');
        }
        return sb.toString();
    }

    /** parse رشته‌ی CSV به لیست تراکنش — خطوط خراب skip می‌شوند با گزارش */
    public static List<Transaction> fromCsv(String csv) {
        List<Transaction> out = new ArrayList<>();
        String[] lines = csv.split("\\R");
        for (int i = 0; i < lines.length; i++) {
            String line = lines[i].strip();
            if (line.isEmpty()) continue;
            if (i == 0 && line.equalsIgnoreCase(HEADER)) continue;
            List<String> fields = splitLine(line);
            if (fields.size() != 5) {
                System.out.println("  ! خط " + (i + 1) + " نادیده گرفته شد (تعداد فیلد: " + fields.size() + ")");
                continue;
            }
            try {
                out.add(Transaction.of(unescape(fields.get(0)), unescape(fields.get(1)),
                        unescape(fields.get(2)), unescape(fields.get(3)), unescape(fields.get(4))));
            } catch (IllegalArgumentException e) {
                System.out.println("  ! خط " + (i + 1) + " نادیده گرفته شد: " + e.getMessage());
            }
        }
        return out;
    }

    /** ذخیره در فایل — try-with-resources برای بستن خودکار */
    public static void save(Path path, List<Transaction> txs) throws IOException {
        try (var w = Files.newBufferedWriter(path, StandardCharsets.UTF_8)) {
            w.write(toCsv(txs));
        }
    }

    /** بارگذاری از فایل */
    public static List<Transaction> load(Path path) throws IOException {
        try (var r = Files.newBufferedReader(path, StandardCharsets.UTF_8)) {
            return fromCsv(r.lines().collect(java.util.stream.Collectors.joining("\n")));
        }
    }
}
