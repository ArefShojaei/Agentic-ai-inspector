// 🔐 Authentication (#21) — register/login/logout
// Session Manager (#26) + Token Manager (#28) + Password Hash
// Authorization: Role System (#35) + Permission (#36) + Policy (#37) + Gate (#38)

import { createHash, randomBytes, timingSafeEqual } from "node:crypto";

/** هش رمز با salt — sha256 + salt برای پروژه آموزشی (در تولید: bcrypt/argon2) */
export function hashPassword(password, salt = randomBytes(16).toString("hex")) {
  const hash = createHash("sha256").update(salt + password).digest("hex");
  return { salt, hash };
}

export function verifyPassword(password, salt, hash) {
  const computed = hashPassword(password, salt).hash;
  return timingSafeEqual(Buffer.from(computed), Buffer.from(hash));
}

/** ساخت توکن نشست */
const newToken = () => randomBytes(24).toString("hex");

export class AuthService {
  #users = new Map();     // email → user (شامل salt/hash)
  #sessions = new Map(); // token → { userId, csrfToken, createdAt }

  /** ثبت‌نام (#24) */
  register({ name, email, password, role = "reader" }) {
    if (this.#users.has(email)) throw Object.assign(new Error("این ایمیل قبلاً ثبت شده"), { status: 409 });
    const { salt, hash } = hashPassword(password);
    const user = { id: this.#users.size + 1, name, email, role, salt, hash };
    this.#users.set(email, user);
    return this.#public(user);
  }

  /** ورود (#23) — در صورت موفقیت یک توکن نشست صادر می‌شود */
  login(email, password) {
    const user = this.#users.get(email);
    if (!user || !verifyPassword(password, user.salt, user.hash)) {
      throw Object.assign(new Error("ایمیل یا رمز عبور اشتباه است"), { status: 401 });
    }
    const token = newToken();
    this.#sessions.set(token, {
      userId: user.id,
      csrfToken: randomBytes(8).toString("hex"),   // CSRF Protection (#40)
      createdAt: Date.now(),
    });
    return { token, csrfToken: this.#sessions.get(token).csrfToken, user: this.#public(user) };
  }

  /** خروج (#25) — توکن باطل می‌شود */
  logout(token) {
    return this.#sessions.delete(token);
  }

  /** بررسی توکن → کاربر (برای middleware auth و Token Manager #28) */
  check(token) {
    const session = this.#sessions.get(token);
    if (!session) return null;
    const user = [...this.#users.values()].find(u => u.id === session.userId);
    return user ? this.#public(user) : null;
  }

  /** نشست فعلی از روی توکن درخواست (برای csrf middleware) */
  currentSession(ctx) {
    const token = ctx.request.header("x-auth-token")
      ?? ctx.request.header("authorization")?.replace(/^Bearer\s+/i, "");
    return token ? (this.#sessions.get(token) ?? null) : null;
  }

  /** همه‌ی کاربران (پنل مدیریت #51) */
  all() { return [...this.#users.values()].map(u => this.#public(u)); }

  find(id) {
    const user = [...this.#users.values()].find(u => u.id === id);
    return user ? this.#public(user) : null;
  }

  /** هرگز salt/hash به بیرون نرود */
  #public(user) { const { salt, hash, ...pub } = user; return pub; }
}

// ---------------- Authorization (#22) ----------------

export const ROLE_PERMISSIONS = {
  admin:  ["article.create", "article.update", "article.delete", "comment.moderate", "user.manage"],
  editor: ["article.create", "article.update", "comment.moderate"],
  reader: [],
};

/** Permission System (#36) */
export function can(user, permission) {
  if (!user) return false;
  return (ROLE_PERMISSIONS[user.role] ?? []).includes(permission);
}

/** Gate System (#38) — بررسی مجوز یک‌خطی */
export const gate = (user, permission) => can(user, permission);

/** Policy System (#37) — منطق دسترسیِ وابسته به مالکیت */
export const ArticlePolicy = {
  update: (user, article) => can(user, "article.update") && (user.role === "admin" || article.authorId === user.id),
  delete: (user, article) => can(user, "article.delete") && (user.role === "admin" || article.authorId === user.id),
};
