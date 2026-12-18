# درس ۱۱: Decorator — پایه‌ی Middleware (#5) در پایتون
import functools, time

def timer(func):
    @functools.wraps(func)
    def wrapper(*args, **kwargs):
        start = time.perf_counter()
        result = func(*args, **kwargs)
        ms = (time.perf_counter() - start) * 1000
        print(f"📝 {func.__name__} → {ms:.2f}ms")
        return result
    return wrapper

def auth_required(func):
    @functools.wraps(func)
    def wrapper(user, *args, **kwargs):
        if user.get("token") is None:
            return "⛔ 401: ورود لازم است"
        return func(user, *args, **kwargs)
    return wrapper

@timer
@auth_required
def dashboard(user):
    return f"✅ خوش آمدی {user['name']}"

print(dashboard({"name": "سارا", "token": "abc"}))
print(dashboard({"name": "مهمان", "token": None}))

# decorator با آرگومان (factory) — مثل rateLimiter(max=10):
def repeat(n):
    def deco(func):
        @functools.wraps(func)
        def wrapper(*a, **k):
            for _ in range(n):
                func(*a, **k)
        return wrapper
    return deco

@repeat(3)
def ping():
    print("pong", end=" ")
print()
