// مثال ۲۳: Middleware System (#5) — پردازش‌های قبل و بعد از درخواست
// اجرا: node examples/23_middleware.js
//
// الگوی پیازی (onion): هر middleware درخواست را می‌گیرد، کاری می‌کند،
// و با next() به لایه بعدی می‌دهد؛ پاسخ هم مسیر برگشت را طی می‌کند.

class Pipeline {
  #middlewares = [];
  use(mw) { this.#middlewares.push(mw); return this; }

  async run(context, finalHandler) {
    let index = -1;
    const dispatch = async (i) => {
      if (i <= index) throw new Error("next() دو بار صدا زده شد");
      index = i;
      if (i < this.#middlewares.length) {
        return this.#middlewares[i](context, () => dispatch(i + 1));
      }
      return finalHandler(context);          // قلب زنجیره — کنترلر واقعی
    };
    return dispatch(0);
  }
}

// ---------------- Middlewareهای نمونه ----------------
const logging = async (ctx, next) => {
  const start = Date.now();
  const result = await next();               // ← قبل: هر کاری قبل از کنترلر
  console.log(`📝 ${ctx.method} ${ctx.url} → ${ctx.status} (${Date.now() - start}ms)`);
  return result;                             // ← بعد: هر کاری بعد از پاسخ
};

const auth = async (ctx, next) => {
  if (!ctx.headers["x-token"]) {
    ctx.status = 401;
    return "⛔ احراز هویت لازم است";           // زنجیره را قطع می‌کند
  }
  ctx.user = { id: 1, name: "سارا", role: "admin" };
  return next();
};

const rateLimiter = (() => {
  const hits = new Map();                    // ip → timestamps
  return async (ctx, next) => {
    const now = Date.now();
    const list = (hits.get(ctx.ip) ?? []).filter(t => now - t < 10_000);
    if (list.length >= 3) {
      ctx.status = 429;
      return "🚫 تعداد درخواست بیش از حد (Rate Limiter #39)";
    }
    list.push(now);
    hits.set(ctx.ip, list);
    return next();
  };
})();

// ---------------- اجرای Pipeline ----------------
const pipeline = new Pipeline();
pipeline.use(logging).use(rateLimiter).use(auth);

const controller = (ctx) => {
  ctx.status = 200;
  return `✅ سلام ${ctx.user.name}! داده‌ی محافظت‌شده`;
};

async function send(ctx) {
  const body = await pipeline.run(ctx, controller);
  console.log("پاسخ:", body, "\n");
}

await send({ method: "GET", url: "/dashboard", ip: "1.1.1.1", headers: { "x-token": "abc" } });
await send({ method: "GET", url: "/dashboard", ip: "1.1.1.1", headers: {} });           // 401
await send({ method: "GET", url: "/dashboard", ip: "2.2.2.2", headers: { "x-token": "x" } });
await send({ method: "GET", url: "/dashboard", ip: "2.2.2.2", headers: { "x-token": "x" } });
await send({ method: "GET", url: "/dashboard", ip: "2.2.2.2", headers: { "x-token": "x" } }); // 429
