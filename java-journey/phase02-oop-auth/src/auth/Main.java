package auth;

import security.PasswordHasher;

public class Main {
    public static void main(String[] args) throws Exception {
        var auth = new AuthService();

        // demonstrate the power of the salt: same password, different hashes
        byte[] s1 = PasswordHasher.newSalt();
        byte[] s2 = PasswordHasher.newSalt();
        System.out.println("hash1: " + PasswordHasher.hash("secret123", s1));
        System.out.println("hash2: " + PasswordHasher.hash("secret123", s2)); // different!

        auth.register("ali_ir", "secret123");
        System.out.println(auth.login("ali_ir", "secret123"));  // Success
        System.out.println(auth.login("ali_ir", "wrong!"));     // WrongPassword

        // modern pattern-matching switch over the sealed result
        LoginResult r = auth.login("ali_ir", "wrong!");
        String msg = switch (r) {
            case Success s -> "Welcome back!";
            case WrongPassword w -> "Wrong password";
            case AccountLocked a -> "Locked, try in " + a.unlockAfterMinutes() + " minutes";
        };
        System.out.println(msg);
    }
}
