// درس ۲۴: الگوی زمینه — Generic Repository (#128) + Soft Delete (#147)
// اجرا: java examples/24_repository.java
//
// Repository = لایه‌ی داده‌ی یکنواخت: کدِ بیزینس با «قرارداد» کار می‌کند نه با دیتابیس.
// Generic بودنش یعنی یک بار می‌نویسید برای همه‌ی مدل‌ها استفاده می‌کنید.

import java.util.*;
import java.util.concurrent.atomic.AtomicLong;
import java.util.stream.Collectors;

public class Repository {

    // ---- قرارداد پایه‌ی مدل‌ها (self-type: E جایگزین خودِ کلاس مدل می‌شود) ----
    interface Entity<E extends Entity<E>> {
        long id();
        E withId(long newId);
        boolean isSoftDeleted();
        E restored();                       // نسخه‌ی بدون علامت حذف (Restore#145)
    }

    record Article(long id, String title, boolean deleted) implements Entity<Article> {
        @Override public Article withId(long newId) { return new Article(newId, title, deleted); }
        @Override public boolean isSoftDeleted()    { return deleted; }
        @Override public Article restored()          { return new Article(id, title, false); }
        Article softDelete()                          { return new Article(id, title, true); }  // SoftDelete#147
        @Override public String toString()            { return "Article#%d(%s%s)".formatted(id, title, deleted ? ", حذف‌شده" : ""); }
    }

    record Comment(long id, String text, boolean deleted) implements Entity<Comment> {
        @Override public Comment withId(long newId) { return new Comment(newId, text, deleted); }
        @Override public boolean isSoftDeleted()    { return deleted; }
        @Override public Comment restored()          { return new Comment(id, text, false); }
        Comment softDelete()                          { return new Comment(id, text, true); }
        @Override public String toString()            { return "Comment#%d(%s)".formatted(id, text); }
    }

    // ---- In-Memory Generic Repository (#128) ----
    static class InMemoryRepository<E extends Entity<E>> {
        private final Map<Long, E> rows = new LinkedHashMap<>();   // id → entity
        private final AtomicLong seq = new AtomicLong(0);
        private final java.util.function.UnaryOperator<E> softDeleter;   // نحوه‌ی حذف نرم هر مدل

        InMemoryRepository(java.util.function.UnaryOperator<E> softDeleter) {
            this.softDeleter = softDeleter;
        }

        // CRUD
        E save(E e) {
            long id = seq.incrementAndGet();
            E withId = e.withId(id);
            rows.put(id, withId);
            return withId;
        }

        // فقط رکوردهای حذف‌نشده (حذف نرم = فیلتر)
        Optional<E> find(long id) {
            return Optional.ofNullable(rows.get(id))
                           .filter(e -> !e.isSoftDeleted());
        }

        List<E> all() {
            return rows.values().stream()
                       .filter(e -> !e.isSoftDeleted())
                       .collect(Collectors.toList());
        }

        // Soft Delete#147: رکورد حذف نمی‌شود، فقط علامت می‌خورد
        boolean delete(long id) {
            E e = rows.get(id);
            if (e == null || e.isSoftDeleted()) return false;
            rows.put(id, softDeleter.apply(e));
            return true;
        }

        // بازگردانی رکورد حذف‌شده (Restore#145)
        boolean restore(long id) {
            E e = rows.get(id);
            if (e == null || !e.isSoftDeleted()) return false;
            rows.put(id, e.restored());
            return true;
        }
    }

    public static void main(String[] args) {
        // یک repository برای مقالات، یکی برای دیدگاه‌ها — همان کد، مدل متفاوت
        var articles = new InMemoryRepository<Article>(Article::softDelete);
        var comments = new InMemoryRepository<Comment>(Comment::softDelete);

        Article a1 = articles.save(new Article(0, "آموزش جاوا", false));
        Article a2 = articles.save(new Article(0, "آموزش Go", false));
        comments.save(new Comment(0, "عالی بود", false));
        System.out.println("همه: " + articles.all());

        // soft delete
        System.out.println("حذف #2: " + articles.delete(a2.id()));
        System.out.println("بعد از حذف، همه: " + articles.all());
        System.out.println("find(2): " + articles.find(a2.id()).isPresent());   // false

        // restore — رکورد برگشت!
        System.out.println("بازگردانی #2: " + articles.restore(a2.id()));
        System.out.println("بعد از restore: " + articles.all());

        // Optional مثل پروژه‌ی واقعی: 404 یا نمایش
        System.out.println("find(1): " + articles.find(a1.id())
            .map(a -> "پیدا شد " + a)
            .orElse("404 — پیدا نشد"));

        System.out.println("comments: " + comments.all());
    }
}
