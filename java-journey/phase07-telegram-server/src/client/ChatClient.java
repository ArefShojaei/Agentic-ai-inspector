package client;

import java.io.*;
import java.net.*;
import java.util.Scanner;

public class ChatClient {
    public static void main(String[] args) throws Exception {
        try (Socket socket = new Socket("localhost", 9090);
             var out = new PrintWriter(socket.getOutputStream(), true);
             var in = new BufferedReader(new InputStreamReader(socket.getInputStream(), "UTF-8"));
             Scanner keyboard = new Scanner(System.in, "UTF-8")) {

            // reading messages in a separate virtual thread - typing and receiving at the same time
            Thread.ofVirtual().start(() -> {
                try { String msg; while ((msg = in.readLine()) != null) System.out.println(msg); }
                catch (IOException e) {}
            });

            while (keyboard.hasNextLine()) out.println(keyboard.nextLine());
        }
    }
}
