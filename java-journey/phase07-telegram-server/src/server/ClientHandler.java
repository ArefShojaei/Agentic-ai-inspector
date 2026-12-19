package server;

import java.io.*;
import java.net.*;

public class ClientHandler {
    private final Socket socket;
    private final ChatServer server;
    private PrintWriter out;
    private String nickname = null;

    public ClientHandler(Socket socket, ChatServer server) {
        this.socket = socket; this.server = server;
    }

    public String nickname() { return nickname; }

    public void run() {
        try (socket) {
            var in = new BufferedReader(new InputStreamReader(socket.getInputStream(), "UTF-8"));
            out = new PrintWriter(new OutputStreamWriter(socket.getOutputStream(), "UTF-8"), true);
            send("what is your name?");
            while (nickname == null) {
                String candidate = in.readLine();
                if (candidate == null) return;
                if (server.registerNick(candidate.trim(), this)) nickname = candidate.trim();
                else send("name taken, pick another:");
            }
            server.broadcast("[join] " + nickname + " entered the room", this);
            send("welcome " + nickname + "! messages starting with @name go privately.");
            String line;
            while ((line = in.readLine()) != null) {
                if (line.startsWith("@")) {
                    int sp = line.indexOf(' ');
                    if (sp > 1) {
                        String target = line.substring(1, sp);
                        if (!server.privateMessage(target, nickname + ": " + line.substring(sp + 1)))
                            send("user not found: " + target);
                        continue;
                    }
                }
                server.broadcast(nickname + ": " + line, this);
            }
        } catch (IOException e) { /* client disconnected */ }
        finally {
            server.remove(this);
            server.broadcast("[leave] " + nickname + " left the room", this);
        }
    }

    public void send(String msg) { if (out != null) out.println(msg); }
}
