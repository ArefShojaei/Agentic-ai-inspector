package com.minihttp.demo;

import java.time.Instant;
import java.util.Comparator;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.atomic.AtomicLong;

import com.minihttp.http.HttpRequest;
import com.minihttp.http.HttpResponse;
import com.minihttp.json.Json;
import com.minihttp.router.Router;

/**
 * اپ دمو: «دفترچه» — API یادداشت‌ها روی MiniHTTP.
 * state در حافظه است؛ ConcurrentHashMap چون چند request همزمان می‌رسند.
 *
 * مسیرها:
 *   GET    /api/notes        فهرست همه
 *   POST   /api/notes        افزودن {"title": "...", "body": "..."}
 *   GET    /api/notes/:id    جزئیات
 *   PUT    /api/notes/:id    ویرایش
 *   DELETE /api/notes/:id    حذف
 *   GET    /api/stats        آمار
 *   GET    /api/crash        شبیه‌سازی باگ برای دیدن 500 + graceful
 */
public final class NotesApp {

    /** مدل یادداشت — record (Java 16+) */
    public record Note(long id, String title, String body, String createdAt) {}

    private static final ConcurrentHashMap<Long, Note> NOTES = new ConcurrentHashMap<>();
    private static final AtomicLong SEQ = new AtomicLong(0);
    private static final AtomicLong REQUESTS = new AtomicLong(0);

    static {
        // داده‌ی اولیه تا صفحه اول خالی نباشد
        addNote("سلام دنیا", "این اولین یادداشت MiniHTTP است.");
        addNote("خرید", "شیر، نان، عسل");
        addNote("ایده پروژه", "یک interpreter کوچک بنویس…");
    }

    private NotesApp() {}

    public static void register(Router router) {
        router.get("/api/notes", NotesApp::list);
        router.post("/api/notes", NotesApp::create);
        router.get("/api/notes/:id", NotesApp::getOne);
        router.put("/api/notes/:id", NotesApp::update);
        router.delete("/api/notes/:id", NotesApp::delete);
        router.get("/api/stats", NotesApp::stats);
        router.get("/api/crash", NotesApp::crash);
    }

    // ─────────── Handler ها ───────────

    static void list(HttpRequest req, HttpResponse res) {
        REQUESTS.incrementAndGet();
        // مرتب بر اساس id — stream + record مفصل در آموزش فصل ۱۰
        List<Map<String, Object>> out = NOTES.values().stream()
                .sorted(Comparator.comparingLong(Note::id))
                .map(NotesApp::toJson)
                .toList();
        res.resetTo(HttpResponse.json(Map.of(
                "count", out.size(),
                "notes", out)));
    }

    static void create(HttpRequest req, HttpResponse res) {
        REQUESTS.incrementAndGet();
        Map<String, Object> in;
        try {
            in = Json.parseObject(req.body());
        } catch (Exception e) {
            res.resetTo(HttpResponse.badRequest("JSON نامعتبر: " + e.getMessage()));
            return;
        }
        String title = str(in.get("title"));
        String body = str(in.get("body"));
        if (title.isBlank()) {
            res.resetTo(HttpResponse.badRequest("فیلد title الزامی است"));
            return;
        }
        Note n = addNote(title, body);
        res.status(201, "Created")
           .header("Location", "/api/notes/" + n.id())
           .body(Json.serialize(toJson(n)));
        res.header("Content-Type", "application/json; charset=utf-8");
    }

    static void getOne(HttpRequest req, HttpResponse res) {
        REQUESTS.incrementAndGet();
        Note n = NOTES.get(idOf(req));
        if (n == null) {
            res.resetTo(HttpResponse.notFound("یادداشت پیدا نشد"));
            return;
        }
        res.resetTo(HttpResponse.json(toJson(n)));
    }

    static void update(HttpRequest req, HttpResponse res) {
        REQUESTS.incrementAndGet();
        long id = idOf(req);
        Note old = NOTES.get(id);
        if (old == null) {
            res.resetTo(HttpResponse.notFound("یادداشت پیدا نشد"));
            return;
        }
        Map<String, Object> in;
        try {
            in = Json.parseObject(req.body());
        } catch (Exception e) {
            res.resetTo(HttpResponse.badRequest("JSON نامعتبر: " + e.getMessage()));
            return;
        }
        // merge: فقط فیلدهای ارسال‌شده عوض می‌شوند (PUT جزئی)
        Note updated = new Note(id,
                in.containsKey("title") ? str(in.get("title")) : old.title(),
                in.containsKey("body") ? str(in.get("body")) : old.body(),
                old.createdAt());
        NOTES.put(id, updated);
        res.resetTo(HttpResponse.json(toJson(updated)));
    }

    static void delete(HttpRequest req, HttpResponse res) {
        REQUESTS.incrementAndGet();
        Note removed = NOTES.remove(idOf(req));
        if (removed == null) {
            res.resetTo(HttpResponse.notFound("یادداشت پیدا نشد"));
            return;
        }
        res.resetTo(HttpResponse.json(Map.of("deleted", removed.id())));
    }

    static void stats(HttpRequest req, HttpResponse res) {
        long totalChars = NOTES.values().stream().mapToLong(n -> n.body().length()).sum();
        res.resetTo(HttpResponse.json(Map.of(
                "notes", NOTES.size(),
                "totalBodyChars", totalChars,
                "apiRequests", REQUESTS.get(),
                "serverTime", Instant.now().toString())));
    }

    /** عمداً exception می‌اندازد: تست «باگ handler نباید سرور را بکشد» */
    static void crash(HttpRequest req, HttpResponse res) {
        throw new IllegalStateException("این خطا عمدی است — 500 باید ببینی نه کرش!");
    }

    // ─────────── کمکی‌ها ───────────

    static Note addNote(String title, String body) {
        long id = SEQ.incrementAndGet();
        Note n = new Note(id, title, body, Instant.now().toString());
        NOTES.put(id, n);
        return n;
    }

    static long idOf(HttpRequest req) {
        try {
            return Long.parseLong(req.pathParam("id"));
        } catch (NumberFormatException e) {
            throw new IllegalArgumentException("id باید عدد باشد: " + req.pathParam("id"));
        }
    }

    static Map<String, Object> toJson(Note n) {
        return Map.of("id", n.id(), "title", n.title(), "body", n.body(), "createdAt", n.createdAt());
    }

    static String str(Object o) {
        return o == null ? "" : String.valueOf(o);
    }
}
