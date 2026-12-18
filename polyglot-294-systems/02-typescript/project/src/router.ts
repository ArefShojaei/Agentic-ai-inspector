// 🛣️ Routing System (#1) — تایپ‌دار
import type { HttpMethod, Handler, CompiledRoute } from "./types.js";

export class Router {
  private routes: CompiledRoute[] = [];

  private compile(pattern: string): Pick<CompiledRoute, "regex" | "paramNames"> {
    const paramNames: string[] = [];
    const source = pattern
      .split("/")
      .map(part => {
        if (part.startsWith(":")) { paramNames.push(part.slice(1)); return "([^/]+)"; }
        return part.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
      })
      .join("/");
    return { regex: new RegExp(`^${source}/?$`), paramNames };
  }

  private add(method: HttpMethod, pattern: string, handler: Handler): this {
    this.routes.push({ method, ...this.compile(pattern), handler });
    return this;
  }

  get(p: string, h: Handler)    { return this.add("GET", p, h); }
  post(p: string, h: Handler)   { return this.add("POST", p, h); }
  put(p: string, h: Handler)    { return this.add("PUT", p, h); }
  patch(p: string, h: Handler)  { return this.add("PATCH", p, h); }
  delete(p: string, h: Handler) { return this.add("DELETE", p, h); }

  /** یافتن مسیر — خروجی تایپ‌دار برای Application */
  match(method: string, path: string): { handler: Handler; params: Record<string, string> } | null {
    for (const route of this.routes) {
      if (route.method !== (method.toUpperCase() as HttpMethod)) continue;
      const m = path.match(route.regex);
      if (!m) continue;
      const params: Record<string, string> = {};
      route.paramNames.forEach((name, i) => (params[name] = m[i + 1]));
      return { handler: route.handler, params };
    }
    return null;
  }

  list(): { method: HttpMethod; paramNames: string[] }[] {
    return this.routes.map(r => ({ method: r.method, paramNames: r.paramNames }));
  }
}
