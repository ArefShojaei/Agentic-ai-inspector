// 🛣️ Routing System (#1) — مدیریت مسیرهای GET، POST، PUT، DELETE
// $app->get('/users', handler)  — دقیقاً سبک فایل زمینه

export class Router {
  #routes = [];

  get(pattern, handler)    { return this.#add("GET", pattern, handler); }
  post(pattern, handler)   { return this.#add("POST", pattern, handler); }
  put(pattern, handler)    { return this.#add("PUT", pattern, handler); }
  patch(pattern, handler)  { return this.#add("PATCH", pattern, handler); }
  delete(pattern, handler) { return this.#add("DELETE", pattern, handler); }

  #add(method, pattern, handler) {
    if (typeof handler !== "function") {
      throw new Error(`[Router] handler برای ${method} ${pattern} باید تابع باشد`);
    }
    this.#routes.push({ method, ...Router.#compile(pattern), handler });
    return this;
  }

  /** '/users/:id/posts/:postId' → { regex, paramNames } */
  static #compile(pattern) {
    if (!pattern.startsWith("/")) pattern = "/" + pattern;
    const paramNames = [];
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

  /** یافتن route مطابق — خروجی { handler, params } یا null */
  match(method, path) {
    for (const route of this.#routes) {
      if (route.method !== method.toUpperCase()) continue;
      const m = path.match(route.regex);
      if (!m) continue;
      const params = {};
      route.paramNames.forEach((name, i) => (params[name] = decodeURIComponent(m[i + 1])));
      return { handler: route.handler, params, pattern: route.regex.source };
    }
    return null;
  }

  /** لیست مسیرها (برای مستندسازی API #193 و debug) */
  routes() {
    return this.#routes.map(r => ({
      method: r.method,
      pattern: r.paramNames.length ? "(dynamic)" : r.regex.source.replace(/^\\\/\^|\\\/\$\/\?$/g, ""),
      params: r.paramNames,
    }));
  }
}
