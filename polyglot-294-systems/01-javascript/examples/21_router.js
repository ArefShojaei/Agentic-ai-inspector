// مثال ۲۱: Routing System (#1) — مدیریت مسیرهای GET/POST/PUT/DELETE
// اجرا: node examples/21_router.js
//
// فایل زمینه:  $app->get('/users', [UserController::class, 'index']);
// معادل JS:    app.get('/users', (req, res) => ...)

class Router {
  #routes = [];        // { method, pattern, handler }

  #compile(pattern) {
    // '/users/:id/posts/:postId' → regex با گروه‌های نامدار
    const paramNames = [];
    const regexSource = pattern
      .split("/")
      .map(part => {
        if (part.startsWith(":")) {
          paramNames.push(part.slice(1));
          return "([^/]+)";
        }
        return part.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
      })
      .join("/");
    return { regex: new RegExp(`^${regexSource}$`), paramNames };
  }

  // ثبت مسیر — GET/POST/PUT/DELETE (دقیقاً ردیف ۱ فایل زمینه)
  get(pattern, handler)    { return this.#add("GET", pattern, handler); }
  post(pattern, handler)   { return this.#add("POST", pattern, handler); }
  put(pattern, handler)    { return this.#add("PUT", pattern, handler); }
  delete(pattern, handler) { return this.#add("DELETE", pattern, handler); }

  #add(method, pattern, handler) {
    this.#routes.push({ method, ...this.#compile(pattern), handler });
    return this;                       // chainable: app.get(...).post(...)
  }

  // تطبیق درخواست با مسیرهای ثبت‌شده
  dispatch(method, url) {
    const [path] = url.split("?");
    for (const route of this.#routes) {
      if (route.method !== method) continue;
      const match = path.match(route.regex);
      if (!match) continue;
      const params = {};
      route.paramNames.forEach((name, i) => (params[name] = decodeURIComponent(match[i + 1])));
      return { handler: route.handler, params };
    }
    return null;      // 404 — در پروژه، Exception Handler آن را به پاسخ 404 تبدیل می‌کند
  }
}

// ---------------- استفاده (مثل فایل زمینه) ----------------
const router = new Router();

router
  .get("/users",            (req, res) => res.end("[GET] لیست کاربران"))
  .get("/users/:id",        (req, res) => res.end(`[GET] پروفایل کاربر ${req.params.id}`))
  .post("/users",           (req, res) => res.end("[POST] ساخت کاربر"))
  .put("/users/:id",        (req, res) => res.end(`[PUT] ویرایش کاربر ${req.params.id}`))
  .delete("/users/:id",     (req, res) => res.end(`[DELETE] حذف کاربر ${req.params.id}`))
  .get("/users/:id/posts/:postId", (req, res) =>
    res.end(`پست ${req.params.postId} از کاربر ${req.params.id}`));

// شبیه‌سازی درخواست‌ها:
const makeReq = (method, url) => {
  const match = router.dispatch(method, url);
  if (!match) return `❌ 404 Not Found: ${method} ${url}`;
  const req = { method, url, params: match.params };
  const res = { end: (body) => body };      // در پروژه واقعی: HTTP Response System
  return match.handler(req, res);
};

console.log(makeReq("GET",    "/users"));
console.log(makeReq("GET",    "/users/42"));
console.log(makeReq("POST",   "/users"));
console.log(makeReq("PUT",    "/users/42"));
console.log(makeReq("DELETE", "/users/42"));
console.log(makeReq("GET",    "/users/7/posts/15"));
console.log(makeReq("GET",    "/not-found"));
