// Ch12Patterns.java — Builder، Factory، Strategy (سبک مدرن با record/lambda)
// javac Ch12Patterns.java && java Ch12Patterns
import java.util.HashMap;
import java.util.Map;
import java.util.function.DoubleUnaryOperator;

public class Ch12Patterns {

    // ──────────── ۱) Builder ────────────
    static class HttpRequest {
        private final String url, method, body;
        private final int timeoutMs;

        private HttpRequest(Builder b) {              // فقط از Builder ساخته می‌شود
            this.url = b.url; this.method = b.method;
            this.body = b.body; this.timeoutMs = b.timeoutMs;
        }
        public static Builder builder(String url) { return new Builder(url); }

        public String describe() {
            return "HttpRequest[" + method + " " + url
                    + (body.isEmpty() ? "" : " body=" + body.length() + "B")
                    + " timeout=" + timeoutMs + "ms]";
        }

        public static final class Builder {
            private final String url;                  // اجباری
            private String method = "GET";             // پیش‌فرض‌ها
            private String body = "";
            private int timeoutMs = 5_000;
            private Builder(String url) { this.url = url; }
            public Builder method(String m) { this.method = m; return this; }
            public Builder body(String b) { this.body = b; return this; }
            public Builder timeoutMs(int t) { this.timeoutMs = t; return this; }
            public HttpRequest build() { return new HttpRequest(this); }
        }
    }

    // ──────────── ۲) Factory Method ────────────
    interface Notification { void send(String msg); }
    record SmsNotification(String phone) implements Notification {
        public void send(String msg) { System.out.println("  SMS به " + phone + ": " + msg); }
    }
    record EmailNotification(String address) implements Notification {
        public void send(String msg) { System.out.println("  Email به " + address + ": " + msg); }
    }
    static class NotificationFactory {
        public static Notification of(String channel) {
            return switch (channel) {                 // factory با switch expression
                case "sms"   -> new SmsNotification("0912***");
                case "email" -> new EmailNotification("user@example.com");
                default -> throw new IllegalArgumentException("کانال ناشناخته: " + channel);
            };
        }
    }

    // ──────────── ۳) Strategy ────────────
    // نسخه‌ی مدرن: functional interface به‌جای کلاس‌های متعدد!
    interface DiscountStrategy extends DoubleUnaryOperator { }   // applyAsDouble

    // ── Strategy در عمل ──
    // Checkout با DoubleUnaryOperator می‌گیرد تا بتوان استراتژی‌های ترکیبی هم داد
    static double checkout(double price, DoubleUnaryOperator strategy) {
        return strategy.applyAsDouble(price);
    }

    public static void main(String[] args) {
        // ── Builder در عمل ──
        var get  = HttpRequest.builder("/api/users").build();
        var post = HttpRequest.builder("/api/orders")
                .method("POST")
                .body("{\"item\":\"کتاب\"}")
                .timeoutMs(10_000)
                .build();
        System.out.println(get.describe());
        System.out.println(post.describe());

        // ── Factory در عمل ──
        for (String ch : new String[]{"sms", "email"}) {
            Notification n = NotificationFactory.of(ch);   // caller نوع concrete را نمی‌داند
            n.send("سفارش شما ارسال شد");
        }

        // ── Strategy در عمل ──
        DiscountStrategy noDiscount = p -> p;
        DiscountStrategy blackFriday = p -> p * 0.5;
        DiscountStrategy coupon10 = p -> p * 0.9;
        double price = 250_000;
        System.out.println("بدون تخفیف: " + checkout(price, noDiscount));
        System.out.println("جمعه‌سیاه: " + checkout(price, blackFriday));
        System.out.println("کوپن ۱۰٪: " + checkout(price, coupon10));
        // ترکیب strategy ها — قدرت composition (andThen روی DoubleUnaryOperator):
        DoubleUnaryOperator combo = blackFriday.andThen(coupon10);
        System.out.println("ترکیبی: " + checkout(price, combo));

        // ── نکته: با record ها «wither» سبک هم داریم ──
        record Config(String host, int port) {
            Config withPort(int p) { return new Config(host, p); }   // copy-on-write
        }
        var cfg = new Config("localhost", 8080).withPort(9090);
        System.out.println("wither: " + cfg);

        // ── جدول‌ lookup به‌جای if/else زنجیره‌ای (StrategyRegistry) ──
        Map<String, DiscountStrategy> registry = new HashMap<>(Map.of(
                "none", noDiscount, "bf", blackFriday, "c10", coupon10));
        System.out.println("از registry: " + checkout(price, registry.get("bf")));
    }
}
