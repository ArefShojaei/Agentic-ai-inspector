// مثال ۱۷: Service Container (#7) + DI (#8) — resolve تایپ‌دار
// اجرا: node dist/17_container.js

// ---------- قراردادها ----------
interface User { id: number; name: string }
interface UserRepository {
  find(id: number): User | null;
  create(name: string): User;
}
class InMemoryUserRepository implements UserRepository {
  private items: User[] = [{ id: 1, name: "سارا" }];
  private nextId = 2;
  find(id: number) { return this.items.find(u => u.id === id) ?? null; }
  create(name: string): User {
    const u = { id: this.nextId++, name };
    this.items.push(u);
    return u;
  }
}

class UserService {
  constructor(private readonly repo: UserRepository) {}     // ← تزریق از طریق constructor
  getUser(id: number) {
    const user = this.repo.find(id);
    if (!user) throw new Error("کاربر یافت نشد");
    return user;
  }
}

// ---------- Container تایپ‌دار ----------
type Factory<T> = (c: Container) => T;

class Container {
  private factories = new Map<string, Factory<unknown>>();
  private singletons = new Map<string, unknown>();
  private shared = new Set<string>();

  bind<T>(key: string, factory: Factory<T>): this {
    this.factories.set(key, factory as Factory<unknown>);
    return this;
  }
  singleton<T>(key: string, factory: Factory<T>): this {
    this.factories.set(key, factory as Factory<unknown>);
    this.shared.add(key);
    return this;
  }
  resolve<T>(key: string): T {
    if (this.singletons.has(key)) return this.singletons.get(key) as T;
    const factory = this.factories.get(key);
    if (!factory) throw new Error(`binding «${key}» ثبت نشده است`);
    const obj = factory(this) as T;
    if (this.shared.has(key)) this.singletons.set(key, obj);
    return obj;
  }
}

// ---------- استفاده — مثل فایل زمینه ولی تایپ‌دار ----------
const c = new Container();
c.bind<UserRepository>("UserRepository", () => new InMemoryUserRepository());
c.singleton<UserService>("UserService", (cc) =>
  new UserService(cc.resolve<UserRepository>("UserRepository")));

const svc = c.resolve<UserService>("UserService");       // تایپ: UserService — بدون cast
console.log("کاربر ۱:", svc.getUser(1).name);
try { svc.getUser(99); } catch (e) { console.log("خطا:", (e as Error).message); }

const s2 = c.resolve<UserService>("UserService");
console.log("singleton مشترک؟", svc === s2);              // true
