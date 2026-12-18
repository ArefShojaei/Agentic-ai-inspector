// ---------------- Request (#3) + Response (#4) ----------------
// مدل HTTP ساده‌شده: درخواست با متد/مسیر/بدنه/توکن و پاسخ با status/body

package minifw;

import java.util.HashMap;
import java.util.Map;

public final class Request {
    private final String method;
    private final String path;
    private final Map<String, String> body;
    private final Map<String, String> params;   // پارامتر مسیر مثل {id}
    private final String token;                // Authorization: Bearer ...

    public Request(String method, String path, Map<String, String> body, String token) {
        this.method = method;
        this.path = path;
        this.body = body == null ? Map.of() : body;
        this.params = new HashMap<>();
        this.token = token;
    }

    public String method() { return method; }
    public String path()   { return path; }
    public Map<String, String> body()  { return body; }
    public Map<String, String> params(){ return params; }
    public String token()   { return token; }

    public String input(String key) { return body.get(key); }

    /** برای استفاده‌ی Router */
    void setParam(String key, String value) { params.put(key, value); }

    /** شناسه‌ی درخواست‌دهنده برای RateLimiter و لاگ */
    public String clientIp() { return body.getOrDefault("_ip", "127.0.0.1"); }

    // ---------- Response ----------
    public static final class Response {
        private final int status;
        private final String body;
        private final Map<String, String> headers = new HashMap<>();

        private Response(int status, String body) {
            this.status = status;
            this.body = body;
        }

        public static Response json(int status, String body) { return new Response(status, body); }
        public static Response ok(String body)    { return new Response(200, body); }
        public static Response created(String b)  { return new Response(201, b); }
        public static Response noAuth()           { return new Response(401, "{\"error\":\"ابتدا وارد شوید\"}"); }
        public static Response forbidden()        { return new Response(403, "{\"error\":\"نقش شما کافی نیست\"}"); }
        public static Response notFound(String b) { return new Response(404, "{\"error\":\"" + b + "\"}"); }
        public static Response unprocessable(String b) { return new Response(422, b); }
        public static Response tooMany()          { return new Response(429, "{\"error\":\"درخواست بیش از حد\"}"); }

        public int status() { return status; }
        public String body() { return body; }
        public Map<String, String> headers() { return headers; }

        public Response header(String k, String v) { headers.put(k, v); return this; }
    }
}
