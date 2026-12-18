// مثال ۱۶: Routing System (#1) — با HttpMethod literal و Route تایپ‌دار
// اجرا: node dist/16_router.js  (بعد از کامپایل tsc — اسکریپت تست بسته)

type HttpMethod = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

interface RouteContext {
  params: Record<string, string>;
  query: Record<string, string>;
  body: unknown;
}

interface Route {
  method: HttpMethod;
  regex: RegExp;
  paramNames: string[];
  handler: (ctx: RouteContext) => string;
}

class Router {
  private routes: Route[] = [];

  private compile(pattern: string): Pick<Route, "regex" | "paramNames"> {
    const paramNames: string[] = [];
    const source = pattern
      .split("/")
      .map(part => {
        if (part.startsWith(":")) {
          paramNames.push(part.slice(1));
          return "([^/]+)";
        }
        return part.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
      })
      .join("/");
    return { regex: new RegExp(`^${source}/?$`), paramNames };
  }

  private add(method: HttpMethod, pattern: string, handler: Route["handler"]): this {
    this.routes.push({ method, ...this.compile(pattern), handler });
    return this;
  }

  get(p: string, h: Route["handler"])    { return this.add("GET", p, h); }
  post(p: string, h: Route["handler"])   { return this.add("POST", p, h); }
  put(p: string, h: Route["handler"])    { return this.add("PUT", p, h); }
  patch(p: string, h: Route["handler"])   { return this.add("PATCH", p, h); }
  delete(p: string, h: Route["handler"])  { return this.add("DELETE", p, h); }

  dispatch(method: HttpMethod, url: string): string {
    const [path, qs = ""] = url.split("?");
    const query: Record<string, string> = {};
    for (const pair of qs.split("&").filter(Boolean)) {
      const [k, v = ""] = pair.split("=");
      query[decodeURIComponent(k)] = decodeURIComponent(v);
    }
    for (const route of this.routes) {
      if (route.method !== method) continue;
      const m = path.match(route.regex);
      if (!m) continue;
      const params: Record<string, string> = {};
      route.paramNames.forEach((name, i) => (params[name] = m[i + 1]));
      return route.handler({ params, query, body: undefined });
    }
    return `❌ 404: ${method} ${path}`;
  }
}

// ---------------- استفاده ----------------
const router = new Router();

router
  .get("/users",      () => "[GET] لیست کاربران")
  .get("/users/:id",  (ctx) => `[GET] کاربر ${ctx.params.id}`)
  .post("/users",     () => "[POST] ساخت کاربر")
  .put("/users/:id",  (ctx) => `[PUT] ویرایش ${ctx.params.id}`)
  .delete("/users/:id", (ctx) => `[DELETE] حذف ${ctx.params.id}`)
  .get("/search",     (ctx) => `جستجوی «${ctx.query.q ?? ""}»`);

console.log(router.dispatch("GET",    "/users"));
console.log(router.dispatch("GET",    "/users/42"));
console.log(router.dispatch("POST",   "/users"));
console.log(router.dispatch("PUT",    "/users/42"));
console.log(router.dispatch("DELETE", "/users/42"));
console.log(router.dispatch("GET",    "/search?q=typescript"));
console.log(router.dispatch("GET",    "/missing"));
// router.dispatch("FETCH", "/x");   // ❌ کامپایلر خودش می‌گوید FETCH جزو HttpMethod نیست!
