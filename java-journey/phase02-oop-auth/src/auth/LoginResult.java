package auth;

// Sealed interface: the login result can ONLY be one of these three cases;
// the compiler guarantees we never forget a case when we switch over it.
public sealed interface LoginResult permits Success, WrongPassword, AccountLocked {}

public record Success(String token) implements LoginResult {}
public record WrongPassword(int remainingAttempts) implements LoginResult {}
public record AccountLocked(long unlockAfterMinutes) implements LoginResult {}
