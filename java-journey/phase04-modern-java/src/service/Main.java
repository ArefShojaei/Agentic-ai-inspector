package service;

import model.*;
import java.util.List;

public class Main {
    public static void main(String[] args) {
        var svc = new NotificationService();
        long now = System.currentTimeMillis();
        svc.enqueue(new Push("ali",  "New follower", "sara started following you", now));
        svc.enqueue(new Email("ali", "ali@example.com", "Welcome!"));
        svc.enqueue(new Sms("sara",  "+989121234567", "Your code is 4821"));

        svc.drainAll().forEach(n -> System.out.println(svc.dispatch(n)));

        var counts = svc.countByUser(List.of(
            new Push("ali", "a", "b", now),
            new Push("ali", "c", "d", now),
            new Sms("sara", "+98", "x")));
        System.out.println("counts: " + counts);
    }
}
