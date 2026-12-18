// package minifw
// ---------------- Core: Container (#7) + DI (#8) ----------------
// نگهداری سرویس‌ها با کلید Class و کارخانه‌های Supplier — مثل Service Container لاراول

package minifw;

import java.util.HashMap;
import java.util.HashSet;
import java.util.Map;
import java.util.Set;
import java.util.function.Supplier;

public class Container {
    private final Map<Class<?>, Supplier<?>> factories = new HashMap<>();
    private final Map<Class<?>, Object> singletons = new HashMap<>();
    private final Set<Class<?>> singletonKeys = new HashSet<>();

    /** ثبت کارخانه (هر resolve نمونه‌ی جدید) */
    public <T> void bind(Class<T> type, Supplier<T> factory) {
        factories.put(type, factory);
    }

    /** ثبت singleton — کل عمر برنامه یک نمونه */
    public <T> void singleton(Class<T> type, Supplier<T> factory) {
        bind(type, factory);
        singletonKeys.add(type);
    }

    /** ثبت نمونه‌ی آماده */
    public <T> void instance(Class<T> type, T obj) {
        factories.put(type, () -> obj);
        singletonKeys.add(type);
        singletons.put(type, obj);
    }

    /** حل وابستگی (DI) — نمونه‌ی جدید یا singleton */
    @SuppressWarnings("unchecked")
    public <T> T resolve(Class<T> type) {
        Object cached = singletons.get(type);
        if (cached != null) return (T) cached;
        Supplier<?> factory = factories.get(type);
        if (factory == null)
            throw new IllegalStateException("سرویس ثبت نشده: " + type.getSimpleName());
        T obj = (T) factory.get();
        if (singletonKeys.contains(type)) singletons.put(type, obj);
        return obj;
    }

    public boolean has(Class<?> type) { return factories.containsKey(type); }
}
