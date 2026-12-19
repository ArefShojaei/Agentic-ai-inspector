package store;

import java.nio.file.Path;

public class Main {
    public static void main(String[] args) throws Exception {
        var store = new FileNotificationStore();
        store.append("user=ali type=PUSH title=hello");
        store.append("user=sara type=SMS text=code-4821");
        store.append("user=ali type=EMAIL subject=welcome");

        System.out.println("ali notifications: " + store.readAllFor("ali"));
        System.out.println("file size: " + java.nio.file.Files.size(Path.of("data", "notifications.log")) + " bytes");
    }
}
