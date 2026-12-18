// مثال ۲۱: Auth (#21) + Role (#35) + Permission (#36) — با const و Record
// اجرا: node dist/21_auth_roles.js

// ---------- نقش‌ها به‌صورت literal union ----------
type Role = "admin" | "editor" | "reader";
type Permission = "article.create" | "article.update" | "article.delete" | "user.manage";

const ROLE_PERMISSIONS: Record<Role, readonly Permission[]> = {
  admin:   ["article.create", "article.update", "article.delete", "user.manage"],
  editor:  ["article.create", "article.update"],
  reader:  [],
};

interface AuthUser { id: number; name: string; role: Role }

function can(user: AuthUser | null, permission: Permission): boolean {
  if (!user) return false;
  return ROLE_PERMISSIONS[user.role].includes(permission);
}

// Gate (#38):
const gate = can;

// Policy (#37) — فقط نویسنده یا admin:
interface Article { authorId: number; status: "draft" | "published" }
const ArticlePolicy = {
  update: (u: AuthUser, a: Article) => can(u, "article.update") && (u.role === "admin" || a.authorId === u.id),
  delete: (u: AuthUser, a: Article) => can(u, "article.delete") && (u.role === "admin" || a.authorId === u.id),
};

// ---------- Auth Service ----------
class AuthService {
  private users = new Map<string, AuthUser & { password: string }>();
  private sessions = new Map<string, number>();

  register(name: string, email: string, password: string, role: Role = "reader"): AuthUser {
    if (this.users.has(email)) throw new Error("ایمیل تکراری");
    const user = { id: this.users.size + 1, name, role, password };
    this.users.set(email, user);
    return user;
  }

  login(email: string, password: string): { token: string; user: AuthUser } {
    const u = this.users.get(email);
    if (!u || u.password !== password) throw new Error("ایمیل یا رمز اشتباه");
    const token = randomUUID();
    this.sessions.set(token, u.id);
    const { password: _pw, ...safe } = u;
    return { token, user: safe };
  }

  check(token: string): AuthUser | null {
    const id = this.sessions.get(token);
    for (const u of this.users.values()) {
      if (u.id === id) { const { password: _pw, ...safe } = u; return safe; }
    }
    return null;
  }
}
import { randomUUID } from "node:crypto";

const auth = new AuthService();
auth.register("سارا", "s@x.co", "secret123", "editor");
auth.register("رضا", "r@x.co", "secret123", "reader");
const { token, user } = auth.login("s@x.co", "secret123");

console.log("کاربر از توکن:", auth.check(token)?.name);
console.log("editor می‌تواند بسازد؟", gate(user, "article.create"));   // true
console.log("editor می‌تواند حذف کند؟", gate(user, "article.delete")); // false

const article: Article = { authorId: user.id, status: "draft" };
console.log("Policy ویرایش مقاله خودش:", ArticlePolicy.update(user, article));   // true
console.log("Policy ویرایش مقاله دیگری:", ArticlePolicy.update(
  auth.register("مینا", "m@x.co", "secret123"), { authorId: 99, status: "draft" })); // false
// gate(user, "unknown.perm")  ← کامپایلر نمی‌گذارد چنین permission ای اصلاً وجود داشته باشد!
