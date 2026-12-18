# مثال ۱۵: Validation (#134) + Auth/Role/Gate/Policy (#21..#38)
import re, hashlib, os

class ValidationError(Exception):
    def __init__(self, errors):
        super().__init__("اعتبارسنجی ناموفق")
        self.errors = errors

def validate(data, rules):
    errors = {}
    for field, checks in rules.items():
        value = data.get(field)
        for name, *args in checks:
            ok = {
                "required": lambda: value is not None and str(value).strip() != "",
                "email":    lambda: value is None or re.match(r"^[^@\s]+@[^@\s]+\.[^@\s]+$", str(value or "")),
                "min":     lambda: value is None or len(str(value)) >= args[0],
            }[name]()
            if not ok:
                errors.setdefault(field, []).append(f"«{field}» مشکل {name} دارد")
                break
    if errors:
        raise ValidationError(errors)
    return {k: v for k, v in data.items() if k in rules and v is not None}

# ---------- Auth ----------
def hash_pw(pw, salt=None):
    salt = salt or os.urandom(8).hex()
    return salt, hashlib.sha256((salt + pw).encode()).hexdigest()

class AuthService:
    def __init__(self):
        self.users = {}
        self.tokens = {}

    def register(self, name, email, pw, role="reader"):
        if email in self.users:
            raise ValueError("ایمیل تکراری")
        salt, h = hash_pw(pw)
        self.users[email] = {"id": len(self.users) + 1, "name": name, "role": role, "salt": salt, "hash": h}
        return {k: v for k, v in self.users[email].items() if k not in ("salt", "hash")}

    def login(self, email, pw):
        u = self.users.get(email)
        if not u or hash_pw(pw, u["salt"])[1] != u["hash"]:
            raise ValueError("ایمیل یا رمز اشتباه")
        token = os.urandom(16).hex()
        self.tokens[token] = u["id"]
        return {"token": token, "user": {k: v for k, v in u.items() if k not in ("salt", "hash")}}

ROLE_PERMS = {"admin": {"article.create", "article.update", "article.delete", "user.manage"},
              "editor": {"article.create", "article.update"},
              "reader": set()}

def can(user, perm): return perm in ROLE_PERMS[user["role"]]
gate = can
policy_update = lambda u, a: can(u, "article.update") and (u["role"] == "admin" or a["authorId"] == u["id"])

auth = AuthService()
auth.register("سارا", "s@x.co", "secret123", "editor")
login = auth.login("s@x.co", "secret123")
u = login["user"]
print(gate(u, "article.create"), gate(u, "user.manage"))
print(policy_update(u, {"authorId": u["id"]}), policy_update(u, {"authorId": 99}))

try:
    validate({"name": "ع", "email": "bad", "password": "123"},
             {"name": [("required",), ("min", 3)], "email": [("required",), ("email",)], "password": [("required",), ("min", 8)]})
except ValidationError as e:
    print("errors:", e.errors)
