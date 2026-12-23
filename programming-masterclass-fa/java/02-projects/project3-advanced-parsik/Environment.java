// Environment.java — محیط متغیرها: زنجیره‌ی scope ها (closure همین‌جاست)
import java.util.HashMap;
import java.util.Map;

/**
 * Environment: جدول متغیرهای یک scope + اشاره به scope والد.
 * closure یعنی تابع، Environment تعریف خودش را «به همراه» می‌برد.
 */
class Environment {

    private final Map<String, Object> values = new HashMap<>();
    private final Environment parent;      // null یعنی scope جهانی

    Environment() { this.parent = null; }                    // global
    Environment(Environment parent) { this.parent = parent; }

    // ── خواندن: خودمان، وگرنه والد، وگرنه خطا ──
    Object get(String name, int line) {
        if (values.containsKey(name)) return values.get(name);
        if (parent != null) return parent.get(name, line);
        throw new ParsikRuntimeError(line, "متغیر تعریف‌نشده: «" + name + "»");
    }

    // ── تعریف: همیشه در scope جاری ──
    void define(String name, Object value) {
        values.put(name, value);
    }

    // ── انتساب: نزدیک‌ترین scope که نام دارد ──
    void assign(String name, Object value, int line) {
        if (values.containsKey(name)) { values.put(name, value); return; }
        if (parent != null) { parent.assign(name, value, line); return; }
        throw new ParsikRuntimeError(line, "انتساب به متغیر تعریف‌نشده: «" + name + "»");
    }

    /** برای super: environment والدِ متد (کلاس والد را در آن گذاشته‌ایم) */
    Environment parent() { return parent; }
}
