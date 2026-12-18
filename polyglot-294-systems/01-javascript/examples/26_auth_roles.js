// مثال ۲۶: Authentication (#21) + Role System (#35) + Permission (#36)
// اجرا: node examples/26_auth_roles.js
//
// طبق فایل زمینه: Authentication = «تو کی هستی؟» / Authorization = «اجازه‌ی چه کاری داری؟»

import { createHash, randomBytes } from "node:crypto";

// ---------------- هش رمز عبور (بدون وابستگی خارجی) ----------------
const hashPassword = (pw, salt = randomBytes(8).toString("hex")) => ({
  salt,
  hash: createHash("sha256").update(salt + pw).digest("hex"),
});
const verifyPassword = (pw, salt, hash) => hashPassword(pw, salt).hash === hash;

// ---------------- Auth Service (Authentication) ----------------
class AuthService {
  #users = new Map();       // در پروژه: UserRepository (#128)
  #sessions = new Map();    // token → userId  (Token Manager #28)

  register(name, email, password, role = "reader") {
    if (email in this.#users) throw new Error("این ایمیل قبلاً ثبت شده است");
    const { salt, hash } = hashPassword(password);
    const user = { id: this.#users.size + 1, name, email, role, salt, hash };
    this.#users[email] = user;
    return this.#public(user);
  }

  login(email, password) {                    // Login System (#23)
    const user = this.#users[email];
    if (!user || !verifyPassword(password, user.salt, user.hash)) {
      throw new Error("ایمیل یا رمز عبور اشتباه است");
    }
    const token = randomBytes(16).toString("hex");
    this.#sessions.set(token, user.id);
    return { token, user: this.#public(user) };
  }

  check(token) {                               // بررسی توکن در middleware
    const id = this.#sessions.get(token);
    if (!id) return null;
    return this.#public(Object.values(this.#users).find(u => u.id === id));
  }

  #public(u) { const { salt, hash, ...pub } = u; return pub; }   // هرگز رمز را برنگردان!
}

// ---------------- Role + Permission (Authorization) ----------------
const ROLE_PERMISSIONS = {           // Role System (#35) + Permission (#36)
  admin:  ["article.create", "article.update", "article.delete", "user.manage"],
  editor: ["article.create", "article.update"],
  reader: [],
};

const can = (user, permission) => {
  const perms = ROLE_PERMISSIONS[user.role] ?? [];
  return perms.includes(permission);
};

// Gate System (#38): یک جمله‌ی یکپارچه برای «اجازه دارد؟»
const gate = (user, permission) => can(user, permission);

// Policy System (#37): منطق پیچیده‌تر — «فقط نویسنده یا admin»
const articlePolicy = {
  update: (user, article) => user.role === "admin" || article.authorId === user.id,
  delete: (user, article) => user.role === "admin",
};

// ---------------- سناریوی کامل ----------------
const auth = new AuthService();
auth.register("سارا", "sara@x.com", "secret123", "editor");
auth.register("علی", "ali@x.com", "secret123", "admin");
auth.register("رضا", "reza@x.com", "secret123", "reader");

const { token, user } = auth.login("sara@x.com", "secret123");
console.log("ورود موفق:", user.name, "با نقش", user.role);
console.log("کاربر از روی توکن:", auth.check(token)?.name);

console.log("سارا (editor) می‌تواند مقاله بسازد؟", gate(user, "article.create"));  // true
console.log("سارا می‌تواند کاربر مدیریت کند؟",    gate(user, "user.manage"));      // false

const ali = auth.login("ali@x.com", "secret123").user;
const article = { id: 1, title: "JS", authorId: user.id };
console.log("Policy — سارا ویرایش مقاله‌ی خودش:", articlePolicy.update(user, article));  // true
console.log("Policy — علی (admin) حذف:",          articlePolicy.delete(ali, article));   // true
console.log("Policy — سارا حذف:",                  articlePolicy.delete(user, article)); // false

try { auth.login("reza@x.com", "wrong"); }
catch (e) { console.log("ورود ناموفق:", e.message); }
