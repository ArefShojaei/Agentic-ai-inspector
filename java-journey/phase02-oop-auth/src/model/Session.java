package model;

// Record (JDK 16+): instead of 30 lines of getter/setter/equals/hashCode/toString
public record Session(String token, String username, long expiresAt) {
    public boolean isExpired() {
        return System.currentTimeMillis() > expiresAt;
    }
}
