// درس ۲۳: الگوی زمینه — Auth (#21) و Role/Permission/Policy (#35-#37)
// اجرا: java examples/23_auth_roles.java
//
// Authentication = «تو کیستی؟» (login/token) — Authorization = «اجازه‌ی چه کاری داری؟»
// Policy مثل Laravel: قواعد دسترسی روی مدل (فقط نویسنده‌ی مقاله می‌تواند ویرایش کند).

import java.util.*;
import java.security.MessageDigest;

public class AuthRoles {

    // ---- Role#35: نقش‌ها به‌صورت enum ----
    enum Role {
        ADMIN, WRITER, READER;

        // Permission#36: هر نقش مجموعه مجوز دارد
        Set<Perm> perms() {
            return switch (this) {
                case ADMIN  -> Set.of(Perm.ARTICLES_WRITE, Perm.ARTICLES_DELETE,
                                      Perm.COMMENTS_MODERATE, Perm.DASHBOARD_VIEW);
                case WRITER -> Set.of(Perm.ARTICLES_WRITE);
                case READER -> Set.of();                      // خواننده فقط می‌تواند بخواند
            };
        }
    }

    enum Perm { ARTICLES_WRITE, ARTICLES_DELETE, COMMENTS_MODERATE, DASHBOARD_VIEW }

    // ---- مدل‌ها (record) ----
    record User(String name, Role role, String passwordHash, String token) { }

    record Article(long id, String title, String author) { }

    // ---- Auth#21: ثبت‌نام/ورود با هش رمز (بدون ذخیره‌ی متن خام) ----
    static class AuthService {
        private final Map<String, User> users = new HashMap<>();
        private final Map<String, User> tokens = new HashMap<>();   // token → user

        static String hash(String raw) {
            try {
                byte[] d = MessageDigest.getInstance("SHA-256").digest(raw.getBytes());
                StringBuilder sb = new StringBuilder();
                for (byte b : d) sb.append(String.format("%02x", b));
                return sb.toString();
            } catch (Exception e) { throw new RuntimeException(e); }
        }

        String register(String name, Role role, String password) {
            if (users.containsKey(name)) return "409 — نام قبلاً ثبت شده";
            users.put(name, new User(name, role, hash(password), null));
            return "201 — ثبت‌نام موفق";
        }

        String login(String name, String password) {
            User u = users.get(name);
            if (u == null || !u.passwordHash().equals(hash(password)))
                return "401 — نام کاربری یا رمز اشتباه";
            String token = UUID.randomUUID().toString().substring(0, 8);  // Token#28
            users.put(name, new User(name, u.role(), u.passwordHash(), token));
            tokens.put(token, users.get(name));
            return "200 — توکن: " + token;
        }

        Optional<User> byToken(String token) {                    // «تو کیستی؟»
            return Optional.ofNullable(tokens.get(token));
        }
    }

    // ---- Gate#38 / Policy#37: بررسی مجوز ----
    static boolean hasPerm(User u, Perm perm) {
        return u.role().perms().contains(perm);                  // Gate: مجوز کلی
    }

    static boolean canEditArticle(User u, Article a) {           // Policy: مجوز روی مدل
        return hasPerm(u, Perm.ARTICLES_WRITE)
            && (u.role() == Role.ADMIN || a.author().equals(u.name()));
    }

    public static void main(String[] args) {
        AuthService auth = new AuthService();
        System.out.println(auth.register("علی", Role.WRITER, "secret123"));
        System.out.println(auth.register("مدیر", Role.ADMIN, "admin!23"));
        System.out.println(auth.register("علی", Role.READER, "x"));     // تکراری

        System.out.println(auth.login("علی", "wrong"));                  // 401
        String ok = auth.login("علی", "secret123");
        System.out.println(ok);
        String token = ok.split("توکن: ")[1];

        User ali = auth.byToken(token).orElseThrow();
        System.out.println("کاربرِ توکن: " + ali.name() + " (" + ali.role() + ")");

        Article art = new Article(1, "آموزش جاوا", "علی");
        Article other = new Article(2, "مقاله‌ی مینا", "مینا");

        System.out.println("علی مقاله‌ی خودش را ویرایش کند؟ " + canEditArticle(ali, art));      // true
        System.out.println("علی مقاله‌ی مینا را ویرایش کند؟ " + canEditArticle(ali, other));    // false

        Optional<User> anon = auth.byToken("fake-token");
        System.out.println("توکن جعلی → " + (anon.isPresent() ? "کاربر" : "401 — ناشناس"));

        // بررسی مجوز مدیریت
        User admin = new User("مدیر", Role.ADMIN, "", null);
        System.out.println("مدیر → moderate دیدگاه: " + hasPerm(admin, Perm.COMMENTS_MODERATE));
        System.out.println("نویسنده → moderate دیدگاه: " + hasPerm(ali, Perm.COMMENTS_MODERATE));
    }
}
