// درس ۲۰: الگوی زمینه — Service Container (#7) + Dependency Injection (#8)
// اجرا: java examples/20_container.java
//
// فایل زمینه:  $container->bind(UserRepository::class, MySQLUserRepository::class);
// جاوا:      Container با Map<Class<?>, Supplier<?>> — bind با Class<T> کلید می‌شود.

import java.util.*;
import java.util.function.Supplier;

public class Container {

    // ---- قرارداد سرویس‌ها ----
    interface Notifier { String send(String message); }

    static class EmailNotifier implements Notifier {
        @Override public String send(String message) { return "ایمیل: " + message; }
    }

    static class SmsNotifier implements Notifier {
        @Override public String send(String message) { return "پیامک: " + message; }
    }

    // سرویسی که وابستگی دارد → با Constructor Inject می‌شود (DI#8)
    static class UserService {
        private final Notifier notifier;                       // وابستگی تزریق‌شده
        UserService(Notifier notifier) { this.notifier = notifier; }
        String register(String name) {
            return "ثبت‌نام " + name + " → " + notifier.send("خوش آمدی " + name);
        }
    }

    // ---- خود Container ----
    static class ServiceContainer {
        // کلید: شیء Class (توضیح معنایی) — مقدار: کارخانه‌ی ساخت
        private final Map<Class<?>, Supplier<?>> factories = new HashMap<>();
        private final Map<Class<?>, Object> singletons = new HashMap<>();
        private final Set<Class<?>> singletonKeys = new HashSet<>();

        // bind: هر بار resolve → نمونه‌ی جدید (transient)
        public <T> void bind(Class<T> type, Supplier<T> factory) {
            factories.put(type, factory);
        }

        // singleton: فقط یک نمونه در کل عمر برنامه
        public <T> void singleton(Class<T> type, Supplier<T> factory) {
            bind(type, factory);
            singletonKeys.add(type);
        }

        // instance: ثبت نمونه‌ی آماده
        public <T> void instance(Class<T> type, T obj) {
            factories.put(type, () -> obj);
            singletonKeys.add(type);
            singletons.put(type, obj);
        }

        @SuppressWarnings("unchecked")
        public <T> T resolve(Class<T> type) {
            if (singletons.containsKey(type)) return (T) singletons.get(type);
            Supplier<?> factory = factories.get(type);
            if (factory == null)
                throw new IllegalStateException("سرویس ثبت نشده: " + type.getSimpleName());
            T obj = (T) factory.get();
            if (singletonKeys.contains(type)) singletons.put(type, obj);   // کش شود
            return obj;
        }

        // fluent: ساخت خودکار با تابعی که خودش resolve می‌کند
        public <T> T make(Class<T> type) { return resolve(type); }
    }

    public static void main(String[] args) {
        ServiceContainer c = new ServiceContainer();

        // bind اینترفیس → پیاده‌سازی (مثل فایل زمینه)
        c.bind(Notifier.class, EmailNotifier::new);
        // وابستگی UserService با resolve داخل خود container حل می‌شود
        c.singleton(UserService.class, () -> new UserService(c.resolve(Notifier.class)));

        UserService svc1 = c.resolve(UserService.class);
        UserService svc2 = c.resolve(UserService.class);
        System.out.println(svc1.register("علی"));
        System.out.println(svc2.register("مینا"));
        System.out.println("singleton؟ " + (svc1 == svc2));           // true — یک نمونه است

        // عوض کردن پیاده‌سازی فقط با یک bind جدید (اینجا در نمونه‌ی دومی از container)
        ServiceContainer c2 = new ServiceContainer();
        c2.bind(Notifier.class, SmsNotifier::new);                   // حالا SMS!
        c2.singleton(UserService.class, () -> new UserService(c2.resolve(Notifier.class)));
        System.out.println(c2.resolve(UserService.class).register("سارا"));

        // resolve سرویس ثبت‌نشده → خطا
        try {
            c.resolve(String.class);
        } catch (IllegalStateException e) {
            System.out.println("خطای container: " + e.getMessage());
        }
    }
}
