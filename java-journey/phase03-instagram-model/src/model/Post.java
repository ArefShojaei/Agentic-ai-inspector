package model;

public record Post(String id, String author, String caption, int likeCount, long createdAt) {}
