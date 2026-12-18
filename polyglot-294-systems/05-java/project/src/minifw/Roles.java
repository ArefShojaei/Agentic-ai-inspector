// ---------------- Role (#35) + Permission (#36) ----------------
// نقش‌ها و مجوزها به‌صورت enum — پایه‌ی Policy (#37) و Gate (#38)

package minifw;

import java.util.Set;

public class Roles {
    public enum Role {
        ADMIN, WRITER, READER;

        /** مجوزهای هر نقش */
        public Set<Perm> perms() {
            return switch (this) {
                case ADMIN  -> Set.of(Perm.ARTICLES_WRITE, Perm.ARTICLES_DELETE,
                                      Perm.ARTICLES_PUBLISH, Perm.COMMENTS_MODERATE,
                                      Perm.DASHBOARD_VIEW);
                case WRITER -> Set.of(Perm.ARTICLES_WRITE, Perm.ARTICLES_PUBLISH);
                case READER -> Set.of(Perm.COMMENTS_WRITE, Perm.ARTICLES_LIKE);
            };
        }

        public boolean has(Perm p) { return perms().contains(p); }
    }

    public enum Perm {
        ARTICLES_WRITE, ARTICLES_DELETE, ARTICLES_PUBLISH,
        COMMENTS_WRITE, COMMENTS_MODERATE, ARTICLES_LIKE, DASHBOARD_VIEW
    }

    private Roles() { }   // کلاس utility — نمونه‌سازی ممنوع
}
