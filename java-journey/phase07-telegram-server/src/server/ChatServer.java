package server;

import java.io.*;
import java.net.*;
import java.util.concurrent.*;

public class ChatServer {
    private final int port;
    // all connected clients -> for broadcast (group replies, like Telegram)
    // CopyOnWriteArraySet: safe to iterate while others join/leave
    private final CopyOnWriteArraySet<ClientHandler> clients = new CopyOnWriteArraySet<>();
    // nickname -> handler, for private messages (@user)
    private final ConcurrentHashMap<String, ClientHandler> byNick = new ConcurrentHashMap<>();

    public ChatServer(int port) { this.port = port; }

    public void start() throws IOException {
        try (ServerSocket server = new ServerSocket(port)) {
            System.out.println("Chat server listening on port " + port);
            while (true) {
                Socket socket = server.accept();   // blocks until a client connects
                socket.setSoTimeout(0);
                var handler = new ClientHandler(socket, this);
                clients.add(handler);
                Thread.ofVirtual().start(handler::run);  // a virtual thread per client!
            }
        }
    }

    public void broadcast(String msg, ClientHandler sender) {
        for (var c : clients) {
            if (c != sender) c.send(msg);
        }
    }

    // private message: only the target user receives it
    public boolean privateMessage(String nick, String msg) {
        var target = byNick.get(nick);
        if (target == null) return false;
        target.send("[private] " + msg);
        return true;
    }

    public boolean registerNick(String nick, ClientHandler h) {
        return byNick.putIfAbsent(nick, h) == null;
    }
    public void unregisterNick(String nick) { byNick.remove(nick); }

    public void remove(ClientHandler c) { clients.remove(c); if (c.nickname() != null) unregisterNick(c.nickname()); }

    public static void main(String[] args) throws IOException {
        new ChatServer(9090).start();
    }
}
