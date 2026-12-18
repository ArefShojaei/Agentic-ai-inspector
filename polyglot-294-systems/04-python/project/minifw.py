#!/usr/bin/env python3
# 🚀 MiniFW-Python — مینی‌فریم‌ورک CMS (الگوهای فایل زمینه سیستم.md)
# اجرا: python3 project/minifw.py
"""سیستم‌ها: Routing#1 Request#3 Response#4 Middleware#5 Controller#6 Container#7
DI#8 Config#9 Events#11..13 Exception#15 Auth#21..40 Validation#134 Repository#128
Queue#169 CMS#57..72 — همه در این فایل، با کلاس‌های مستقل و کامنت فارسی."""
from __future__ import annotations
import hashlib, os, re, time
from dataclasses import dataclass, field

# ---------------- Errors (#15) ----------------
class AppError(Exception):
    def __init__(self, msg, status=500):
        super().__init__(msg)
        self.status = status
class ValidationError(AppError):
    def __init__(self, errors):
        super().__init__("اعتبارسنجی ناموفق", 422)
        self.errors = errors

# ---------------- Container (#7) + DI (#8) ----------------
class Container:
    def __init__(self):
        self._binds, self._singletons, self._shared = {}, {}, set()
    def bind(self, k, f):
        self._binds[k] = f; return self
    def singleton(self, k, f):
        self._binds[k] = f; self._shared.add(k); return self
    def resolve(self, k):
        if k in self._singletons: return self._singletons[k]
        if k not in self._binds: raise AppError(f"binding «{k}» ثبت نشده")
        obj = self._binds[k](self)
        if k in self._shared: self._singletons[k] = obj
        return obj

# ---------------- Events (#11..13) ----------------
class EventBus:
    def __init__(self):
        self.listeners, self.audit = [], []
    def on(self, pattern, fn):
        self.listeners.append((pattern, fn)); return self
    def dispatch(self, name, payload=None):
        self.audit.append((name, time.strftime("%H:%M:%S")))
        for pat, fn in self.listeners:
            if pat == name or (pat.endswith(".*") and name.startswith(pat[:-1])):
                fn(payload or {})

# ---------------- Repository (#128) ----------------
class InMemoryRepo:
    def __init__(self):
        self._items, self._next, self._trashed = {}, 1, set()
    @staticmethod
    def _k(id): return int(id) if str(id).isdigit() else id
    def create(self, data):
        item = {"id": self._next, **data, "createdAt": time.strftime("%FT%T")}
        self._items[self._next] = item; self._next += 1
        return dict(item)
    def find(self, id):
        k = self._k(id)
        return dict(self._items[k]) if k in self._items and k not in self._trashed else None
    def all(self, page=1, per_page=10, filter=None, sort=None, search=None, fields=()):
        items = [dict(v) for k, v in self._items.items() if k not in self._trashed]
        if filter: items = [i for i in items if all(i.get(k) == v for k, v in filter.items())]
        if search and fields:
            items = [i for i in items if any(search.lower() in str(i.get(f, "")).lower() for f in fields)]
        if sort: items.sort(key=lambda i: str(i.get(sort["by"], "")), reverse=sort["dir"] == "desc")
        total = len(items)
        return {"data": items[(page-1)*per_page:page*per_page],
                "meta": {"total": total, "page": page, "per_page": per_page}}
    def update(self, id, changes):
        k = self._k(id)
        if k not in self._items or k in self._trashed: return None
        self._items[k].update(changes); return dict(self._items[k])
    def delete(self, id):                # Soft Delete #147
        k = self._k(id)
        if k not in self._items: return False
        self._trashed.add(k); return True
    def count(self):
        return sum(1 for k in self._items if k not in self._trashed)

# ---------------- Auth (#21..#40) ----------------
ROLE_PERMS = {"admin": {"article.create", "article.update", "article.delete", "comment.moderate", "user.manage"},
              "editor": {"article.create", "article.update", "comment.moderate"},
              "reader": set()}

def hash_pw(pw, salt=None):
    salt = salt or os.urandom(8).hex()
    return salt, hashlib.sha256((salt + pw).encode()).hexdigest()

