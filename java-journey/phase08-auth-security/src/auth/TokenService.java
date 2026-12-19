package auth;

import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;
import java.nio.charset.StandardCharsets;
import java.util.Base64;

// JWT built BY HAND so you understand its bones:
// JWT = base64url(header) + "." + base64url(payload) + "." + HMAC(header.payload)
public class TokenService {
    private final byte[] secret;
    private static final long TTL_MS = 15 * 60 * 1000; // 15 minutes

    public TokenService(String secret) {
        // NEVER hardcode the secret - read it from the environment
        this.secret = secret.getBytes(StandardCharsets.UTF_8);
    }

    public String issue(String username) throws Exception {
        long now = System.currentTimeMillis();
        String header = base64("{\"alg\":\"HS256\",\"typ\":\"JWT\"}");
        String payload = base64("{\"sub\":\"" + username + "\",\"iat\":" + now + ",\"exp\":" + (now + TTL_MS) + "}");
        String signature = hmac(header + "." + payload);
        return header + "." + payload + "." + signature;
    }

    public String verify(String token) throws Exception {
        String[] parts = token.split("\\.");
        if (parts.length != 3) throw new SecurityException("broken token");
        String expected = hmac(parts[0] + "." + parts[1]);
        // timing-safe comparison - 90% of developers use .equals() here, which leaks
        // timing information that enables guessing the signature byte by byte!
        if (!java.security.MessageDigest.isEqual(
                expected.getBytes(StandardCharsets.UTF_8),
                parts[2].getBytes(StandardCharsets.UTF_8)))
            throw new SecurityException("forged signature");
        String json = new String(Base64.getUrlDecoder().decode(parts[1]), StandardCharsets.UTF_8);
        long exp = Long.parseLong(json.split("\"exp\":")[1].split("[},]")[0]);
        if (System.currentTimeMillis() > exp) throw new SecurityException("expired token");
        return json.split("\"sub\":\"")[1].split("\"")[0];
    }

    // exercise: if the token expires within 5 minutes, issue a fresh one (refresh)
    public boolean needsRefresh(String token) throws Exception {
        String[] parts = token.split("\\.");
        String json = new String(Base64.getUrlDecoder().decode(parts[1]), StandardCharsets.UTF_8);
        long exp = Long.parseLong(json.split("\"exp\":")[1].split("[},]")[0]);
        return exp - System.currentTimeMillis() < 5 * 60 * 1000;
    }

    private String hmac(String data) throws Exception {
        Mac mac = Mac.getInstance("HmacSHA256");
        mac.init(new SecretKeySpec(secret, "HmacSHA256"));
        return Base64.getUrlEncoder().withoutPadding()
            .encodeToString(mac.doFinal(data.getBytes(StandardCharsets.UTF_8)));
    }

    private String base64(String s) {
        return Base64.getUrlEncoder().withoutPadding().encodeToString(s.getBytes(StandardCharsets.UTF_8));
    }
}
