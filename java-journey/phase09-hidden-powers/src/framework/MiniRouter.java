package framework;

import java.lang.reflect.Method;
import java.util.*;

// This IS the magic of Spring/JUnit: find annotated methods with reflection
// and invoke them without knowing their names in advance.
public class MiniRouter {
    private final Map<String, Map.Entry<Object, Method>> routes = new HashMap<>();

    public void scan(Object controller) {
        for (Method m : controller.getClass().getDeclaredMethods()) {
            Route r = m.getAnnotation(Route.class);
            if (r != null) {
                routes.put(r.method() + " " + r.path(), Map.entry(controller, m));
                System.out.println("Registered: " + r.method() + " " + r.path() + " -> " + m.getName());
            }
        }
    }

    public void handle(String httpMethod, String path) throws Exception {
        var entry = routes.get(httpMethod + " " + path);
        if (entry == null) { System.out.println("404 Not Found: " + httpMethod + " " + path); return; }
        entry.getValue().invoke(entry.getKey());   // invoke a method we only discovered at runtime!
    }

    public static void main(String[] args) throws Exception {
        var router = new MiniRouter();
        router.scan(new UserController());
        router.handle("GET", "/users");
        router.handle("POST", "/users");
        router.handle("GET", "/nope");
    }
}

class UserController {
    @Route(path = "/users")
    public void listUsers() { System.out.println("-> list of users (like GET /users of Instagram)"); }

    @Route(path = "/users", method = "POST")
    public void createUser() { System.out.println("-> create a new user"); }
}
