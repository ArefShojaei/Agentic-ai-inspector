// درس ۱۲: Container تایپ‌دار — resolve بدون cast!
// اجرا: node examples/12_container_types.ts

// هدف: پیاده‌سازی Service Container (#7) به‌طوری که:
//   container.resolve<UserService>("users")
// خروجی «تایپ UserService» بدهد — نه any و نه نیاز به cast.

class Container {
  private factories = new Map<string, (c: Container) => unknown>();
  private singletons = new Map<string, unknown>();

  bind<T>(key: string, factory: (c: Container) => T): void {
    this.factories.set(key, factory);
  }

  singleton<T>(key: string, factory: (c: Container) => T): void {
    this.factories.set(key, factory);
    // شناسایی singleton با پرچم جدا:
    this.singletonKeys.add(key);
  }
  private singletonKeys = new Set<string>();

  instance<T>(key: string, value: T): void {
    this.singletons.set(key, value);
  }

  resolve<T>(key: string): T {
    if (this.singletons.has(key)) return this.singletons.get(key) as T;
    const factory = this.factories.get(key);
    if (!factory) throw new Error(`binding «${key}» ثبت نشده`);
    const obj = factory(this) as T;
    if (this.singletonKeys.has(key)) this.singletons.set(key, obj);
    return obj;
  }
}

// ---------- سرویس‌های نمونه ----------
interface Article { id: number; title: string }
class ArticleService {
  constructor(private repo: { find(id: number): Article | null }) {}
  get(id: number) { return this.repo.find(id); }
}
class InMemoryRepo {
  private items = new Map<number, Article>([[1, { id: 1, title: "TS Container" }]]);
  find(id: number) { return this.items.get(id) ?? null; }
}

// ---------- ثبت و resolve ----------
const c = new Container();
c.singleton("repo", () => new InMemoryRepo());
c.singleton("articles", (cc) => new ArticleService(cc.resolve<InMemoryRepo>("repo")));

const svc = c.resolve<ArticleService>("articles");   // ✅ تایپ: ArticleService
console.log("پیدا شد:", svc.get(1));
// خطای binding ثبت‌نشده — با پیام فارسی:
try {
  c.resolve<ArticleService>("nope");
} catch (e) {
  console.log("خطای موردانتظار:", (e as Error).message);
}
