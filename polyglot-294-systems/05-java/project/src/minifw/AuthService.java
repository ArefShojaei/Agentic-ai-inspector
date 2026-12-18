// ---------------- Auth (#21-#25) + Token (#28) + Policy (#37) + Gate (#38) ----------------
// ثبت‌نام/ورود/خروج با هش SHA-256 و توکن — و لایه‌ی مجوزدهی

package minifw;

import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.HashMap;
import java.util.Map;
import java.util.Optional;
import java.util.UUID;

public class AuthService {
    /** مدل کاربر (record) */
    public record User(String name, String email, Roles.Role role, String passwordHash, String token) { }

    private final Map<String, User> usersByEmail = new HashMap<>();  // email → user
    private final Map<String, User> byToken = new HashMap<>();       // token → user
    private final Logger logger;
    private boolean twoFactorRequired = false;                       // Two-Factor#31 (شبیه‌سازی)

    public AuthService(Logger logger) { this.logger = logger; }

    public static String sha256(String raw) {
        try {
            byte[] d = MessageDigest.getInstance("SHA-256").digest(raw.getBytes(StandardCharsets.UTF_8));
            StringBuilder sb = new StringBuilder();
            for (byte b : d) sb.append(String.format("%02x", b));
            return sb.toString();
        } catch (Exception e) {
            throw new RuntimeException(e);
        }
    }

    // ---------- Registration (#24) ----------
    public String register(String email, String name, String password, Roles.Role role) {
        if (usersByEmail.containsKey(email)) return "409";
        String token = null;
        User u = new User(name, email, role, sha256(password), token);
        usersByEmail.put(email, u);
        logger.audit("user.registered", name + " <" + email + "> نقش=" + role);
        return "201";
    }

    // ---------- Role Management (#51) ----------
    public boolean assignRole(String email, Roles.Role role) {
        User u = usersByEmail.get(email);
        if (u == null) return false;
        User promoted = new User(u.name(), u.email(), role, u.passwordHash(), u.token());
        usersByEmail.put(email, promoted);
        if (u.token() != null) byToken.put(u.token(), promoted);
        logger.audit("user.roleAssigned", promoted.name() + " → " + role);
        return true;
    }

    // ---------- Login (#23) ----------
    public Optional<String> login(String email, String password) {
        User u = usersByEmail.get(email);
        if (u == null || !u.passwordHash().equals(sha256(password))) return Optional.empty();
        String token = "tk_" + UUID.randomUUID().toString().substring(0, 12);   // Token#28
        User withToken = new User(u.name(), u.email(), u.role(), u.passwordHash(), token);
        usersByEmail.put(email, withToken);
        byToken.put(token, withToken);
        logger.audit("user.login", u.name() + " وارد شد" + (twoFactorRequired ? " (۲FA: پیامک ارسال شد)" : ""));
        return Optional.of(token);
    }

    // ---------- Logout (#25) ----------
    public boolean logout(String token) {
        User u = byToken.remove(token);
        if (u == null) return false;
        usersByEmail.put(u.email(), new User(u.name(), u.email(), u.role(), u.passwordHash(), null));
        logger.audit("user.logout", u.name() + " خارج شد");
        return true;
    }

    // ---------- Authentication: «تو کیستی؟» ----------
    public Optional<User> user(String token) {
        return Optional.ofNullable(byToken.get(token));
    }

    // ---------- Gate (#38): مجوز کلی ----------
    public boolean can(User u, Roles.Perm perm) {
        return u != null && u.role().has(perm);
    }

    // ---------- Policy (#37): مجوز روی مدل مقاله ----------
    /** فقط نویسنده‌ی مقاله یا مدیر می‌تواند ویرایش/حذف کند */
    public boolean canEditArticle(User u, String authorEmail) {
        return can(u, Roles.Perm.ARTICLES_WRITE)
            && (u.role() == Roles.Role.ADMIN || u.email().equals(authorEmail));
    }

    public Map<String, User> all() { return usersByEmail; }
}
