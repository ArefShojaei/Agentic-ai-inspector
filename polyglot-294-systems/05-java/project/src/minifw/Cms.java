// ---------------- CMS Models: Article (#57) + Slug (#72) + Comment (#60) + Like (#61) ----------------
// مدل‌های محتوا با record + وضعیت Draft/Publish (#69/#70) و Moderation (#66)

package minifw;

import java.util.Set;

public class Cms {
    private Cms() { }

    /** وضعیت انتشار مقاله */
    public enum Status { DRAFT, PUBLISHED, ARCHIVED }

    /** Article (#57) + Draft/Publish (#69/#70) + Soft Delete (#147) */
    public record Article(long id, String title, String slug, String body,
                          String authorEmail, Status status, boolean deleted) implements Repository.Model<Article> {
        @Override public Article withId(long newId) { return new Article(newId, title, slug, body, authorEmail, status, deleted); }
        @Override public boolean isSoftDeleted()    { return deleted; }
        @Override public Article restored()         { return new Article(id, title, slug, body, authorEmail, status, false); }
        Article asDeleted()                          { return new Article(id, title, slug, body, authorEmail, status, true); }
        Article published()                          { return new Article(id, title, slug, body, authorEmail, Status.PUBLISHED, deleted); }
        Article withTitle(String t, String s)        { return new Article(id, t, s, body, authorEmail, status, deleted); }
    }

    /** Comment (#60) + Moderation (#66) */
    public enum CommentStatus { PENDING, APPROVED, REJECTED }

    public record Comment(long id, long articleId, String authorEmail, String text,
                          CommentStatus status, boolean deleted) implements Repository.Model<Comment> {
        @Override public Comment withId(long newId) { return new Comment(newId, articleId, authorEmail, text, status, deleted); }
        @Override public boolean isSoftDeleted()    { return deleted; }
        @Override public Comment restored()         { return new Comment(id, articleId, authorEmail, text, status, false); }
        Comment asDeleted()                          { return new Comment(id, articleId, authorEmail, text, status, true); }
        Comment moderated(CommentStatus s)            { return new Comment(id, articleId, authorEmail, text, s, deleted); }
    }

    /** Like (#61) — رکورد یکتای (articleId, userEmail) */
    public record Like(long id, long articleId, String userEmail) implements Repository.Model<Like> {
        @Override public Like withId(long newId) { return new Like(newId, articleId, userEmail); }
        @Override public boolean isSoftDeleted() { return false; }
        @Override public Like restored()         { return this; }
    }

    /** Slug Manager (#72): «آموزش جاوا ۲۱!» → «آموزش-جاوا-۲۱» */
    public static String slugify(String text) {
        String s = text.trim()
                       .replaceAll("[\\s\\u200c]+", "-")          // فاصله و نیم‌فاصله → خط تیره
                       .replaceAll("[!?،:؛«»\"'\\\\/,.]", "")      // علائم نگارشی حذف
                       .toLowerCase();
        while (s.contains("--")) s = s.replace("--", "-");
        return s.startsWith("-") ? s.substring(1) : s;
    }

    /** کلید یکتا برای جلوگیری از لایک تکراری (Idempotency#185) */
    public static String likeKey(long articleId, String email) {
        return articleId + ":" + email;
    }

    /** یک مقاله فقط با نویسنده‌های مجاز قابل انتشار است — Policy ساده */
    public static boolean publishableBy(Roles.Role role) {
        return Set.of(Roles.Role.ADMIN, Roles.Role.WRITER).contains(role);
    }
}
