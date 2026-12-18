# مثال ۱۲: Routing System (#1) — با dict و regex
import re

class Router:
    def __init__(self):
        self.routes: list[tuple] = []        # (method, regex, params, handler)

    def _compile(self, pattern):
        params = re.findall(r"\{(\w+)\}", pattern)
        regex = re.sub(r"\{\w+\}", "([^/]+)", pattern)
        return re.compile(f"^{regex}/?$"), params

    def _add(self, method, pattern, handler):
        rx, params = self._compile(pattern)
        self.routes.append((method, rx, params, handler))
        return self

    def get(self, p, h):    return self._add("GET", p, h)
    def post(self, p, h):   return self._add("POST", p, h)
    def put(self, p, h):    return self._add("PUT", p, h)
    def delete(self, p, h): return self._add("DELETE", p, h)

    def dispatch(self, method, path):
        for m, rx, params, handler in self.routes:
            if m != method:
                continue
            if match := rx.match(path):
                kwargs = dict(zip(params, match.groups()))
                return handler(**kwargs)
        return f"❌ 404: {method} {path}"

app = Router()
app.get("/users", lambda: "[GET] لیست کاربران")
app.get("/users/{id}", lambda id: f"[GET] کاربر {id}")
app.post("/users", lambda: "[POST] ساخت کاربر")
app.delete("/users/{id}", lambda id: f"[DELETE] حذف {id}")

print(app.dispatch("GET", "/users"))
print(app.dispatch("GET", "/users/42"))
print(app.dispatch("POST", "/users"))
print(app.dispatch("DELETE", "/users/42"))
print(app.dispatch("GET", "/none"))
