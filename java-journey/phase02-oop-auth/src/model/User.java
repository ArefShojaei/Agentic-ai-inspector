package model;

public class User {
    private final String username;
    private final String passwordHash;   // NEVER store the raw password!
    private final byte[] salt;           // unique random salt per user
    private boolean isLocked;
    private int failedAttempts;

    public User(String username, String passwordHash, byte[] salt) {
        this.username = username;
        this.passwordHash = passwordHash;
        this.salt = salt;
    }

    public String getUsername() { return username; }
    public String getPasswordHash() { return passwordHash; }
    public byte[] getSalt() { return salt; }
    public boolean isLocked() { return isLocked; }

    public void recordFailedAttempt() {
        failedAttempts++;
        if (failedAttempts >= 5) {
            isLocked = true;
            System.out.println("WARNING: account " + username + " is locked");
        }
    }

    public void resetAttempts() { failedAttempts = 0; }
}
