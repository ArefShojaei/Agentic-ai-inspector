package sender;

import java.util.concurrent.*;

public class ParallelNotifier {

    // classic way: a fixed thread pool (still important to understand)
    static void classic(java.util.List<String> users) {
        try (var pool = Executors.newFixedThreadPool(8)) {
            for (String user : users) pool.submit(() -> sendPush(user));
        } // try-with-resources (JDK 21+): waits for all tasks before closing
    }

    // modern JDK 21: one VIRTUAL thread per user - 1,000,000 users? no problem.
    // with classic threads the OS would crash long before that.
    static void modern(java.util.List<String> users) {
        try (var executor = Executors.newVirtualThreadPerTaskExecutor()) {
            for (String user : users) executor.submit(() -> sendPush(user));
        }
    }

    // bounded concurrency: at most 100 sends in parallel (a rate limit on ourselves!)
    static void bounded(java.util.List<String> users) throws InterruptedException {
        var semaphore = new Semaphore(100);  // Semaphore is not AutoCloseable - manage it manually
        try (var executor = Executors.newVirtualThreadPerTaskExecutor()) {
            for (String user : users) {
                executor.submit(() -> {
                    try { semaphore.acquire(); }
                    catch (InterruptedException e) { Thread.currentThread().interrupt(); return; }
                    try { sendPush(user); }
                    finally { semaphore.release(); }
                });
            }
        }
    }

    // shared state done right: concurrent tools, not raw synchronized
    static final ConcurrentHashMap<String, Integer> sentCount = new ConcurrentHashMap<>();
    static void sendPush(String user) {
        try { Thread.sleep(20); } catch (InterruptedException e) { Thread.currentThread().interrupt(); }
        sentCount.merge(user, 1, Integer::sum);   // atomic - no race condition
    }

    public static void main(String[] args) throws Exception {
        var users = java.util.stream.IntStream.rangeClosed(1, 200)
            .mapToObj(i -> "user_" + i).toList();
        long t0 = System.currentTimeMillis();
        modern(users);
        long t1 = System.currentTimeMillis();
        System.out.println("sent to " + users.size() + " users in " + (t1 - t0) + " ms");
        System.out.println("total recorded: " + sentCount.values().stream().mapToInt(Integer::intValue).sum());
    }
}
