package security;

import java.security.MessageDigest;
import java.security.SecureRandom;
import java.util.HexFormat;   // JDK 17+: a lesser-known utility!

public class PasswordHasher {
    private static final SecureRandom RANDOM = new SecureRandom();

    // Random salt per user -> same password, two different hashes
    public static byte[] newSalt() {
        byte[] salt = new byte[16];
        RANDOM.nextBytes(salt);
        return salt;
    }

    public static String hash(String password, byte[] salt) throws Exception {
        MessageDigest md = MessageDigest.getInstance("SHA-256");
        md.update(salt);
        byte[] hashed = md.digest(password.getBytes("UTF-8"));
        return HexFormat.of().formatHex(hashed);  // instead of building the hex string by hand
    }

    public static boolean verify(String password, byte[] salt, String storedHash) throws Exception {
        return hash(password, salt).equals(storedHash);
    }
}
