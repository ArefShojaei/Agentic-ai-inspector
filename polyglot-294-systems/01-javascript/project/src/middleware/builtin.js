// 🧰 Middlewareهای آماده — هر کدام یک سیستم از فایل زمینه
// BodyParser (#3) · Logger (#225) · RateLimiter (#39) · Auth (#21) · CORS (#43) · SecurityHeaders (#44)

/** پارس JSON body — درخواست‌های شبیه‌سازی‌شده body از قبل object دارند */
export function bodyParser(ctx, next) {
  const raw = ctx.request.header("content-type") ?? "";
  if (raw.includes("application/json") && typeof ctx.request.body === "string") {
    try { ctx.request.body = JSON.parse(ctx.request.body); }
    catch { return ctx.response.status(400).json({ error: "JSON نامعتبر" }); }
  }
  return next();
}

/** Logger (#225) — ثبت هر درخواست با مدت اجرا */
export function logger(ctx, next) {
  const start = Date.now();
  const result = next();
  const ms = Date.now() - start;
  ctx.app.emit({
    level: "info",
    message: `${ctx.request.method} ${ctx.request.path} → ${ctx.response.statusCode} (${ms}ms)`,
  });
  return result;
}

/** Rate Limiter (#39) — حداکثر max درخواست در window میلی‌ثانیه برای هر IP */
export function rateLimiter({ max = 60, windowMs = 60_000 } = {}) {
  const hits = new Map(); // ip → [timestamps]
  return (ctx, next) => {
    const now = Date.now();
    const recent = (hits.get(ctx.request.ip) ?? []).filter(t => now - t < windowMs);
    if (recent.length >= max) {
      ctx.response.status(429).header("retry-after", String(windowMs / 1000));
      return ctx.response.json({ error: "تعداد درخواست بیش از حد مجاز — کمی بعد تلاش کنید" });
    }
    recent.push(now);
    hits.set(ctx.request.ip, recent);
    return next();
  };
}

/** Authentication middleware (#21) — توکن را از هدر می‌خواند و user را ست می‌کند */
export function auth(ctx, next) {
  const token = ctx.request.header("x-auth-token")
    ?? ctx.request.header("authorization")?.replace(/^Bearer\s+/i, "");
  if (!token) {
    return ctx.response.status(401).json({ error: "برای این مسیر باید وارد شوید" });
  }
  const user = ctx.app.auth.check(token);        // Token Manager (#28)
  if (!user) {
    return ctx.response.status(401).json({ error: "توکن نامعتبر یا منقضی شده است" });
  }
  ctx.user = user;                                // در کنترلر: ctx.user
  return next();
}

/** CORS Manager (#43) */
export function cors({ origins = "*", methods = "GET,POST,PUT,PATCH,DELETE,OPTIONS" } = {}) {
  return (ctx, next) => {
    ctx.response.header("access-control-allow-origin", origins);
    ctx.response.header("access-control-allow-methods", methods);
    ctx.response.header("access-control-allow-headers", "content-type,x-auth-token");
    if (ctx.request.method === "OPTIONS") {
      return ctx.response.status(204);             // preflight
    }
    return next();
  };
}

/** Security Headers (#44) */
export function securityHeaders(ctx, next) {
  const result = next();
  ctx.response
    .header("x-content-type-options", "nosniff")
    .header("x-frame-options", "DENY")
    .header("x-xss-protection", "1; mode=block")
    .header("referrer-policy", "no-referrer");
  return result;
}

/** CSRF Protection (#40) — برای متدهای تغییردهنده، توکن csrf را چک می‌کند */
export function csrf(ctx, next) {
  const safe = ["GET", "HEAD", "OPTIONS"];
  if (safe.includes(ctx.request.method)) return next();
  const token = ctx.request.header("x-csrf-token");
  const session = ctx.app.auth.currentSession(ctx);
  if (!token || !session || token !== session.csrfToken) {
    return ctx.response.status(403).json({ error: "توکن CSRF نامعتبر" });
  }
  return next();
}
