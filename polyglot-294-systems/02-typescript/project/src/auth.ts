// 🔐 Auth تایپ‌دار — #21..#28 + #35..#38 + #40
import { createHash, randomBytes, timingSafeEqual } from "node:crypto";
import type { AuthUser, Role, Permission } from "./types.js";
import { AppError, can } from "./types.js";

interface StoredUser extends AuthUser { salt: string; hash: string }

export function hashPassword(password: string, salt = randomBytes(16).toString("hex")) {
  return { salt, hash: createHash("sha256").update(salt + password).digest("hex") };
}

export function verifyPassword(password: string, salt: string, hash: string): boolean {
  const computed = hashPassword(password, salt).hash;
  return timingSafeEqual(Buffer.from(computed), Buffer.from(hash));
}

export interface ArticleOwned { authorId: number }

/** Policy System (#37) */
export const ArticlePolicy = {
  update: (u: AuthUser, a: ArticleOwned) =>
    can(u, "article.update") && (u.role === "admin" || a.authorId === u.id),
  delete: (u: AuthUser, a: ArticleOwned) =>
    can(u, "article.delete") && (u.role === "admin" || a.authorId === u.id),
};

export class AuthService {
  private usersByEmail = new Map<string, StoredUser>();
  private sessions = new Map<string, { userId: number; csrfToken: string }>();

  register(name: string, email: string, password: string, role: Role = "reader"): AuthUser {
    if (this.usersByEmail.has(email)) throw new AppError("این ایمیل قبلاً ثبت شده", 409);
    const { salt, hash } = hashPassword(password);
    const user: StoredUser = { id: this.usersByEmail.size + 1, name, email, role, salt, hash };
    this.usersByEmail.set(email, user);
    return this.public(user);
  }

  login(email: string, password: string): { token: string; csrfToken: string; user: AuthUser } {
    const u = this.usersByEmail.get(email);
    if (!u || !verifyPassword(password, u.salt, u.hash)) {
      throw new AppError("ایمیل یا رمز عبور اشتباه است", 401);
    }
    const token = randomBytes(24).toString("hex");
    const csrfToken = randomBytes(8).toString("hex");          // CSRF #40
    this.sessions.set(token, { userId: u.id, csrfToken });
    return { token, csrfToken, user: this.public(u) };
  }

  logout(token: string): boolean { return this.sessions.delete(token); }

  check(token: string): AuthUser | null {
    const s = this.sessions.get(token);
    if (!s) return null;
    for (const u of this.usersByEmail.values()) if (u.id === s.userId) return this.public(u);
    return null;
  }

  sessionByToken(token: string): { userId: number; csrfToken: string } | null {
    return this.sessions.get(token) ?? null;
  }

  all(): AuthUser[] { return [...this.usersByEmail.values()].map(u => this.public(u)); }

  private public(u: StoredUser): AuthUser {
    const { salt, hash, ...pub } = u;
    void salt; void hash;
    return pub;
  }
}

export const gate = can;
export type { Permission };
