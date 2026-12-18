// ---------------- Event System (#11) + Dispatcher (#12) + Observer (#13) ----------------
// انتشار رویداد و ثبت شنونده — شنونده‌ها Consumer<Event>

package minifw;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.function.Consumer;

public class EventBus {
    /** مدل رویداد */
    public record Event(String name, Map<String, Object> payload, long time) {
        public Event(String name, Map<String, Object> payload) {
            this(name, payload, System.currentTimeMillis());
        }
    }

    private final Map<String, List<Consumer<Event>>> listeners = new HashMap<>();
    private final Logger logger;

    public EventBus(Logger logger) { this.logger = logger; }

    /** Observer: ثبت شنونده برای نام رویداد */
    public void on(String name, Consumer<Event> listener) {
        listeners.computeIfAbsent(name, k -> new ArrayList<>()).add(listener);
    }

    /** انتشار رویداد به همه‌ی شنونده‌ها */
    public void dispatch(Event e) {
        logger.info("event: «" + e.name() + "» payload=" + e.payload());
        for (Consumer<Event> l : listeners.getOrDefault(e.name(), List.of())) {
            l.accept(e);
        }
    }

    public int listenerCount(String name) {
        return listeners.getOrDefault(name, List.of()).size();
    }
}