class AuthService:
    def __init__(self):
        self.users, self.tokens = {}, {}
    def _public(self, u): return {k: v for k, v in u.items() if k not in ("salt", "hash")}
    def register(self, name, email, pw, role="reader"):
        if email in self.users: raise AppError("ایمیل تکراری", 409)
        salt, h = hash_pw(pw)
        self.users[email] = {"id": len(self.users) + 1, "name": name, "email": email,
                             "role": role, "salt": salt, "hash": h}
        return self._public(self.users[email])
    def login(self, email, pw):
        u = self.users.get(email)
        if not u or hash_pw(pw, u["salt"])[1] != u["hash"]:
            raise AppError("ایمیل یا رمز اشتباه", 401)
        token = os.urandom(16).hex()
        self.tokens[token] = u["id"]
        return {"token": token, "user": self._public(u)}
    def check(self, token):
        uid = self.tokens.get(token)
        for u in self.users.values():
            if u["id"] == uid: return self._public(u)
        return None
    def all(self): return [self._public(u) for u in self.users.values()]

def can(user, perm): return bool(user) and perm in ROLE_PERMS[user["role"]]
gate = can
def policy_update(u, a): return can(u, "article.update") and (u["role"] == "admin" or a["authorId"] == u["id"])
def policy_delete(u, a): return can(u, "article.delete") and (u["role"] == "admin" or a["authorId"] == u["id"])

# ---------------- Validation (#134) ----------------
RULES = {
    "required": lambda v, d, a: v is not None and str(v).strip() != "",
    "email":    lambda v, d, a: v is None or re.match(r"^[^@\s]+@[^@\s]+\.[^@\s]+$", str(v)),
    "min":      lambda v, d, a: v is None or len(str(v)) >= a,
    "numeric":  lambda v, d, a: v is None or str(v).replace(".", "", 1).isdigit(),
    "confirmed":lambda v, d, a: v is None or v == d.get(a),
}
def validate(data, rules):
    errors, clean = {}, {}
    for f, checks in rules.items():
        v = data.get(f)
        for name, *args in checks:
            if not RULES[name](v, data, args[0] if args else None):
                errors.setdefault(f, []).append(f"«{f}» {name} مشکل دارد")
                break
        if v is not None and f not in errors: clean[f] = v
    if errors: raise ValidationError(errors)
    return clean

# ---------------- Routing (#1) + Request/Response (#3/#4) + Middleware (#5) ----------------
@dataclass
class Request:
    method: str = "GET"
    path: str = "/"
    params: dict = field(default_factory=dict)
    query: dict = field(default_factory=dict)
    body: dict = field(default_factory=dict)
    headers: dict = field(default_factory=dict)
    ip: str = "127.0.0.1"

class Response:
    def __init__(self): self.status, self.headers, self.body = 200, {}, None
    def json(self, data, status=None):
        if status: self.status = status
        import json
        self.body = json.dumps(data, ensure_ascii=False)
        return self

class Router:
    def __init__(self): self.routes = []
    def _compile(self, pattern):
        params = re.findall(r"\{(\w+)\}", pattern)
        rx = re.sub(r"\\\w+|\{\w+\}", "([^/]+)", pattern.replace("{", "{"))
        rx = re.sub(r"\{(\w+)\}", "([^/]+)", pattern)
        return re.compile(f"^{rx}/?$"), params
    def _add(self, m, p, h):
        rx, params = self._compile(p)
        self.routes.append((m, rx, params, h)); return self
    def get(self, p, h): return self._add("GET", p, h)
    def post(self, p, h): return self._add("POST", p, h)
    def put(self, p, h): return self._add("PUT", p, h)
    def patch(self, p, h): return self._add("PATCH", p, h)
    def delete(self, p, h): return self._add("DELETE", p, h)
    def match(self, method, path):
        for m, rx, params, h in self.routes:
            if m == method and (mt := rx.match(path)):
                return h, dict(zip(params, mt.groups()))
        return None, {}

def middleware(*mws):
    def wrap(core):
        def run(ctx, i=0):
            if i < len(mws): return mws[i](ctx, lambda: run(ctx, i + 1))
            return core(ctx)
        return run
    return wrap

def mw_logger(ctx, nxt):
    t0 = time.perf_counter()
    res = nxt()
    ctx["app"].log.append(f"📝 {ctx['req'].method} {ctx['req'].path} → {ctx['res'].status} ({(time.perf_counter()-t0)*1000:.1f}ms)")
    return res

def mw_auth(ctx, nxt):
    token = ctx["req"].headers.get("x-auth-token")
    user = ctx["app"].auth.check(token) if token else None
    if not user:
        return ctx["res"].json({"error": "برای این مسیر باید وارد شوید"}, 401)
    ctx["user"] = user
    return nxt()

def staff_guard(ctx, nxt):
    if ctx.get("user", {}).get("role") not in ("admin", "editor"):
        return ctx["res"].json({"error": "نقش کافی نیست"}, 403)
    return nxt()

