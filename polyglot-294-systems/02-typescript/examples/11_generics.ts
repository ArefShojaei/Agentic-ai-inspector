// درس ۱۱: Generics — تایپ به‌عنوان پارامتر
// اجرا: node examples/11_generics.ts

// ---------- تابع generic ----------
function first<T>(items: T[]): T | undefined {
  return items[0];
}
const n = first([1, 2, 3]);        // number | undefined
const s = first(["a", "b"]);       // string | undefined
console.log(n, s);

// ---------- constraint با extends ----------
function pluck<T, K extends keyof T>(items: T[], key: K): T[K][] {
  return items.map(i => i[key]);
}
interface Post { id: number; title: string; views: number }
const posts: Post[] = [
  { id: 1, title: "A", views: 10 },
  { id: 2, title: "B", views: 20 },
];
console.log("titles:", pluck(posts, "title"));    // T[K][] = string[]
console.log("views:", pluck(posts, "views"));      // number[]

// ---------- generic با default ----------
interface Paginated<T, M = { total: number; page: number }> {
  data: T[];
  meta: M;
}
const p: Paginated<string> = { data: ["a"], meta: { total: 1, page: 1 } };
console.log(p);

// ---------- generic interface برای Router ----------
type RouteHandler<C> = (ctx: C) => string;
interface Routable<C> {
  add(method: string, path: string, handler: RouteHandler<C>): void;
}
class Router2<C> implements Routable<C> {
  private routes: [string, string, RouteHandler<C>][] = [];
  add(m: string, p: string, h: RouteHandler<C>) { this.routes.push([m, p, h]); }
  dispatch(m: string, p: string, ctx: C) {
    const r = this.routes.find(([mm, pp]) => mm === m && pp === p);
    return r ? r[2](ctx) : "404";
  }
}
const router = new Router2<{ user?: string }>();
router.add("GET", "/me", (ctx) => `کاربر: ${ctx.user ?? "مهمان"}`);
console.log(router.dispatch("GET", "/me", { user: "مینا" }));

// با یک‌بار نوشتن Router2، برای «هر» تایپ context تایپ‌دار کار می‌کند.
