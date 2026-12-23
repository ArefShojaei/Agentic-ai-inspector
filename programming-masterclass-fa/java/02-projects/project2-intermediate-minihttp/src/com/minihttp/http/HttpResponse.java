package com.minihttp.http;

import java.io.IOException;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;
import java.util.LinkedHashMap;
import java.util.Map;

/**
 * پاسخ HTTP — builder سبک؛ handler با آن کار می‌کند و سرور serialize می‌کند.
 */
public final class HttpResponse {

    private int status = 200;
    private String reason = "OK";
    private final Map<String, String> headers = new LinkedHashMap<>();
    private byte[] body = new byte[0];

    public static HttpResponse ok() { return new HttpResponse().status(200, "OK"); }

    public static HttpResponse json(Object value) {
        var res = ok();
        res.header("Content-Type", "application/json; charset=utf-8");
        res.body(com.minihttp.json.Json.serialize(value));
        return res;
    }

    public static HttpResponse text(String s) {
        var res = ok();
        res.header("Content-Type", "text/plain; charset=utf-8");
        res.body(s);
        return res;
    }

    public static HttpResponse html(String html) {
        var res = ok();
        res.header("Content-Type", "text/html; charset=utf-8");
        res.body(html);
        return res;
    }

    public static HttpResponse notFound(String msg) {
        return error(404, "Not Found", msg);
    }

    public static HttpResponse badRequest(String msg) {
        return error(400, "Bad Request", msg);
    }

    public static HttpResponse internalError(String msg) {
        return error(500, "Internal Server Error", msg);
    }

    public static HttpResponse error(int code, String reason, String msg) {
        var res = new HttpResponse();
        res.status(code, reason);
        res.header("Content-Type", "application/json; charset=utf-8");
        res.body("{\"error\":" + com.minihttp.json.Json.serialize(msg) + "}");
        return res;
    }

    // ─────────── Builder ───────────

    public HttpResponse status(int code, String reason) {
        this.status = code;
        this.reason = reason;
        return this;
    }

    public HttpResponse header(String name, String value) {
        headers.put(name, value);
        return this;
    }

    public HttpResponse body(String s) {
        this.body = s.getBytes(StandardCharsets.UTF_8);
        return this;
    }

    public HttpResponse body(byte[] bytes) {
        this.body = bytes;
        return this;
    }

    /** ریست به یک پاسخ جایگزین (وقتی باگ رخ داد و می‌خواهیم 500 بدهیم) */
    public void resetTo(HttpResponse other) {
        this.status = other.status;
        this.reason = other.reason;
        this.headers.clear();
        this.headers.putAll(other.headers);
        this.body = other.body;
    }

    // ─────────── Serialize ───────────

    public int status() { return status; }

    public void writeTo(OutputStream out) throws IOException {
        var sb = new StringBuilder(128);
        sb.append("HTTP/1.1 ").append(status).append(' ').append(reason).append("\r\n");
        // Content-Length الزامی است — client بدون آن نمی‌داند body کجا تمام می‌شود
        sb.append("Content-Length: ").append(body.length).append("\r\n");
        sb.append("Server: MiniHTTP/1.0 (Java 21)\r\n");
        for (var e : headers.entrySet())
            sb.append(e.getKey()).append(": ").append(e.getValue()).append("\r\n");
        sb.append("\r\n");                            // خط خالی = پایان header ها
        out.write(sb.toString().getBytes(StandardCharsets.UTF_8));
        out.write(body);
        out.flush();
    }
}