# ---------------- CMS Services (#57..#72) ----------------
class ArticleService:
    def __init__(self, repo: InMemoryRepo, bus: EventBus):
        self.repo, self.bus = repo, bus
    @staticmethod
    def slugify(t): return re.sub(r"-{2,}", "-", re.sub(r"[^\w\u0600-\u06FF]+", "-", t.lower())).strip("-") or "post"
    def create(self, user, data):
        art = self.repo.create({"title": data["title"], "content": data.get("content", ""),
                                "slug": ArticleService.slugify(data["title"]),
                                "authorId": user["id"], "categoryId": data.get("categoryId"),
                                "status": "draft", "views": 0})
        self.bus.dispatch("article.created", {"id": art["id"], "title": art["title"]})
        return art
    def publish(self, user, id):
        art = self.repo.find(id)
        if not art: raise AppError("مقاله یافت نشد", 404)
        if not (user["role"] == "admin" or art["authorId"] == user["id"]):
            raise AppError("فقط نویسنده یا مدیر", 403)
        upd = self.repo.update(id, {"status": "published"})
        self.bus.dispatch("article.published", {"id": upd["id"], "title": upd["title"]})
        return upd
    def read(self, id):
        art = self.repo.find(id)
        if not art or art["status"] != "published": raise AppError("مقاله یافت نشد", 404)
        return self.repo.update(id, {"views": art["views"] + 1})
    def published(self, q):
        return self.repo.all(page=int(q.get("page", 1)), filter={"status": "published"},
                             search=q.get("q"), fields=("title", "content"))
    def update_for(self, user, id, changes):
        art = self.repo.find(id)
        if not art: raise AppError("مقاله یافت نشد", 404)
        if not policy_update(user, art): raise AppError("اجازه‌ی ویرایش ندارید", 403)
        return self.repo.update(id, changes)
    def delete_for(self, user, id):
        art = self.repo.find(id)
        if not art: raise AppError("مقاله یافت نشد", 404)
        if not policy_delete(user, art): raise AppError("اجازه‌ی حذف ندارید", 403)
        self.repo.delete(id)
        self.bus.dispatch("article.deleted", {"id": art["id"]})

class CommentService:
    def __init__(self, repo): self.repo = repo
    def add(self, user, article_id, content):
        c = self.repo.create({"articleId": int(article_id), "userId": user["id"],
                              "content": content, "status": "pending"})
        return c
    def moderate(self, user, id, decision):
        if not can(user, "comment.moderate"): raise AppError("مجوز مدیریت دیدگاه ندارید", 403)
        upd = self.repo.update(id, {"status": decision})
        if not upd: raise AppError("دیدگاه یافت نشد", 404)
        return upd
    def approved(self, article_id):
        return self.repo.all(filter={"articleId": int(article_id), "status": "approved"})["data"]
    def pending(self): return self.repo.all(filter={"status": "pending"})["data"]

# ---------------- Queue (#169..#175) ----------------
class Queue:
    def __init__(self): self.jobs, self.failed, self.stats = [], [], {"ok": 0, "failed": 0}
    def push(self, name, payload, run, attempts=0):
        self.jobs.append({"name": name, "payload": payload, "run": run, "attempts": attempts})
    def flush(self, max_attempts=3):
        while self.jobs:
            job = self.jobs.pop(0)
            try:
                job["run"](job["payload"]); self.stats["ok"] += 1
            except Exception as e:
                job["attempts"] += 1
                if job["attempts"] < max_attempts: self.jobs.append(job)
                else:
                    self.failed.append(job); self.stats["failed"] += 1

