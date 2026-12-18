// ---------------- Middleware System (#5) ----------------
// هر لایه endpoint را تقویت می‌کند؛ ترکیب لایه‌ها با andThen (الگوی پیاز)

package minifw;

import java.util.function.UnaryOperator;

public class Middleware {
    /** endpoint نهایی: Request → Response */
    @FunctionalInterface
    public interface Endpoint {
        Request.Response handle(Request req);
    }

    /** لایه: endpoint را می‌گیرد و endpoint تقویت‌شده برمی‌گرداند */
    @FunctionalInterface
    public interface Layer {
        Endpoint wrap(Endpoint next);

        default Layer andThen(Layer after) {
            return next -> wrap(after.wrap(next));
        }
    }

    private final java.util.List<Layer> layers = new java.util.ArrayList<>();

    public Middleware use(Layer layer) {
        layers.add(layer);
        return this;
    }

    /** ساخت زنجیره‌ی کامل: [0] → [1] → ... → controller */
    public Endpoint pipeline(Endpoint controller) {
        Endpoint current = controller;
        for (int i = layers.size() - 1; i >= 0; i--) {
            current = layers.get(i).wrap(current);
        }
        return current;
    }
}
