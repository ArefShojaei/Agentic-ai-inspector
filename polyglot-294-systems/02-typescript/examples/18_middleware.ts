// مثال ۱۸: Middleware System (#5) — با اینترفیس و Pipeline تایپ‌دار
// اجرا: node dist/18_middleware.js

interface HttpContext {
  request: { method: string; path: string; headers: Record<string, string>; ip: string };
  response: { status: number; body: string };
  user?: { id: number; name: string; role: "admin" | "editor" | "reader" };
}

type Next = () => string;
interface Middleware {
  (ctx: HttpContext, next: Next): string;
}

class Pipeline {
  private stack: Middleware[] = [];
  use(mw: Middleware): this { this.stack.push(mw); return this; }

  run(ctx: HttpContext, final: Middleware): string {
    let index = -1;
    const dispatch = (i: number): string => {
      if (i <= index) throw new Error("next() دو بار!");
      index = i;
      const mw = i < this.stack.length ? this.stack[i] : final;
      return mw(ctx, () => dispatch(i + 1));
    };
    return dispatch(0);
  }
}

// ---------- middlewareهای واقعی ----------
const logger: Middleware = (ctx, next) => {
  const result = next();
  console.log(`📝 ${ctx.request.method} ${ctx.request.path} → ${ctx.response.status}`);
  return result;
};

const auth: Middleware = (ctx, next) => {
  const token = ctx.request.headers["x-auth-token"];
  if (!token) {
    ctx.response.status = 401;
    return "⛔ ورود لازم است";
  }
  ctx.user = { id: 1, name: "سارا", role: "editor" };
  return next();
};

const adminOnly: Middleware = (ctx, next) => {
  if (ctx.user?.role !== "admin") {                       // optional chaining + literal union
    ctx.response.status = 403;
    return "⛔ فقط admin";
  }
  return next();
};

// ---------- سناریو ----------
const pipeline = new Pipeline();
pipeline.use(logger).use(auth).use(adminOnly);

const controller: Middleware = (ctx) => {
  ctx.response.status = 200;
  return `✅ خوش آمدی ${ctx.user?.name} (داشبورد)`;
};

const make = (headers: Record<string, string>): HttpContext => ({
  request: { method: "GET", path: "/admin", headers, ip: "1.1.1.1" },
  response: { status: 0, body: "" },
});

console.log(pipeline.run(make({}), controller), "\n");
console.log(pipeline.run(make({ "x-auth-token": "t" }), controller), "\n");
// حالا admin را شبیه‌سازی می‌کنیم (auth یک editor می‌سازد → 403 می‌گیریم):
const asAdmin = make({ "x-auth-token": "t" });
const p2 = new Pipeline().use(logger).use((ctx, next) => {
  ctx.user = { id: 2, name: "مدیر", role: "admin" };      // شبیه‌سازی نقش admin
  return next();
});
console.log(p2.run(asAdmin, controller));