# ---------------- Application (#14/#15/#18) ----------------
class Application:
    def __init__(self):
        self.container = Container()
        self.bus = EventBus()
        self.router = Router()
        self.auth = AuthService()
        self.log = []
        self.repos = {"articles": InMemoryRepo(), "comments": InMemoryRepo()}
        self.queue = Queue()
        self.articles = ArticleService(self.repos["articles"], self.bus)
        self.comments = CommentService(self.repos["comments"])
        self._boot()

    def _boot(self):                     # Service Provider (#18)
        bus = self.bus
        bus.on("article.*", lambda p: self.log.append(f"🔔 رویداد مقاله #{p.get('id')}"))
        bus.on("comment.created", lambda p: self.log.append(f"🔔 دیدگاه جدید (pending)"))
        self.router.get("/health", lambda ctx: ctx["res"].json({"status": "ok", "app": "MiniFW-Py"}))
        self.router.post("/register", self._h_register)
        self.router.post("/login", self._h_login)
        self.router.get("/articles", self._h_list)
        self.router.get("/articles/{id}", self._h_show)
        self.router.post("/articles", self._authed(self._h_create))
        self.router.put("/articles/{id}", self._authed(self._h_update))
        self.router.delete("/articles/{id}", self._authed(self._h_delete))
        self.router.post("/articles/{id}/publish", self._authed(self._h_publish))
        self.router.post("/articles/{id}/comments", self._authed(self._h_comment))
        self.router.get("/articles/{id}/comments", self._h_comments)
        self.router.post("/articles/{id}/like", self._authed(self._h_like))
        self.router.patch("/comments/{id}/moderate", self._staff(self._h_moderate))
        self.router.get("/admin/dashboard", self._staff(self._h_dashboard))

    def _authed(self, fn):
        return middleware(mw_logger, mw_auth)(fn)
    def _staff(self, fn):
        return middleware(mw_logger, mw_auth, staff_guard)(fn)

    def handle(self, req: Request) -> Response:
        res = Response()
        ctx = {"app": self, "req": req, "res": res, "user": None}
        try:
            handler, params = self.router.match(req.method, req.path)
            if not handler:
                raise AppError(f"مسیر «{req.method} {req.path}» یافت نشد", 404)
            req.params = params
            return handler(ctx) or res
        except AppError as e:
            self.log.append(f"⛔ {e.status}: {e}")
            body = {"error": str(e)}
            if isinstance(e, ValidationError): body["errors"] = e.errors
            return res.json(body, e.status)
        except Exception as e:                       # Error Handler (#16)
            self.log.append(f"💥 500: {e}")
            return res.json({"error": str(e)}, 500)

    # ---- handlers ----
    def _h_register(self, ctx):
        data = validate(ctx["req"].body, {"name": [("required",), ("min", 3)],
                                           "email": [("required",), ("email",)],
                                           "password": [("required",), ("min", 8), ("confirmed", "password_confirm")]})
        user = self.auth.register(data["name"], data["email"], data["password"])
        self.queue.push("email.welcome", {"to": data["email"]},
                        lambda p: self.log.append(f"📧 (queue) ایمیل به {p['to']}"))
        return ctx["res"].json({"message": "ثبت‌نام موفق", "user": user})
    def _h_login(self, ctx):
        data = validate(ctx["req"].body, {"email": [("required",), ("email",)], "password": [("required",)]})
        return ctx["res"].json(self.auth.login(data["email"], data["password"]))
    def _h_list(self, ctx): return ctx["res"].json(self.articles.published(ctx["req"].query))
    def _h_show(self, ctx): return ctx["res"].json(self.articles.read(ctx["req"].params["id"]))
    def _h_create(self, ctx):
        if not gate(ctx["user"], "article.create"):
            return ctx["res"].json({"error": "مجوز ساخت مقاله ندارید"}, 403)
        data = validate(ctx["req"].body, {"title": [("required",), ("min", 3)],
                                           "content": [("required",), ("min", 10)]})
        return ctx["res"].json(self.articles.create(ctx["user"], data))
    def _h_update(self, ctx):
        data = validate(ctx["req"].body, {"title": [("min", 3)], "content": [("min", 10)]})
        return ctx["res"].json(self.articles.update_for(ctx["user"], ctx["req"].params["id"], data))
    def _h_delete(self, ctx):
        self.articles.delete_for(ctx["user"], ctx["req"].params["id"])
        return ctx["res"].json({"deleted": True})
    def _h_publish(self, ctx): return ctx["res"].json(self.articles.publish(ctx["user"], ctx["req"].params["id"]))
    def _h_comment(self, ctx):
        data = validate(ctx["req"].body, {"content": [("required",), ("min", 2)]})
        c = self.comments.add(ctx["user"], ctx["req"].params["id"], data["content"])
        self.bus.dispatch("comment.created", {"id": c["id"]})
        return ctx["res"].json({"message": "دیدگاه ثبت شد و منتظر تأیید است", "comment": c})
    def _h_comments(self, ctx): return ctx["res"].json({"data": self.comments.approved(ctx["req"].params["id"])})
    def _h_moderate(self, ctx):
        decision = ctx["req"].body.get("decision", "approved")
        return ctx["res"].json(self.comments.moderate(ctx["user"], ctx["req"].params["id"], decision))
    def _h_like(self, ctx):
        art_id = int(ctx["req"].params["id"])
        repo = self.repos["articles"]
        # likes را در comments repo نگه نمی‌کنیم — مثل ساده: در articles repo لیک‌ها با prefix
        likes = repo.all(filter={"articleId": art_id, "_likeUser": ctx["user"]["id"]})["data"]
        if likes:
            repo.delete(likes[0]["id"]); liked = False
        else:
            repo.create({"articleId": art_id, "_likeUser": ctx["user"]["id"]}); liked = True
        total = len(repo.all(filter={"articleId": art_id, "_likeUser": None})["data"]) or \
                sum(1 for a in repo.all()["data"] if a.get("articleId") == art_id and "_likeUser" in a)
        return ctx["res"].json({"liked": liked, "totalLikes": total})
    def _h_dashboard(self, ctx):
        return ctx["res"].json({"articles": self.repos["articles"].count(),
                               "pendingComments": len(self.comments.pending()),
                               "users": len(self.auth.all())})

