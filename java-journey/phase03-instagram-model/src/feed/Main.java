package feed;

import model.Post;
import java.time.Instant;

public class Main {
    public static void main(String[] args) {
        var feed = new FeedService();
        long now = System.currentTimeMillis();
        feed.publish(new Post("p1", "ali", "first post", 10, now));
        feed.publish(new Post("p2", "sara", "hello world", 500, now));
        feed.publish(new Post("p3", "ali", "second post", 42, now));
        feed.publish(new Post("p4", "reza", "java is fun", 500, now)); // tie with p2

        System.out.println("Top 3:");
        feed.topPosts(3).forEach(p -> System.out.println("  " + p));
        // note: p2 and p3 have 500 likes - createdAt breaks the tie deterministically

        feed.cacheImage("img1", new byte[1024]);
        System.out.println("cache size: " + feed.cacheSize());
    }
}
