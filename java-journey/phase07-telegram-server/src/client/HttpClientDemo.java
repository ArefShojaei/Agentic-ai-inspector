package client;

import java.net.URI;
import java.net.http.*;

// Modern HTTP client built into the JDK (11+) - no library needed
public class HttpClientDemo {
    public static void main(String[] args) throws Exception {
        var client = HttpClient.newHttpClient();
        var request = HttpRequest.newBuilder()
            .uri(URI.create("https://httpbin.org/get"))
            .header("Accept", "application/json")
            .build();
        var response = client.send(request, HttpResponse.BodyHandlers.ofString());
        System.out.println("status: " + response.statusCode());
        System.out.println("body length: " + response.body().length());

        // async version -> CompletableFuture
        client.sendAsync(request, HttpResponse.BodyHandlers.ofString())
              .thenApply(HttpResponse::body)
              .thenAccept(b -> System.out.println("async body length: " + b.length()))
              .join();
    }
}