# ---------------- Demo ----------------
def send(app, method, path, headers=None, body=None, query=None):
    q = {}
    if "?" in path:
        path, qs = path.split("?", 1)
        for pair in qs.split("&"):
            k, _, v = pair.partition("=")
            q[k] = v
    q.update(query or {})
    return app.handle(Request(method=method, path=path, headers=headers or {},
                              body=body or {}, query=q))

def main():
    app = Application()
    app.auth.register("مدیر", "admin@mini.dev", "admin1234", "admin")
    app.auth.register("سارا", "sara@mini.dev", "sara12345", "editor")

    out = []
    def show(title, res):
        out.append(f"\n■■ {title}\n   → {res.status}\n   ← {(res.body or '')[:150]}")

    show("GET /health", send(app, "GET", "/health"))
    show("POST /register", send(app, "POST", "/register", body={"name": "کاربر تازه", "email": "n@u.dev",
         "password": "pass1234", "password_confirm": "pass1234"}))
    login = send(app, "POST", "/login", body={"email": "sara@mini.dev", "password": "sara12345"})
    show("POST /login (editor)", login)
    import json
    tok = {"x-auth-token": json.loads(login.body)["token"]}
    show("POST /articles (draft)", send(app, "POST", "/articles", headers=tok,
         body={"title": "آموزش Python", "content": "Python زبان همه‌کاره است و ..."}))
    show("GET /articles/1 (draft→404)", send(app, "GET", "/articles/1"))
    show("POST /articles/1/publish", send(app, "POST", "/articles/1/publish", headers=tok))
    show("GET /articles/1", send(app, "GET", "/articles/1"))
    show("POST /articles/1/comments", send(app, "POST", "/articles/1/comments", headers=tok,
         body={"content": "عالی بود ممنون!"}))
    show("GET /articles/1/comments (pending→خالی)", send(app, "GET", "/articles/1/comments"))
    admin_login = send(app, "POST", "/login", body={"email": "admin@mini.dev", "password": "admin1234"})
    atok = {"x-auth-token": json.loads(admin_login.body)["token"]}
    pending = app.comments.pending()
    if pending:
        cid = pending[0]["id"]
        show(f"PATCH /comments/{cid}/moderate", send(app, "PATCH", f"/comments/{cid}/moderate",
             headers=atok, body={"decision": "approved"}))
    show("GET /articles/1/comments (بعد تأیید)", send(app, "GET", "/articles/1/comments"))
    show("POST /articles بدون توکن (401)", send(app, "POST", "/articles", body={}))
    show("GET /not-exists (404)", send(app, "GET", "/not-exists"))
    show("POST /register غلط (422)", send(app, "POST", "/register", body={"name": "ع", "email": "bad", "password": "1"}))
    show("PUT /articles/1 توسط سارا (خودش)", send(app, "PUT", "/articles/1", headers=tok, body={"title": "آموزش Python ویرایش"}))
    show("GET /admin/dashboard (admin)", send(app, "GET", "/admin/dashboard", headers=atok))

    app.queue.flush()

    out.append("\n═══ لاگ اپلیکیشن (#225) ═══")
    out += [f"  {l}" for l in app.log]
    out.append("\n═══ سیستم‌های فعال ═══")
    out.append("Routing#1 Response#4 Middleware#5 Container#7 DI#8 Events#11-13 Auth#21-40")
    out.append("Validation#134 Repository#128 SoftDelete#147 Queue#169-175 CMS#57-72 Slug#72")
    report = "\n".join(out)
    print(report)
    with open(os.path.join(os.path.dirname(__file__), "demo-output.txt"), "w", encoding="utf-8") as f:
        f.write(report)

if __name__ == "__main__":
    main()
