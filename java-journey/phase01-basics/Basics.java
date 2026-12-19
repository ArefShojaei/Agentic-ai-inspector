public class Basics {
    public static void main(String[] args) {
        // variables - the ones you need in Auth systems
        String username = "ali_ir";
        int failedLoginAttempts = 0;          // counter of failed logins
        boolean isBlocked = false;            // account lock flag
        long lastLoginTimestamp = 1734567890L; // millis - note the L suffix

        // if/else: account locking logic (like Instagram!)
        if (failedLoginAttempts >= 5) {
            isBlocked = true;
            System.out.println("Account locked due to failed attempts");
        } else {
            System.out.println("Welcome " + username);
        }

        // loop: simulate a temporary-lock countdown
        for (int remaining = 3; remaining > 0; remaining--) {
            System.out.println("Locked for " + remaining + " more minutes");
        }

        // String work: phone normalization
        String phone = "+989121234567";
        String normalized = phone.replace("+98", "0");
        System.out.println("normalized: " + normalized);
        System.out.println("prefix: " + normalized.substring(0, 4));
        System.out.println("== vs equals: " + ("ali" == "ali") + " / " + "ali".equals("ali"));
    }
}
