// 🏛️ Application Core — Exception Handler (#15) + Lifecycle (#14)
import { Container } from "./container.js";
import { Config, loadEnv } from "./config.js";
import { EventDispatcher } from "./events.js";
import { Router } from "./router.js";
import { Pipeline } from "./pipeline.js";
import { Queue } from "./queue.js";
import { AuthService } from "./auth.js";
import { InMemoryRepository } from "./repository.js";
import { MiniResponse } from "./types.js";
import type { Middleware, Handler, Context, RequestShape, ResponseShape, HttpMethod } from "./types.js";
import { AppError, ValidationError, can } from "./types.js";
import type { Article, Category, Comment, Like } from "./cms.js";

interface LogEntry { level: string; message: string; at: string }

export class Application {
  container = new Container();
  config = new Config();
  events = new EventDispatcher();
  router = new Router();
  auth = new AuthService();
  private pipeline = new Pipeline();
  private logger: LogEntry[] = [];
  private booted = false;

  constructor(public baseDir: string) {
    this.container.instance("app", this);
    this.container.instance("config", this.config);
    this.container.instance("events", this.events);
    this.container.instance("auth", this.auth);
    this.container.instance("queue", new Queue(3));
    this.container.instance("router", this.router);
    this.container.singleton("repo.articles", () => new InMemoryRepository<Article>());
    this.container.singleton("repo.categories", () => new InMemoryRepository<Category>());
    this.container.singleton("repo.comments", () => new InMemoryRepository<Comment>());
    this.container.singleton("repo.likes", () => new InMemoryRepository<Like>());
  }

  bootstrap(): this {
    if (this.booted) return this;
    const ENV = loadEnv(this.baseDir);
    this.config.load("app", {
      name: "MiniFW-TS",
      env: ENV.APP_ENV ?? "development",
      debug: (ENV.APP_ENV ?? "development") !== "production",
    });
    this.booted = true;
    return this;
  }

  use(mw: Middleware): this { this.pipeline.use(mw); return this; }

  get(p: string, h: Handler)    { this.router.get(p, h); return this; }
  post(p: string, h: Handler)   { this.router.post(p, h); return this; }
  put(p: string, h: Handler)    { this.router.put(p, h); return this; }
  patch(p: string, h: Handler)  { this.router.patch(p, h); return this; }
  delete(p: string, h: Handler) { this.router.delete(p, h); return this; }

  emit(levelOrEntry: string | LogEntry, message?: string): void {
    const entry: LogEntry = typeof levelOrEntry === "string"
      ? { level: levelOrEntry, message: message ?? "", at: new Date().toISOString() }
      : { level: levelOrEntry.level, message: levelOrEntry.message, at: new Date().toISOString() };
    this.logger.push(entry);
  }
  logs(): LogEntry[] { return [...this.logger]; }

  /** پردازش کامل یک درخواست */
  handle(request: RequestShape): ResponseShape {
    const response = new MiniResponse();
    const ctx: Context = { app: this, request, response, user: null };
    try {
      const match = this.router.match(request.method, request.path);
      if (!match) throw new AppError(`مسیر «${request.method} ${request.path}» یافت نشد`, 404);
      request.params = match.params;
      const result = this.pipeline.run(ctx, match.handler);
      return this.coerce(ctx, result);
    } catch (err) {
      return this.renderError(err as Error);
    }
  }

  private coerce(ctx: Context, result: ResponseShape | Record<string, unknown> | string | void): ResponseShape {
    if (result && typeof result === "object" && "status" in result && "body" in result) return result as ResponseShape;
    if (result !== undefined && result !== null) return ctx.response.json(result);
    return { status: ctx.response.statusCode, headers: ctx.response.final.headers, body: ctx.response.final.body };
  }

  /** Exception Handler (#15) */
  private renderError(err: Error): ResponseShape {
    const status = err instanceof AppError ? err.status : 500;
    const debug = this.config.get<boolean>("app.debug", true);
    this.emit("error", `${status}: ${err.message}`);
    this.events.dispatch("app.error", { status, message: err.message });
    const body: Record<string, unknown> = { error: err.message || "خطای داخلی" };
    if (err instanceof ValidationError) body.errors = err.errors;
    if (debug && status >= 500) body.stack = String(err.stack ?? "").split("\n").slice(0, 3);
    return new MiniResponse().status(status).json(body);
  }

  /** helper برای تست/دمو — مثل fetch */
  send({ method = "GET", url = "/", headers = {}, body = {} }: {
    method?: HttpMethod; url?: string; headers?: Record<string, string>; body?: Record<string, unknown>;
  }): ResponseShape {
    const [path, qs = ""] = url.split("?");
    const query: Record<string, string> = {};
    for (const pair of qs.split("&").filter(Boolean)) {
      const [k, v = ""] = pair.split("=");
      query[decodeURIComponent(k)] = decodeURIComponent(v);
    }
    const lower: Record<string, string> = {};
    for (const [k, v] of Object.entries(headers)) lower[k.toLowerCase()] = v;
    return this.handle({ method, path, query, params: {}, body, headers: lower, ip: "127.0.0.1" });
  }

  /** gate برای استفاده‌ی کنترلرها */
  can = can;
}
