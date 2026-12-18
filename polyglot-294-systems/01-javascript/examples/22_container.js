// مثال ۲۲: Service Container + Dependency Injection (#7 و #8)
// اجرا: node examples/22_container.js
//
// فایل زمینه:  $container->bind(UserRepository::class, MySQLUserRepository::class);
// معادل JS:    container.bind("UserRepository", () => new MySqlUserRepository());

// ---------------- ابتدا سرویس‌ها را تعریف می‌کنیم ----------------
// قرارداد (Interface در TS؛ در JS یک کلاس پایه یا فقط «قرارداد» ذهنی):
class UserRepository {
  async findById(id) { throw new Error("not implemented"); }
}

class InMemoryUserRepository extends UserRepository {
  #users = new Map([[1, { id: 1, name: "سارا" }], [2, { id: 2, name: "علی" }]]);
  async findById(id) { return this.#users.get(id) ?? null; }
}

class UserService {
  constructor(repo) { this.repo = repo; }        // ← وابستگی «تزریق» می‌شود (DI)
  async getUser(id) {
    const user = await this.repo.findById(id);
    if (!user) throw new Error("کاربر یافت نشد");
    return user;
  }
}

// ---------------- Container ----------------
class Container {
  #bindings = new Map();   // key → factory
  #singletons = new Map(); // key → instance (فقط یک‌بار ساخته می‌شود)

  bind(key, factory) { this.#bindings.set(key, { factory, shared: false }); }

  singleton(key, factory) { this.#bindings.set(key, { factory, shared: true }); }

  instance(key, value) { this.#singletons.set(key, value); }

  resolve(key) {
    if (this.#singletons.has(key)) return this.#singletons.get(key);
    const binding = this.#bindings.get(key);
    if (!binding) throw new Error(`هیچ binding برای «${key}» ثبت نشده است`);
    const obj = binding.factory(this);           // factory خودش می‌تواند resolve کند (تزریق خودکار)
    if (binding.shared) this.#singletons.set(key, obj);
    return obj;
  }
}

// ---------------- استفاده (دقیقاً سبک فایل زمینه) ----------------
const container = new Container();

container.bind("UserRepository", () => new InMemoryUserRepository());
container.singleton("UserService", (c) => new UserService(c.resolve("UserRepository")));

// حالا هرجا سرویس لازم داشتیم، از Container می‌گیریم — نه new مستقیم:
async function main() {
  const svc1 = container.resolve("UserService");
  const svc2 = container.resolve("UserService");
  console.log("singleton؟", svc1 === svc2);          // true — یک نمونه مشترک

  console.log(await svc1.getUser(1));                 // { id: 1, name: 'سارا' }
  console.log(await svc1.getUser(2));                 // { id: 2, name: 'علی' }

  try { await svc1.getUser(99); }
  catch (e) { console.log("خطا:", e.message); }
}
main();

// چرا Container؟ (طبق فایل زمینه، «مدیریت و ساخت وابستگی‌ها»)
//  - کلاس‌ها فقط به «قرارداد» وابسته‌اند نه به پیاده‌سازی.
//  - برای تست، فقط binding را عوض می‌کنیم و به دیتابیس واقعی نیازی نیست (Mock #246).
