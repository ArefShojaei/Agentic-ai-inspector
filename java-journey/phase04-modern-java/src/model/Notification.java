package model;

// Sealed + records: a closed family of notification types
public sealed interface Notification permits Push, Email, Sms {}

public record Push(String userId, String title, String body, long createdAt) implements Notification {}
public record Email(String userId, String address, String subject) implements Notification {}
public record Sms(String userId, String phone, String text) implements Notification {}
