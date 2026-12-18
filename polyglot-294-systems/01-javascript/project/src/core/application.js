// 🏛️ Application Core — چسب‌دهنده‌ی همه‌ی سیستم‌ها
// Exception Handler (#15) + Error Handler (#16) + Lifecycle (#14)
//
// فایل زمینه: هدف ساخت «هسته‌ای شبیه Laravel با ساختار ساده‌تر» — این همان هسته است.

import { Container } from "./container.js";
import { Config } from "../config/config.js";
import { EventDispatcher } from "../events/dispatcher.js";
import { Router } from "../routing/router.js";
import { Pipeline } from "../middleware/pipeline.js";
import { Request, Response } from "../http/message.js";
import { Queue } from "./queue.js";
import { AuthService, gate } from "../auth/auth.js";
import { InMemoryRepository } from "./repository.js";
import { ValidationError as DataValidationError } from "../validation/validator.js";
import * as middleware from "../middleware/builtin.js";
import { existsSync, readFileSync } from "node:fs";
import { join, dirname } from "node:path";
import { fileURLToPath } from "node:url";

export class Application {
  container = new Container();
  config = new Config();
  events = new EventDispatcher();
  router = new Router();
  #pipeline = new Pipeline();
  #logger = [];
  #booted = false;

  constructor(baseDir) {
    this.baseDir = baseDir;
    this.#registerCore();
  }

  /** ثبت سرویس‌های پایه در Container (#7) */
  #registerCore() {
    this.container.instance("app", this);
    this.container.instance("config", this.config);
    this.container.instance("events", this.events);
    this.container.instance("router", this.router);
    this.container.instance("queue", new Queue(3));
    this.auth = new AuthService();              // میان‌بر برای middlewareها
    this.container.instance("auth", this.auth);

    // Repositoryها — singleton تا همه سرویس‌ها یک مخزن مشترک ببینند (#128)
    this.container.singleton("repo.articles", () => new InMemoryRepository());
    this.container.singleton("repo.categories", () => new InMemoryRepository());
    this.container.singleton("repo.comments", () => new InMemoryRepository());
    this.container.singleton("repo.likes", () => new InMemoryRepository());
  }

  /** لود .env + config پیش‌فرض (#10, #9) */
  bootstrap() {
    if (this.#booted) return this;
    const ENV = Config.loadEnv(this.baseDir);
    this.config.load("app", {
      name: "MiniFW",
      env: ENV.APP_ENV ?? "development",
      debug: (ENV.APP_ENV ?? "development") !== "production",
      secret: ENV.APP_SECRET ?? "dev-secret",
    });
    this.config.load("http", { rateLimit: { max: 100, windowMs: 60_000 } });
    this.#booted = true;
    return this;
  }

  /** Middlewareها با ترتیب (Lifecycle #14) */
  use(mw) { this.#pipeline.use(mw); return this; }

  /** ثبت مسیرها */
  get(p, h)    { this.router.get(p, h);    return this; }
  post(p, h)   { this.router.post(p, h);   return this; }
  put(p, h)    { this.router.put(p, h);    return this; }
  patch(p, h)  { this.router.patch(p, h); return this; }
  delete(p, h) { this.router.delete(p, h); return this; }

  /** دیباگ-لاگ داخلی (#225) — ورودی می‌تواند رشته یا {level, message} باشد */
  emit(levelOrEntry, message) {
    const entry = typeof levelOrEntry === "string"
      ? { level: levelOrEntry, message }
      : { ...levelOrEntry };
    this.#logger.push({ at: new Date().toISOString(), ...entry });
  }
  logs() { return [...this.#logger]; }

  /** مدیریت یک درخواست — تمام مسیر Middleware→Router→Controller→Exception */
  async handle(request) {
    const response = Response.make();
    const ctx = { app: this, request, response, user: null };

    try {
      const match = this.router.match(request.method, request.path);
      if (!match) {
        throw Object.assign(new Error(`مسیر «${request.method} ${request.path}» یافت نشد`), { status: 404 });
      }
      request.params = match.params;

      const result = await this.#pipeline.run(ctx, match.handler);
      // اگر handler خودش Response ساخته که finalize می‌شود؛
      // اگر رشته/آبجکت برگردانده، همان را پاسخ می‌دهیم
      if (result instanceof Response) return result.finalize();
      if (result !== undefined) response.json(result);
      return response.finalize();
    } catch (err) {
      return this.#renderError(err, ctx);           // Exception Handler (#15)
    }
  }

  /** تبدیل استثنا به پاسخ HTTP — user-friendly در production، کامل در debug */
  #renderError(err, ctx) {
    const status = err.status ?? 500;
    const debug = this.config.get("app.debug", true);
    this.emit("error", `${status}: ${err.message}`);
    this.events.dispatch("app.error", { status, message: err.message });

    if (err instanceof DataValidationError) {
      return Response.make().status(422).json({ error: "اعتبارسنجی ناموفق", errors: err.errors }).finalize();
    }
    const body = { error: err.message ?? "خطای داخلی سرور" };
    if (debug && status >= 500) {
      body.stack = String(err.stack ?? "").split("\n").slice(0, 4);
    }
    return Response.make().status(status).json(body).finalize();
  }

  /** کمک: ساخت Request و handle در یک قدم (برای تست/دمو) */
  async send({ method = "GET", url = "/", headers = {}, body = {} }) {
    return this.handle(new Request({ method, url, headers, body }));
  }
}
