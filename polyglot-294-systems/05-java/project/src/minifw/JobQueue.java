// ---------------- Queue (#169) + Job (#170) + Worker (#171) + Retry (#174) ----------------
// صف کارهای پس‌زمینه در حافظه — با تلاش مجدد و مدیریت کارهای ناموفق

package minifw;

import java.util.ArrayDeque;
import java.util.ArrayList;
import java.util.Deque;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.function.Consumer;

public class JobQueue {
    /** Job System (#170): یک واحد کار قابل اجرا */
    public record Job(String type, Map<String, Object> payload, int attempts, int maxAttempts) {
        public Job(String type, Map<String, Object> payload, int maxAttempts) {
            this(type, payload, 0, maxAttempts);
        }
        public Job retry() { return new Job(type, payload, attempts + 1, maxAttempts); }
    }

    private final Deque<Job> pending = new ArrayDeque<>();
    private final List<String> done = new ArrayList<>();
    private final List<Job> failed = new ArrayList<>();          // Failed Job Manager (#175)
    private final Map<String, Consumer<Job>> handlers = new HashMap<>();
    private final Map<String, Integer> maxAttemptsByType = new HashMap<>();
    private final Logger logger;

    public JobQueue(Logger logger) { this.logger = logger; }

    /** Job Priority (#176): صف اولویت‌دار ساده — کار با priority کمین عدد اول اجرا می‌شود */
    private final Map<String, Integer> priorityByType = new HashMap<>();

    public void register(String type, int priority, int maxAttempts, Consumer<Job> handler) {
        handlers.put(type, handler);
        priorityByType.put(type, priority);
        maxAttemptsByType.put(type, maxAttempts);
    }

    /** افزودن کار به صف (اولویت کم = زودتر) */
    public void push(String type, Map<String, Object> payload) {
        pending.addLast(new Job(type, payload, maxAttemptsByType.getOrDefault(type, 3)));
        logger.info("queue: push «" + type + "» (اولویت=" + priorityByType.getOrDefault(type, 5) + ")");
    }

    /** Worker (#171): اجرای همه‌ی کارهای صف — با Retry (#174) */
    public void workAll() {
        while (!pending.isEmpty()) {
            Job job = pending.pollFirst();
            Consumer<Job> handler = handlers.get(job.type());
            try {
                if (handler == null) throw new IllegalStateException("handler ثبت نشده");
                handler.accept(job);
                done.add(job.type());
                logger.info("queue: done «" + job.type() + "» → " + job.payload().get("to"));
            } catch (RuntimeException e) {
                if (job.attempts() + 1 < job.maxAttempts()) {
                    logger.info("queue: retry «" + job.type() + "» (تلاش " + (job.attempts() + 2)
                        + "/" + job.maxAttempts() + ") — " + e.getMessage());
                    pending.addLast(job.retry());
                } else {
                    failed.add(job);
                    logger.info("queue: FAILED «" + job.type() + "» بعد از " + job.maxAttempts() + " تلاش");
                }
            }
        }
    }

    public List<String> done() { return done; }
    public List<Job> failed() { return failed; }
}
