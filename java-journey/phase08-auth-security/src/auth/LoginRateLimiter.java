package auth;

import java.util.Deque;
import java.util.concurrent.*;

// exactly what Instagram does: N attempts per window per source
public class LoginRateLimiter {
    private final int maxAttempts;
    private final long windowMs;
    private final ConcurrentHashMap<String, Deque<Long>> attempts = new ConcurrentHashMap<>();

    public LoginRateLimiter(int maxAttempts, long windowMs) {
        this.maxAttempts = maxAttempts; this.windowMs = windowMs;
    }

    public boolean allow(String ip) {
        long now = System.currentTimeMillis();
        var deque = attempts.computeIfAbsent(ip, k -> new ConcurrentLinkedDeque<>());
        // evict attempts older than the time window
        synchronized (deque) {
            while (!deque.isEmpty() && now - deque.peekFirst() > windowMs) deque.pollFirst();
            if (deque.size() >= maxAttempts) return false;
            deque.addLast(now);
            return true;
        }
    }

    public static void main(String[] args) throws InterruptedException {
        var limiter = new LoginRateLimiter(3, 10_000);
        for (int i = 1; i <= 5; i++)
            System.out.println("attempt " + i + ": " + (limiter.allow("1.2.3.4") ? "allowed" : "BLOCKED"));
        Thread.sleep(11_000);
        System.out.println("after 11s: " + (limiter.allow("1.2.3.4") ? "allowed" : "BLOCKED"));
    }
}
