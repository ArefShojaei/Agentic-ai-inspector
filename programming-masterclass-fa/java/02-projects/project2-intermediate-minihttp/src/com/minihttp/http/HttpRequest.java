package com.minihttp.http;

import java.io.ByteArrayOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.nio.charset.StandardCharsets;
import java.util.LinkedHashMap;
import java.util.Locale;
import java.util.Map;

/**
 * درخواست HTTP/1.1 — parser کامل متن خام.
 * ساختار سیمی: request-line، header ها تا خط خالی، سپس body به اندازه‌ی Content-Length.
 *
 * نکته‌ی مهم پیاده‌سازی: Content-Length «بایت» می‌شمارد نه «کاراکتر»؛
 * پس header ها را بایت‌به‌بایت می‌خوانیم و body را با readNBytes (بایت دقیق)
 * تا با متن فارسی (UTF-8 چندبایتی) به‌درستی کار کند.
 */
public final class HttpRequest {

    private final String method;                     // GET, POST, ...
    private final String rawPath;                    // /api/notes?x=1
    private final String path;                       // /api/notes
    private final String httpVersion;
    private final Map<String, String> headers = new LinkedHashMap<>();
    private final Map<String, String> query = new LinkedHashMap<>();
    private final Map<String, String> pathParams = new LinkedHashMap<>();  // Router پر می‌کند
    private String body = "";

    private HttpRequest(String method, String path, String httpVersion) {
        this.method = method;
        this.rawPath = path;
        this.httpVersion = httpVersion;
        int q = path.indexOf('?');
        if (q >= 0) {
            this.path = path.substring(0, q);
            parseQuery(path.substring(q + 1));
        } else {
            this.path = path;
        }
    }

    // ─────────── Parse ───────────

    /** وقتی client بدون ارسال چیزی بسته است یا timeout — طبیعی است، خطا نیست */
    public static class EmptyRequestException extends Exception {}

    /** خطای ساختار HTTP */
    public static class ParseException extends Exception {
        public ParseException(String msg) { super(msg); }
    }

    public static HttpRequest parse(InputStream in, String peer)
            throws EmptyRequestException, ParseException, IOException {
        // ── خط اول (request-line): METHOD SP PATH SP VERSION ──
        String requestLine = readLine(in);
        if (requestLine == null) throw new EmptyRequestException();
        int tries = 0;
        while (requestLine.isBlank() && ++tries < 3) {      // بعضی client ها خط خالی اول می‌فرستند
            requestLine = readLine(in);
            if (requestLine == null) throw new EmptyRequestException();
        }
        String[] parts = requestLine.split("\\s+");
        if (parts.length != 3)
            throw new ParseException("خط درخواست نامعتبر: «" + requestLine + "»");
        var req = new HttpRequest(parts[0].toUpperCase(Locale.ROOT), parts[1], parts[2]);
        if (!req.httpVersion.startsWith("HTTP/1."))
            throw new ParseException("نسخه‌ی پشتیبانی‌نشده: " + req.httpVersion);

        // ── header ها تا خط خالی ──
        String line;
        while ((line = readLine(in)) != null && !line.isBlank()) {
            int colon = line.indexOf(':');
            if (colon <= 0)
                throw new ParseException("هدر نامعتبر: «" + line + "»");
            String key = line.substring(0, colon).strip().toLowerCase(Locale.ROOT); // case-insensitive
            req.headers.put(key, line.substring(colon + 1).strip());
        }

        // ── body: دقیقاً به اندازه‌ی Content-Length «بایت» ──
        String cl = req.header("content-length");
        if (cl != null && req.methodHasBody()) {
            int len;
            try {
                len = Integer.parseInt(cl.strip());
            } catch (NumberFormatException e) {
                throw new ParseException("Content-Length نامعتبر: " + cl);
            }
            if (len < 0 || len > 10 * 1024 * 1024)
                throw new ParseException("Content-Length خارج از حد مجاز: " + len);
            byte[] bytes = in.readNBytes(len);              // بایت دقیق — با UTF-8 سازگار
            req.body = new String(bytes, StandardCharsets.UTF_8);
        }
        return req;
    }

    /** خواندن یک خط ASCII-سرِ HTTP از InputStream خام (تا \n، بدون \r) */
    private static String readLine(InputStream in) throws IOException {
        ByteArrayOutputStream buf = new ByteArrayOutputStream(128);
        int b;
        while ((b = in.read()) != -1) {
            if (b == '\n') break;
            buf.write(b);
        }
        if (b == -1 && buf.size() == 0) return null;        // EOF خالص
        String s = buf.toString(StandardCharsets.UTF_8);
        if (s.endsWith("\r")) s = s.substring(0, s.length() - 1);
        return s;
    }

    private void parseQuery(String qs) {
        for (String pair : qs.split("&")) {
            if (pair.isBlank()) continue;
            int eq = pair.indexOf('=');
            if (eq > 0) query.put(urlDecode(pair.substring(0, eq)), urlDecode(pair.substring(eq + 1)));
            else query.put(urlDecode(pair), "");
        }
    }

    /** decode ساده‌ی %XX و + */
    public static String urlDecode(String s) {
        return java.net.URLDecoder.decode(s, StandardCharsets.UTF_8);
    }

    private boolean methodHasBody() {
        return method.equals("POST") || method.equals("PUT") || method.equals("PATCH")
                || method.equals("DELETE");
    }

    // ─────────── Accessor ها ───────────

    public String method()       { return method; }
    public String path()         { return path; }
    public String rawPath()      { return rawPath; }
    public String httpVersion()  { return httpVersion; }
    public String body()         { return body; }

    public String header(String name) {          // نگاه‌کردن case-insensitive
        return headers.get(name.toLowerCase(Locale.ROOT));
    }

    public Map<String, String> headers() { return headers; }
    public Map<String, String> query()   { return query; }

    /** پارامتر مسیر — Router هنگام تطبیق :param پرش می‌کند */
    public String pathParam(String name) { return pathParams.get(name); }

    public void setPathParam(String name, String value) { pathParams.put(name, value); }

    /** HTTP/1.1 پیش‌فرض keep-alive است مگر «Connection: close» */
    public boolean isKeepAlive() {
        String conn = header("connection");
        if (conn == null) return httpVersion.equals("HTTP/1.1");
        return !conn.toLowerCase(Locale.ROOT).contains("close");
    }

    @Override
    public String toString() {
        return "%s %s (%d هدر, body %dB)".formatted(method, rawPath, headers.size(), body.length());
    }
}
