package store;

import java.io.*;
import java.nio.charset.StandardCharsets;
import java.nio.file.*;
import java.util.*;
import java.util.stream.Stream;

public class FileNotificationStore {
    private final Path file = Path.of("data", "notifications.log");

    // Modern Files API - no nested OutputStream plumbing
    public void append(String line) throws IOException {
        Files.createDirectories(file.getParent());
        Files.writeString(file, line + System.lineSeparator(),
            StandardCharsets.UTF_8,
            StandardOpenOption.CREATE, StandardOpenOption.APPEND);
    }

    // Lazy reading with a Stream - fine even for multi-GB files
    public List<String> readAllFor(String userId) throws IOException {
        if (!Files.exists(file)) return List.of();
        try (Stream<String> lines = Files.lines(file, StandardCharsets.UTF_8)) {
            return lines.filter(l -> l.contains("user=" + userId)).toList();
        }
    }

    // Real serialization: store an object and bring it back
    public void saveObject(Object obj, Path to) throws IOException {
        Files.createDirectories(to.getParent());
        try (var out = new ObjectOutputStream(Files.newOutputStream(to))) {
            out.writeObject(obj);
        }
    }

    public Object loadObject(Path from) throws IOException, ClassNotFoundException {
        try (var in = new ObjectInputStream(Files.newInputStream(from))) {
            return in.readObject();
        }
    }

    // Bonus: watch a file for changes (WatchService) - base of live log viewers
    public static void demoWatch() throws Exception {
        var dir = Path.of("data");
        Files.createDirectories(dir);
        try (var watch = FileSystems.getDefault().newWatchService()) {
            dir.register(watch, StandardWatchEventKinds.ENTRY_MODIFY);
            // in real code: take() in a loop - here just one event for the demo
            System.out.println("watching " + dir + " for modifications...");
        }
    }
}
