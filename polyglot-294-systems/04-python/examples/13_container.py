# مثال ۱۳: Service Container (#7) + DI (#8)
class Container:
    def __init__(self):
        self._factories = {}
        self._singletons = {}

    def bind(self, key, factory):
        self._factories[key] = factory
        return self

    def singleton(self, key, factory):
        self._factories[key] = factory
        self._singleton_keys = getattr(self, "_singleton_keys", set()) | {key}
        return self

    def resolve(self, key):
        if key in self._singletons:
            return self._singletons[key]
        if key not in self._factories:
            raise KeyError(f"binding «{key}» ثبت نشده")
        obj = self._factories[key](self)          # ← container پاس می‌شود (DI)
        if key in getattr(self, "_singleton_keys", set()):
            self._singletons[key] = obj
        return obj

class Repo:
    def find(self, id): return {"id": id, "name": "سارا"} if id == 1 else None

class UserService:
    def __init__(self, repo: Repo):               # ← تزریق از constructor
        self.repo = repo
    def get(self, id):
        u = self.repo.find(id)
        if not u:
            raise ValueError("کاربر یافت نشد")
        return u

c = Container()
c.bind("repo", lambda _: Repo())
c.singleton("users", lambda cc: UserService(cc.resolve("repo")))

s1 = c.resolve("users"); s2 = c.resolve("users")
print("singleton؟", s1 is s2)
print(s1.get(1))
try:
    s1.get(9)
except ValueError as e:
    print("خطا:", e)
