// ---------------- Rate Limiter (#39) ----------------
// محدودسازی تعداد درخواست هر IP در پنجره‌ی زمانی — پاسخ 429

package minifw;

import java.util.ArrayDeque;
import java.util.Deque;
import java.util.HashMap;
import java.util.Map;

public class RateLimiter {
    private final Map<String, Deque<Long>> hits = new HashMap<>();
    private final int limit;
    private final long windowMillis;

    public RateLimiter(int limit, long windowMillis) {
        this.limit = limit;
        this.windowMillis = windowMillis;
    }

    /** اگر اجازه دارد true؛ اگر از حد گذشت false (بدون ثبت) */
    public synchronized boolean allow(String ip) {
        long now = System.currentTimeMillis();
        Deque<Long> q = hits.computeIfAbsent(ip, k -> new ArrayDeque<>());
        while (!q.isEmpty() && now - q.peekFirst() > windowMillis) q.pollFirst();  // پاک‌سازی پنجره
        if (q.size() >= limit) return false;
        q.addLast(now);
        return true;
    }
}
