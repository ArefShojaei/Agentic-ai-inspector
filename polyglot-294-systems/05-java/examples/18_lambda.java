// درس ۱۸: Lambda و Functional Interface
// اجرا: java examples/18_lambda.java
//
// Lambda = تابع بی‌نام؛ Functional Interface = اینترفیسی با فقط یک متد abstract.
// این دو پایه‌ی Middleware، Event Listener و کل سبک تابعی جاوای مدرن هستند.

import java.util.*;
import java.util.function.*;

public class Lambdas {

    // ---- تعریف Functional Interface سفارشی ----
    @FunctionalInterface                              // تضمین: فقط یک متد abstract
    interface Calculator {
        int compute(int a, int b);
        // متدهای default مجازند و شمارش نمی‌شوند
        default Calculator andThen(Calculator next) {
            return (a, b) -> next.compute(this.compute(a, b), this.compute(a, b));
        }
    }

    public static void main(String[] args) {
        // ---- سینتکس lambda ----
        Calculator add = (a, b) -> a + b;              // بدون نوع پارامتر (استنباط می‌شود)
        Calculator mul = (int a, int b) -> a * b;      // با نوع — البته اختیاری
        Calculator max = (a, b) -> {                  // بدنه‌ی چندخطی با return
            return a > b ? a : b;
        };
        System.out.println("add: " + add.compute(3, 4));
        System.out.println("mul: " + mul.compute(3, 4));
        System.out.println("max: " + max.compute(3, 4));

        // ---- چهار اینترفیس پرکاربرد جاوای استاندارد ----
        Function<String, Integer> length = String::length;          // T → R
        System.out.println("Function: طول «سلام» = " + length.apply("سلام"));

        Predicate<Integer> isEven = n -> n % 2 == 0;                // T → boolean
        System.out.println("Predicate: 10 زوج است؟ " + isEven.test(10));

        Consumer<String> printer = s -> System.out.println("  Consumer: " + s);
        printer.accept("سلام از lambda");                            // خروجی ندارد

        Supplier<Double> random = () -> Math.random();             // () → T
        System.out.println("Supplier: " + String.format("%.3f", random.get()));

        // ---- ترکیب Functionها (composition) — دقیقاً الگوی Middleware! ----
        Function<String, String> trim = String::strip;
        Function<String, String> upper = String::toUpperCase;
        Function<String, String> both = trim.andThen(upper);        // اول trim بعد upper
        System.out.println("andThen: [" + both.apply("  hello  ") + "]");

        Function<Integer, Integer> twice = x -> x * 2;
        Function<Integer, Integer> inc = x -> x + 1;
        System.out.println("compose: " + twice.compose(inc).apply(5)); // اول inc بعد twice → 12

        // BiFunction: دو ورودی
        BiFunction<Integer, Integer, Integer> power = (base, exp) -> (int) Math.pow(base, exp);
        System.out.println("BiFunction 2^10 = " + power.apply(2, 10));

        // ---- مرجع متد (Method Reference) — چهار شکل ----
        List<String> names = new ArrayList<>(List.of("سارا", "علی", "مینا"));
        names.forEach(System.out::println);                        // نمونه::متد
        names.sort(Comparator.comparing(String::length));           // کلاس::متد
        Supplier<List<String>> maker = ArrayList::new;              // کلاس::new
        System.out.println("ساخته با Supplier: " + maker.get().size() + " عنصر");

        // ---- closure: lambda متغیر بیرونی را «می‌بیند» (باید final یا مؤثراً final باشد) ----
        int threshold = 3;
        Predicate<String> isLong = s -> s.length() > threshold;
        System.out.println("closure: «جاوا» طولانی است؟ " + isLong.test("جاوا"));

        // ---- lambda به‌عنوان Listener (الگوی Event#11) ----
        Map<String, Runnable> listeners = new HashMap<>();
        listeners.put("user.registered", () -> System.out.println("  listener: ایمیل خوش‌آمد ارسال شد"));
        listeners.put("article.published", () -> System.out.println("  listener: فید RSS بروزرسانی شد"));
        listeners.get("user.registered").run();
        listeners.get("article.published").run();
    }
}
