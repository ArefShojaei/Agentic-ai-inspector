// 🚀 نقطه‌ی ورود MiniFW-TS — دموی end-to-end
// اجرا:  node project/src/main.ts   (Node 24+)
// یا:    tsc -p project && node project/dist/main.js

import { Application } from "./application.js";
import { registerProviders } from "./controllers.js";
import { join, dirname } from "node:path";
import { fileURLToPath } from "node:url";
import { writeFileSync } from "node:fs";

const baseDir = join(dirname(fileURLToPath(import.meta.url)), "..");

const app = new Application(baseDir);
registerProviders(app);

// شنونده‌های رویداد (Notification #76 از راه Event Dispatcher)
app.events.onPattern("article.*", (p) => {
  app.emit("info", `🔔 رویداد مقاله #${(p as { articleId: number }).articleId}`);
});
app.events.on("comment.created", (p) => {
  app.emit("info", `🔔 دیدگاه #${p.commentId} در انتظار تأیید`);
});

// seed
app.auth.register("مدیر سیستم", "admin@mini.dev", "admin1234", "admin");
app.auth.register("سارا نویسنده", "sara@mini.dev", "sara12345", "editor");

const out: string[] = [];
const show = (title: string, res: { status: number; body: string | null }) => {
  out.push(`\n■■ ${title}\n   → ${res.status}`);
  if (res.body) out.push(`   ← ${res.body.slice(0, 220)}`);
};

show("GET /health", app.send({ url: "/health" }));

show("POST /register", app.send({
  method: "POST", url: "/register",
  body: { name: "کاربر تازه", email: "new@user.dev", password: "pass1234", password_confirm: "pass1234" },
}));

const loginRes = app.send({
  method: "POST", url: "/login",
  body: { email: "sara@mini.dev", password: "sara12345" },
});
show("POST /login (editor)", loginRes);
const sara = JSON.parse(loginRes.body ?? "{}") as { token: string; csrfToken: string };
const saraHeaders = { "x-auth-token": sara.token };

const catRes = app.send({ method: "POST", url: "/categories", headers: saraHeaders, body: { name: "برنامه‌نویسی" } });
show("POST /categories", catRes);

const artRes = app.send({
  method: "POST", url: "/articles", headers: saraHeaders,
  body: { title: "آموزش TypeScript", content: "TypeScript یعنی JavaScript به‌همراه تایپ...", categoryId: 1 },
});
show("POST /articles (draft)", artRes);

show("GET /articles/1 (draft → 404)", app.send({ url: "/articles/1" }));
show("POST /articles/1/publish", app.send({ method: "POST", url: "/articles/1/publish", headers: saraHeaders }));
show("GET /articles/1 (published)", app.send({ url: "/articles/1" }));
show("POST /articles/1/like", app.send({ method: "POST", url: "/articles/1/like", headers: saraHeaders }));
show("POST /articles/1/comments", app.send({
  method: "POST", url: "/articles/1/comments", headers: saraHeaders,
  body: { content: "عالی بود، ممنون!" },
}));
show("GET /articles/1/comments (تأییدنشده → خالی)", app.send({ url: "/articles/1/comments" }));

const adminLogin = app.send({
  method: "POST", url: "/login",
  body: { email: "admin@mini.dev", password: "admin1234" },
});
const adminHeaders = { "x-auth-token": (JSON.parse(adminLogin.body ?? "{}") as { token: string }).token };

const pending = app.send({ url: "/admin/comments/pending", headers: adminHeaders });
show("GET /admin/comments/pending", pending);
const pendingList = JSON.parse(pending.body ?? "{}") as { data: { id: number }[] };
show("PATCH /comments/1/moderate", app.send({
  method: "PATCH", url: `/comments/${pendingList.data[0].id}/moderate`,
  headers: adminHeaders, body: { decision: "approved" },
}));
show("GET /articles/1/comments (بعد تأیید)", app.send({ url: "/articles/1/comments" }));

show("GET /not-exists (404)", app.send({ url: "/not-exists" }));
show("POST /articles بدون توکن (401)", app.send({ method: "POST", url: "/articles", body: {} }));
show("POST /register با داده غلط (422)", app.send({
  method: "POST", url: "/register", body: { name: "ع", email: "بد", password: "1" },
}));
show("GET /admin/dashboard با editor (staff مجاز → 200)", app.send({
  url: "/admin/dashboard", headers: saraHeaders,
}));
show("GET /admin/dashboard بدون ورود (401)", app.send({ url: "/admin/dashboard" }));

// پایان صف
await app.container.resolve<import("./queue.js").Queue>("queue").flush();

out.push("\n═══ لاگ اپلیکیشن (#225) ═══");
for (const l of app.logs()) out.push(`  [${l.level}] ${l.message}`);

out.push("\n═══ رویدادهای ثبت‌شده (Audit #238) ═══");
for (const e of app.events.history()) out.push(`  • ${e.name} @ ${e.at.slice(11, 19)}`);

out.push("\n═══ سیستم‌های فعال (از فایل زمینه) ═══");
out.push("  Core: Routing#1 Request#3 Response#4 Middleware#5 Controller#6 Container#7 DI#8");
out.push("        Config#9 Env#10 Events#11 Dispatcher#12 Observer#13 Lifecycle#14 Exception#15 Provider#18");
out.push("  Data: Repository#128 Validation#134 Pagination#138 SoftDelete#147");
out.push("  Security: Auth#21 Login#23 Register#24 Logout#25 Token#28 Role#35 Permission#36 Policy#37 Gate#38");
out.push("            RateLimiter#39 CORS#43 SecurityHeaders#44");
out.push("  CMS: Admin#54 Dashboard#55 Article#57 Category#58 Comment#60 Like#61 Moderation#66");
out.push("       Draft#69 Publish#70 Slug#72");
out.push("  Async: Queue#169 Job#170 Retry#174 FailedJobs#175 Priority#176");

const report = out.join("\n");
console.log(report);
writeFileSync(join(baseDir, "demo-output.txt"), report, "utf-8");
console.log("\n✅ گزارش در project/demo-output.txt ذخیره شد.");
