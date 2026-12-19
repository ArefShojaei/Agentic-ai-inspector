package protocol;

// sealed: the only message types our Telegram speaks
public sealed interface Message permits TextMsg, PrivateMsg, SystemMsg {}

public record TextMsg(String from, String text) implements Message {}
public record PrivateMsg(String from, String to, String text) implements Message {}
public record SystemMsg(String text) implements Message {}
