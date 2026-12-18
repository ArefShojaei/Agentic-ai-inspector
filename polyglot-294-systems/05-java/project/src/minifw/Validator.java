// ---------------- Validation (#134) ----------------
// قواعد اعتبارسنجی + errors bag → پاسخ 422

package minifw;

import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.function.Predicate;
import java.util.regex.Pattern;

public class Validator {
    public record Rule(String name, Predicate<String> check, String message) { }

    private final Map<String, List<Rule>> fields = new LinkedHashMap<>();

    public Validator field(String field, Rule... rules) {
        fields.computeIfAbsent(field, k -> new ArrayList<>()).addAll(List.of(rules));
        return this;
    }

    // ---------- قواعد آماده ----------
    public static Rule required() {
        return new Rule("required", s -> s != null && !s.isBlank(), "الزامی است");
    }
    public static Rule min(int len) {
        return new Rule("min", s -> s == null || s.length() >= len, "حداقل " + len + " کاراکتر");
    }
    public static Rule max(int len) {
        return new Rule("max", s -> s == null || s.length() <= len, "حداکثر " + len + " کاراکتر");
    }
    public static Rule email() {
        Pattern p = Pattern.compile("^[\\w.+-]+@[\\w-]+\\.[\\w.]{2,}$");
        return new Rule("email", s -> s == null || p.matcher(s).matches(), "قالب ایمیل نامعتبر است");
    }
    public static Rule numeric() {
        return new Rule("numeric", s -> s == null || s.matches("\\d+"), "باید عددی باشد");
    }
    public static Rule in(List<String> allowed) {
        return new Rule("in", s -> s == null || allowed.contains(s), "مقدار مجاز نیست");
    }
    public static Rule strongPassword() {
        return new Rule("password",
            s -> s != null && s.length() >= 8 && s.matches(".*\\d.*") && s.matches(".*[a-zA-Z].*"),
            "رمز باید حداقل ۸ نویسه شامل حرف و عدد باشد");
    }

    // ---------- اجرای اعتبارسنجی ----------
    public Map<String, List<String>> validate(Map<String, String> data) {
        Map<String, List<String>> errors = new LinkedHashMap<>();
        for (var e : fields.entrySet()) {
            String value = data.get(e.getKey());
            for (Rule r : e.getValue()) {
                if (!r.check().test(value)) {
                    errors.computeIfAbsent(e.getKey(), k -> new ArrayList<>())
                          .add(r.name() + ": " + r.message());
                }
            }
        }
        return errors;
    }

    /** اگر خطا بود پاسخ 422 بساز، وگرنه null */
    public Request.Response validateOrFail(Map<String, String> data) {
        Map<String, List<String>> errors = validate(data);
        if (errors.isEmpty()) return null;
        StringBuilder sb = new StringBuilder("{\"errors\":{");
        boolean first = true;
        for (var e : errors.entrySet()) {
            if (!first) sb.append(", ");
            first = false;
            sb.append("\"").append(e.getKey()).append("\": [");
            for (int i = 0; i < e.getValue().size(); i++) {
                if (i > 0) sb.append(", ");
                sb.append("\"").append(e.getValue().get(i)).append("\"");
            }
            sb.append("]");
        }
        sb.append("}}");
        return Request.Response.unprocessable(sb.toString());
    }
}
