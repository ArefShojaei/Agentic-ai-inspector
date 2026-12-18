// 🚀 نقطه‌ی ورود MiniFW — ثبت سرویس‌ها، دموی کامل CMS و تست end-to-end
// اجرا:  node project/src/main.js

import { Application } from "./core/application.js";
import { registerProviders } from "./http/providers.js";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { writeFileSync } from "node:fs";

const baseDir = join(dirname(fileURLToPath(import.meta.url)), "..");

// ۱) ساخت اپ + ثبت Providerها
const app = new Application(baseDir);
registerProviders(app);

// ۲) یک شنونده‌ی رویداد نمونه (Notification #76 از راه Event Dispatcher #12)
app.events.onPattern("article.*", ({ article }) => {
  app.emit("info", `🔔 رویداد مقاله: ${article?.title ?? "?"}`);
});
app.events.on("comment.created", ({ comment }) => {
  app.emit("info", `🔔 دیدگاه جدید #${comment.id} در انتظار تأیید`);
});

// ۳) seed داده‌ی اولیه (Seeder #130)
const auth = app.container.resolve("auth");
auth.register({ name: "مدیر سیستم", email: "admin@mini.dev", password: "admin1234", role: "admin" });
auth.register({ name: "سارا نویسنده", email: "sara@mini.dev", password: "sara12345", role: "editor" });

// ۴) سناریوی end-to-end — مثل یک مرورگر با curl رفتار می‌کنیم
const out = [];
const show = (title, res) => {
  out.push(`\n■■ ${title}`);
  out.push(`   → ${res.status}`);
  if (res.body) {
    try { out.push(`   ← ${JSON.stringify(JSON.parse(res.body), null, 1).slice(0, 400)}`); }
    catch { out.push(`   ← ${res.body}`); }
  }
};

// health
show("GET /health", await app.send({ url: "/health" }));

// ثبت‌نام و ورود
show("POST /register", await app.send({
  method: "POST", url: "/register",
  headers: { "content-type": "application/json" },
  body: { name: "کاربر جدید", email: "new@user.dev", password: "pass1234", password_confirm: "pass1234" },
}));

const loginRes = await app.send({
  method: "POST", url: "/login",
  headers: { "content-type": "application/json" },
  body: { email: "sara@mini.dev", password: "sara12345" },
});
show("POST /login (editor)", loginRes);
const { token: saraToken, csrfToken: saraCsrf } = JSON.parse(loginRes.body);
const saraHeaders = { "x-auth-token": saraToken, "content-type": "application/json", "x-csrf-token": saraCsrf };

// ساخت دسته و مقاله
show("POST /categories", await app.send({
  method: "POST", url: "/categories", headers: saraHeaders, body: { name: "برنامه‌نویسی" },
}));
const catRes = await app.send({ url: "/categories" });
const cat = JSON.parse(catRes.body).data[0];

const artRes = await app.send({
  method: "POST", url: "/articles", headers: saraHeaders,
  body: { title: "آموزش JavaScript از صفر", content: "JavaScript زبان وب است و ...", categoryId: cat.id },
});
show("POST /articles (editor)", artRes);
const article = JSON.parse(artRes.body);

// مقاله هنوز draft است → عمومی 404 می‌دهد:
show("GET /articles/1 (هنوز draft!)", await app.send({ url: "/articles/1" }));

// انتشار
show("POST /articles/1/publish", await app.send({
  method: "POST", url: `/articles/${article.id}/publish`, headers: saraHeaders,
}));

// حالا عمومی دیده می‌شود:
show("GET /articles", await app.send({ url: "/articles" }));
show("GET /articles/1 (بازدید++)", await app.send({ url: "/articles/1" }));

// لایک + دیدگاه (رویدادها را ببینید)
show("POST /articles/1/like", await app.send({
  method: "POST", url: `/articles/${article.id}/like`, headers: saraHeaders,
}));
show("POST /articles/1/comments", await app.send({
  method: "POST", url: `/articles/${article.id}/comments`, headers: saraHeaders,
  body: { content: "مقاله فوق‌العاده‌ای بود، ممنون!" },
}));
show("GET /articles/1/comments (خالی تا تأیید)", await app.send({ url: `/articles/${article.id}/comments` }));

// moderation توسط admin
const adminLogin = await app.send({
  method: "POST", url: "/login",
  headers: { "content-type": "application/json" },
  body: { email: "admin@mini.dev", password: "admin1234" },
});
const adminHeaders = { "x-auth-token": JSON.parse(adminLogin.body).token, "content-type": "application/json" };

const pending = await app.send({ url: "/admin/comments/pending", headers: adminHeaders });
show("GET /admin/comments/pending", pending);
const pendingComment = JSON.parse(pending.body).data[0];

show("PATCH /comments/1/moderate", await app.send({
  method: "PATCH", url: `/comments/${pendingComment.id}/moderate`, headers: adminHeaders,
  body: { decision: "approved" },
}));
show("GET /articles/1/comments (بعد تأیید)", await app.send({ url: `/articles/${article.id}/comments` }));

// خطاها: 404، 401، 403، 422
show("GET /not-exists (404)", await app.send({ url: "/not-exists" }));
show("POST /articles بدون ورود (401)", await app.send({ method: "POST", url: "/articles", body: {} }));
show("POST /register با داده غلط (422)", await app.send({
  method: "POST", url: "/register", body: { name: "ع", email: "بد", password: "1" },
}));
show("GET /admin/dashboard با editor؟ (403 دیده نمی‌شود چون editor مجاز است)", await app.send({
  url: "/admin/dashboard", headers: saraHeaders,
}));

// ۵) صف و رویدادها را تمام کن
await app.container.resolve("queue").flush();

// ۶) گزارش نهایی
out.push("\n═══ لاگ‌های اپلیکیشن (#225 Logger) ═══");
for (const l of app.logs()) out.push(`  [${l.level}] ${l.message}`);

out.push("\n═══ سیستم‌های فایل زمینه که در MiniFW فعال شدند ═══");
out.push("  Routing #1 · Request #3 · Response #4 · Middleware #5 · Controller #6");
out.push("  Container #7 · DI #8 · Config #9 · Env #10 · Events #11 · Dispatcher #12 · Observer #13");
out.push("  Lifecycle #14 · Exception Handler #15 · Service Provider #18");
out.push("  Auth #21 · Login #23 · Register #24 · Logout #25 · Token #28");
out.push("  Rate Limiter #39 · CSRF #40 · CORS #43 · Security Headers #44");
out.push("  Admin Panel #54 · Dashboard #55 · Article #57 · Category #58");
out.push("  Comment #60 · Like #61 · Moderation #66 · Draft #69 · Publishing #70 · Slug #72");
out.push("  Validation #134 · Pagination #138 · Filtering #141 · Sorting #142");
out.push("  Repository #128 · Soft Delete #147 · Queue #169 · Job #170 · Retry #174");
out.push("  Event Notification #76 · Logger #225 · Health Check #232");

const report = out.join("\n");
console.log(report);
writeFileSync(join(baseDir, "demo-output.txt"), report, "utf-8");
console.log("\n✅ گزارش در project/demo-output.txt هم ذخیره شد.");
