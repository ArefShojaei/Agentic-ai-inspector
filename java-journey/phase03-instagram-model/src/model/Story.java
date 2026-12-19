package model;

// Exercise: stories expire after 24 hours, like Instagram
public record Story(String author, String text, long createdAt) {
    public boolean isExpired() {
        return System.currentTimeMillis() - createdAt > 24 * 60 * 60 * 1000L;
    }
}
