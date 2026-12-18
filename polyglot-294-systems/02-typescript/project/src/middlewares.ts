// 🧰 Middlewareهای آماده (#5 + #39..#44)
import type { Middleware, Context, AuthUser, ResponseShape } from "./types.js";

/** Logger (#225) */
export const logger: Middleware = (ctx, next) => {
  const start = Date.now();
  const result = next();
  const ms = Date.now() - start;
  ctx.app.emit({
    level: "info",
    message: `${ctx.request.method} ${ctx.request.path} → ${ctx.response.statusCode} (${ms}ms)`,
    at: new Date().toISOString(),
  });
  return result;
};

/** Rate Limiter (#39) */
export function rateLimiter({ max = 100, windowMs = 60_000 } = {}): Middleware {
  const hits = new Map<string, number[]>();
  return (ctx, next): ResponseShape | Record<string, unknown> | string | void => {
    const now = Date.now();
    const recent = (hits.get(ctx.request.ip) ?? []).filter(t => now - t < windowMs);
    if (recent.length >= max) {
      return ctx.response.status(429).json({ error: "درخواست‌ها بیش از حد مجاز" });
    }
    recent.push(now);
    hits.set(ctx.request.ip, recent);
    return next();
  };
}

/** CORS (#43) */
export function cors(origins = "*"): Middleware {
  return (ctx, next): ResponseShape | Record<string, unknown> | string | void => {
    ctx.response.header("access-control-allow-origin", origins);
    ctx.response.header("access-control-allow-headers", "content-type,x-auth-token");
    if (ctx.request.method === ("OPTIONS" as string)) {
      ctx.response.status(204);
      return ctx.response.final;      // ResponseShape — خروجی مجاز
    }
    return next();
  };
}

/** Security Headers (#44) */
export const securityHeaders: Middleware = (ctx, next) => {
  const result = next();
  ctx.response.header("x-content-type-options", "nosniff");
  ctx.response.header("x-frame-options", "DENY");
  return result;
};

/** Authentication (#21) — ctx.user را تزریق می‌کند */
export const auth: Middleware = (ctx, next) => {
  const token = ctx.request.headers["x-auth-token"]
    ?? ctx.request.headers["authorization"]?.replace(/^Bearer\s+/i, "");
  if (!token) return ctx.response.status(401).json({ error: "برای این مسیر باید وارد شوید" });
  const user: AuthUser | null = ctx.app.auth.check(token);
  if (!user) return ctx.response.status(401).json({ error: "توکن نامعتبر است" });
  ctx.user = user;
  return next();
}

/** Guard: فقط نقش‌های مجاز */
export function roleGuard(...roles: string[]): Middleware {
  return (ctx, next): ResponseShape | Record<string, unknown> | string | void => {
    if (!ctx.user || !roles.includes(ctx.user.role)) {
      return ctx.response.status(403).json({ error: "برای این عملیات نقش کافی ندارید" });
    }
    return next();
  };
}
