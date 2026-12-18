// ---------------- Router (#1) ----------------
// ثبت مسیرهای GET/POST/PUT/PATCH/DELETE با پارامتر {id} و dispatch

package minifw;

import java.util.ArrayList;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

public class Router {
    /** امضای کنترلر: (request, params) → response */
    @FunctionalInterface
    public interface Handler {
        Request.Response handle(Request req);
    }

    private record Route(String method, Pattern regex, List<String> names, Handler handler) { }

    private final List<Route> routes = new ArrayList<>();

    private Route compile(String method, String pattern, Handler h) {
        List<String> names = new ArrayList<>();
        String[] parts = pattern.split("/");
        StringBuilder re = new StringBuilder("^");
        for (int i = 0; i < parts.length; i++) {
            String part = parts[i];
            if (part.startsWith("{") && part.endsWith("}")) {
                names.add(part.substring(1, part.length() - 1));
                re.append("([^/]+)");
            } else if (!part.isEmpty()) {
                re.append(Pattern.quote(part));
            }
            if (i < parts.length - 1) re.append("/");
        }
        re.append("$");
        return new Route(method, Pattern.compile(re.toString()), names, h);
    }

    public Router get(String p, Handler h)    { routes.add(compile("GET", p, h));    return this; }
    public Router post(String p, Handler h)   { routes.add(compile("POST", p, h));   return this; }
    public Router put(String p, Handler h)    { routes.add(compile("PUT", p, h));    return this; }
    public Router patch(String p, Handler h) { routes.add(compile("PATCH", p, h));   return this; }
    public Router delete(String p, Handler h) { routes.add(compile("DELETE", p, h)); return this; }

    /** نتیجه‌ی تطبیق: مسیر + کنترلر، یا null یعنی 404 */
    public record Match(Handler handler, java.util.Map<String, String> params) { }

    public Match match(String method, String path) {
        for (Route r : routes) {
            if (!r.method().equals(method)) continue;
            Matcher m = r.regex().matcher(path);
            if (!m.matches()) continue;
            java.util.Map<String, String> params = new java.util.HashMap<>();
            for (int i = 0; i < r.names().size(); i++) params.put(r.names().get(i), m.group(i + 1));
            return new Match(r.handler(), params);
        }
        return null;
    }
}
