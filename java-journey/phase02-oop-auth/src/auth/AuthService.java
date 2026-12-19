package auth;

import model.User;
import security.PasswordHasher;
import java.util.HashMap;
import java.util.Map;

public class AuthService {
    private final Map<String, User> users = new HashMap<>();

    public boolean register(String username, String password) {
        if (users.containsKey(username)) return false;
        try {
            byte[] salt = PasswordHasher.newSalt();
            String hash = PasswordHasher.hash(password, salt);
            users.put(username, new User(username, hash, salt));
            return true;
        } catch (Exception e) {
            return false;
        }
    }

    // returns a LoginResult instead of a boolean - like real Instagram messages
    public LoginResult login(String username, String password) {
        User user = users.get(username);
        if (user == null) return new WrongPassword(0);
        if (user.isLocked()) return new AccountLocked(15);
        try {
            if (PasswordHasher.verify(password, user.getSalt(), user.getPasswordHash())) {
                user.resetAttempts();
                return new Success("session-token-for-" + username); // replaced by real JWT in phase 8
            }
        } catch (Exception e) {
            return new WrongPassword(0);
        }
        user.recordFailedAttempt();
        int remaining = Math.max(0, 5 - 0); // remaining attempts can be tracked in User
        return new WrongPassword(remaining);
    }
}
