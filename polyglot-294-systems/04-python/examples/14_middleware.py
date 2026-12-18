# مثال ۱۴: Middleware (#5) — onion با yield-style
class Pipeline:
    def __init__(self):
        self.stack = []

    def use(self, mw):
        self.stack.append(mw)
        return self

    def run(self, ctx, core):
        def dispatch(i):
            if i < len(self.stack):
                return self.stack[i](ctx, lambda: dispatch(i + 1))
            return core(ctx)
        return dispatch(0)

def logger(ctx, next):
    result = next()
    print(f"📝 {ctx['method']} {ctx['path']} → {ctx['status']}")
    return result

def auth(ctx, next):
    if not ctx.get("token"):
        ctx["status"] = 401
        return "⛔ ورود لازم است"
    ctx["user"] = {"name": "سارا", "role": "editor"}
    return next()

def role_guard(*roles):
    def mw(ctx, next):
        if ctx.get("user", {}).get("role") not in roles:
            ctx["status"] = 403
            return "⛔ نقش کافی نیست"
        return next()
    return mw

pipe = Pipeline().use(logger).use(auth).use(role_guard("admin", "editor"))
core = lambda ctx: (ctx.update(status=200) or f"✅ سلام {ctx['user']['name']}")

print(pipe.run({"method": "GET", "path": "/panel", "token": "abc"}, core))
print(pipe.run({"method": "GET", "path": "/panel", "token": None}, core))
print(pipe.run({"method": "GET", "path": "/panel", "token": "x"}, core))
