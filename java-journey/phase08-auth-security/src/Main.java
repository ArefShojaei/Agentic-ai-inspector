import auth.*;

public class Main {
    public static void main(String[] args) throws Exception {
        String secret = System.getenv("JWT_SECRET");
        if (secret == null) secret = "dev-secret-do-not-use-in-production";

        var tokens = new TokenService(secret);
        String jwt = tokens.issue("ali_ir");
        System.out.println("token: " + jwt);
        System.out.println("verified as: " + tokens.verify(jwt));
        System.out.println("needs refresh soon? " + tokens.needsRefresh(jwt));

        try {
            var forged = new TokenService("attacker-secret");
            String bad = forged.issue("hacker");
            new TokenService(secret).verify(bad);  // wrong signature -> throws
            System.out.println("forged token ACCEPTED (bad!)");
        } catch (SecurityException e) {
            System.out.println("forged token rejected: " + e.getMessage());
        }
    }
}
