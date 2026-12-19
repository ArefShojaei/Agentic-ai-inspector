package service;

import model.*;
import java.util.*;
import java.util.stream.*;

public class NotificationService {
    private final Deque<Notification> queue = new ArrayDeque<>();

    public void enqueue(Notification n) { queue.addLast(n); }

    // Pattern matching for switch (JDK 21): the compiler guarantees no case is missing -
    // no default needed because the interface is sealed!
    public String dispatch(Notification n) {
        return switch (n) {
            case Push p  -> "[PUSH] to " + p.userId() + ": " + p.title();
            case Email e -> "[EMAIL] to " + e.address() + ": " + e.subject();
            case Sms s   -> "[SMS] to " + s.phone();
        };
    }

    // Streams: group and count - not a single for-loop
    public Map<String, Long> countByUser(List<Notification> all) {
        return all.stream()
            .collect(Collectors.groupingBy(NotificationService::userIdOf, Collectors.counting()));
    }

    public static String userIdOf(Notification n) {
        return switch (n) {
            case Push p  -> p.userId();
            case Email e -> e.userId();
            case Sms s   -> s.userId();
        };
    }

    // Optional: the war against NullPointerException (return type ONLY!)
    public Optional<Notification> next() {
        return Optional.ofNullable(queue.pollFirst());
    }

    public List<Notification> drainAll() {
        var out = new ArrayList<Notification>();
        Notification n;
        while ((n = queue.pollFirst()) != null) out.add(n);
        return out;
    }
}
