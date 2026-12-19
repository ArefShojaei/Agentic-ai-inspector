package feed;

import model.Post;
import java.util.*;
import java.util.stream.*;

public class FeedService {
    // Map grouped by author; computeIfAbsent = "create if missing, then add" in one line
    private final Map<String, List<Post>> postsByUser = new HashMap<>();

    // TreeSet: trending is ALWAYS sorted by likes, ties broken by creation time
    private final NavigableSet<Post> trending = new TreeSet<>(
        Comparator.comparing(Post::likeCount).reversed()
            .thenComparing(Post::createdAt)
    );

    // LRU cache in 5 lines: exactly what a feed/image cache wants
    private final Map<String, byte[]> imageCache = new LinkedHashMap<>(16, 0.75f, true) {
        @Override protected boolean removeEldestEntry(Map.Entry<String, byte[]> eldest) {
            return size() > 100;  // more than 100 images cached? drop the oldest
        }
    };

    public void publish(Post post) {
        postsByUser.computeIfAbsent(post.author(), k -> new ArrayList<>()).add(post);
        trending.add(post);
    }

    public List<Post> topPosts(int n) {
        return trending.stream().limit(n).toList();
    }

    public List<Post> postsOf(String author) {
        return postsByUser.getOrDefault(author, List.of());  // unmodifiable empty list
    }

    public void cacheImage(String key, byte[] data) { imageCache.put(key, data); }
    public byte[] getImage(String key) { return imageCache.get(key); }
    public int cacheSize() { return imageCache.size(); }
}
