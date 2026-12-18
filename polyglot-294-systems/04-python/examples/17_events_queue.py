# مثال ۱۷: Event Dispatcher (#12) + Observer (#13) + Queue (#169..#175)
import queue, threading, time

class EventBus:
    def __init__(self):
        self.listeners = {}
        self.audit = []

    def on(self, event, fn):
        self.listeners.setdefault(event, []).append(fn)
        return self

    def on_wildcard(self, pattern, fn):
        self.listeners.setdefault(pattern, []).append(fn)
        return self

    def dispatch(self, event, payload=None):
        self.audit.append((event, time.strftime("%H:%M:%S")))
        for key, fns in self.listeners.items():
            if key == event or (key.endswith(".*") and event.startswith(key[:-1])):
                for fn in fns:
                    fn(payload or {})

bus = EventBus()
bus.on("article.published", lambda p: print(f"🔔 اعلان: «{p['title']}» منتشر شد"))
bus.on("article.*", lambda p: print("📊 آمار: رویداد مقاله"))

# Queue + Worker + Retry:
q = queue.Queue()
stats = {"processed": 0, "failed": 0}

def worker():
    while not q.empty():
        job = q.get()
        try:
            job["run"](job["payload"])
            stats["processed"] += 1
        except Exception as e:
            job["attempts"] += 1
            if job["attempts"] < 3:
                print(f"  ↩️ retry «{job['name']}»: {e}")
                q.put(job)
            else:
                stats["failed"] += 1
                print(f"  💀 «{job['name']}» شکست")

attempts = 0
def send_email(p):
    global attempts
    attempts += 1
    if p["to"].startswith("bad"):
        raise RuntimeError("SMTP error")
    print(f"  📧 به {p['to']} ارسال شد")

q.put({"name": "email", "payload": {"to": "good@x.co"}, "run": send_email, "attempts": 0})
q.put({"name": "email", "payload": {"to": "bad@x.co"}, "run": send_email, "attempts": 0})

bus.dispatch("article.published", {"title": "Python"})
t = threading.Thread(target=worker); t.start(); t.join()
print(stats, bus.audit)
