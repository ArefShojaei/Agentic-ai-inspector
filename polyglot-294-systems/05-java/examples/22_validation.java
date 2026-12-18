// درس ۲۲: الگوی زمینه — Data Validation (#134)
// اجرا: java examples/22_validation.java
//
// اعتبارسنجی مثل Laravel: Validator با قواعد (required, min, email, ...)
// و «کیف خطاها» (errors bag) — پاسخ 422 در پروژه از همین‌جا می‌آید.

import java.util.*;
import java.util.regex.Pattern;

public class Validation {

    // ---- قاعده: یک Predicate با پیام خطا ----
    record Rule(String name, java.util.function.Predicate<String> check, String message) { }

    static class Validator {
        private final Map<String, List<Rule>> rulesByField = new LinkedHashMap<>();

        // ثبت قواعد یک فیلد: field("email", required(), email())
        Validator field(String field, Rule... rules) {
            rulesByField.computeIfAbsent(field, k -> new ArrayList<>()).addAll(List.of(rules));
            return this;
        }

        // ---- کارخانه‌های قاعده (fluent) ----
        static Rule required() { return new Rule("required",
            s -> s != null && !s.isBlank(), "این فیلد الزامی است"); }
        static Rule min(int len) { return new Rule("min",
            s -> s == null || s.length() >= len, "حداقل " + len + " کاراکتر"); }
        static Rule max(int len) { return new Rule("max",
            s -> s == null || s.length() <= len, "حداکثر " + len + " کاراکتر"); }
        static Rule email() {
            Pattern p = Pattern.compile("^[\\w.+-]+@[\\w-]+\\.[\\w.]+$");
            return new Rule("email", s -> s == null || p.matcher(s).matches(), "قالب ایمیل نامعتبر است");
        }
        static Rule numeric() { return new Rule("numeric",
            s -> s == null || s.matches("\\d+"), "باید عددی باشد"); }

        // ---- اعتبارسنجی داده: خروجی = کیف خطاها ----
        Map<String, List<String>> validate(Map<String, String> data) {
            Map<String, List<String>> errors = new LinkedHashMap<>();
            for (var entry : rulesByField.entrySet()) {
                String field = entry.getKey();
                String value = data.get(field);
                for (Rule rule : entry.getValue()) {
                    if (!rule.check().test(value)) {
                        errors.computeIfAbsent(field, k -> new ArrayList<>())
                              .add("[" + rule.name() + "] " + rule.message());
                    }
                }
            }
            return errors;
        }
    }

    // خروجی 422 به سبک HTTP
    static String httpResult(Map<String, List<String>> errors) {
        if (errors.isEmpty()) return "200 OK — داده معتبر است";
        StringBuilder sb = new StringBuilder("422 Unprocessable — خطاهای اعتبارسنجی:\n");
        errors.forEach((field, list) -> {
            sb.append("  ").append(field).append(":\n");
            list.forEach(err -> sb.append("    - ").append(err).append("\n"));
        });
        return sb.toString();
    }

    public static void main(String[] args) {
        Validator v = new Validator().field("name", Validator.required(), Validator.min(3), Validator.max(50))
                                    .field("email", Validator.required(), Validator.email())
                                    .field("age", Validator.numeric());

        // حالت ۱: داده‌ی نامعتبر
        Map<String, String> bad = new HashMap<>();
        bad.put("name", "ع");
        bad.put("email", "not-an-email");
        // age اصلاً ارسال نشده
        System.out.println(httpResult(v.validate(bad)));

        // حالت ۲: داده‌ی معتبر
        Map<String, String> good = Map.of("name", "علی رضایی", "email", "ali@example.com", "age", "30");
        System.out.println(httpResult(v.validate(good)));
    }
}
