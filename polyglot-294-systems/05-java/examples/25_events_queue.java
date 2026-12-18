// درس ۲۵: الگوی زمینه — Event/Listener (#11-#13) + Queue/Job (#169-#170)
// اجرا: java examples/25_events_queue.java
//
// Event Dispatcher: تولیدکننده رویداد منتشر می‌کند و نمی‌داند چه کسی گوش می‌دهد.
// Queue: کارهای سنگین (مثل ایمیل) را به‌عقب می‌اندازیم تا پاسخِ HTTP سریع برگردد.

import java.util.*;
import java.util.function.Consumer;

public class EventsQueue {

    // ---- مدل رویداد ----
    record Event(String name, Map<String, Object> payload, long time) {
        Event(String name, Map<String, Object> payload) {
            this(name, payload, System.currentTimeMillis());
        }
    }

    // ---- Event Dispatcher (#12) + Observer (#13) ----
    static class Dispatcher {
        private final Map<String, List<Consumer<Event>>> listeners = new HashMap<>();

        // ثبت شنونده برای یک نام رویداد
        void on(String name, Consumer<Event> listener) {
            listeners.computeIfAbsent(name, k -> new ArrayList<>()).add(listener);
        }

        // انتشار: همه‌ی شنونده‌های همان نام صدا زده می‌شوند
        void dispatch(Event e) {
            System.out.println("  dispatch «" + e.name() + "» payload=" + e.payload());
            for (Consumer<Event> l : listeners.getOrDefault(e.name(), List.of())) {
                l.accept(e);
            }
        }
    }

    // ---- Queue System (#169) + Job System (#170) + Retry (#174) ----
    record Job(String type, Map<String, Object> payload, int attempts, int maxAttempts) {
        Job(String type, Map<String, Object> payload, int maxAttempts) {
            this(type, payload, 0, maxAttempts);
        }
        Job nextAttempt() { return new Job(type, payload, attempts + 1, maxAttempts); }
    }

    static class Queue {
        private final ArrayDeque<Job> pending = new ArrayDeque<>();   // صف
        private final List<String> done = new ArrayList<>();
        private final List<Job> failed = new ArrayList<>();           // Failed Job Manager#175

        void push(Job job) {
            pending.addLast(job);
            System.out.println("  push job «" + job.type() + "» (max=" + job.maxAttempts() + ")");
        }

        // Worker#171: پردازش کل صف — با شبیه‌سازی خطا و retry
        void workAll(Set<String> failingTypes) {
            while (!pending.isEmpty()) {
                Job job = pending.pollFirst();
                if (failingTypes.contains(job.type()) && job.attempts() < job.maxAttempts() - 1) {
                    System.out.println("  retry «" + job.type() + "» تلاش " + (job.attempts() + 1) + " ناموفق");
                    pending.addLast(job.nextAttempt());               // دوباره به صف
                    continue;
                }
                if (failingTypes.contains(job.type())) {
                    failed.add(job);                                   // بعد از همه‌ی تلاش‌ها
                    System.out.println("  FAILED «" + job.type() + "» بعد از " + job.attempts() + " retry");
                } else {
                    done.add(job.type() + " → " + job.payload().get("to"));
                    System.out.println("  done «" + job.type() + "» → " + job.payload().get("to"));
                }
            }
        }
    }

    public static void main(String[] args) {
        Dispatcher bus = new Dispatcher();

        // ---- Observerها: کارهای جانبی هنگام ثبت‌نام/انتشار ----
        bus.on("user.registered", e ->
            System.out.println("    [listener] ایمیل خوش‌آمد به " + e.payload().get("email")));
        bus.on("user.registered", e ->
            System.out.println("    [listener] Audit#49: ثبت رویداد در تاریخچه"));
        bus.on("article.published", e ->
            System.out.println("    [listener] RSS بروزرسانی شد برای مقاله " + e.payload().get("title")));

        // ---- انتشار رویدادها ----
        bus.dispatch(new Event("user.registered", Map.of("email", "ali@example.com")));
        bus.dispatch(new Event("article.published", Map.of("title", "آموزش جاوا")));

        // ---- Queue: کار سنگین به صف می‌رود ----
        System.out.println("\nQueue:");
        Queue queue = new Queue();
        queue.push(new Job("email.welcome", Map.of("to", "ali@example.com"), 3));
        queue.push(new Job("report.generate", Map.of("to", "admin@site.com"), 2));   // این یکی خطا می‌دهد!
        queue.push(new Job("article.notify", Map.of("to", "subscribers@site.com"), 3));

        Set<String> failing = Set.of("report.generate");   // این نوع job همیشه fail شود (شبیه‌سازی)
        queue.workAll(failing);

        System.out.println("انجام‌شده‌ها: " + queue.done);
        System.out.println("ناموفق‌ها: " + queue.failed.size() + " مورد");
    }
}
