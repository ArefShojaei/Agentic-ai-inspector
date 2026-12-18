// 🌐 HTTP Abstractions — Request (#3) و Response (#4)
// مدل‌سازی درخواست/پاسخ HTTP مستقل از server واقعی (قابل تست)

/** Request — روش رسیو درخواست کاربر (فایل زمینه #3) */
export class Request {
  method;
  path;
  query = {};
  params = {};          // پارامترهای مسیر: /users/:id → { id: "42" }
  body = {};
  headers = {};
  ip = "127.0.0.1";

  constructor({ method = "GET", url = "/", headers = {}, body = {}, ip = "127.0.0.1" } = {}) {
    this.method = method.toUpperCase();
    const [path, qs = ""] = url.split("?");
    this.path = path;
    this.query = Request.#parseQuery(qs);
    this.headers = Object.fromEntries(
      Object.entries(headers).map(([k, v]) => [k.toLowerCase(), v])
    );
    this.body = body;
    this.ip = ip;
  }

  static #parseQuery(qs) {
    const out = {};
    if (!qs) return out;
    for (const pair of qs.split("&")) {
      if (!pair) continue;
      const [k, v = ""] = pair.split("=");
      out[decodeURIComponent(k)] = decodeURIComponent(v);
    }
    return out;
  }

  /** هدر با حروف بزرگ/کوچک */
  header(name) { return this.headers[name.toLowerCase()]; }

  /** ورودی از body یا query (Helper #17) */
  input(key, fallback = null) {
    return this.body[key] ?? this.query[key] ?? fallback;
  }

  /** فقط اجازه‌ی کلیدهای مجاز را بده (Mass Assignment Protection) */
  only(keys) {
    return Object.fromEntries(keys.map(k => [k, this.body[k]]).filter(([, v]) => v !== undefined));
  }

  /** درخواست JSON است؟ */
  wantsJson() { return (this.header("accept") ?? "").includes("application/json"); }
}

/** Response — تولید پاسخ JSON/HTML/فایل (فایل زمینه #4) */
export class Response {
  #status = 200;
  #headers = {};
  #body = null;

  static make() { return new Response(); }

  status(code) { this.#status = code; return this; }
  get statusCode() { return this.#status; }

  header(name, value) { this.#headers[name] = value; return this; }
  get headers() { return this.#headers; }

  json(data) {
    this.#body = JSON.stringify(data);
    this.#headers["content-type"] = "application/json; charset=utf-8";
    return this;
  }

  html(content) {
    this.#body = content;
    this.#headers["content-type"] = "text/html; charset=utf-8";
    return this;
  }

  text(content) {
    this.#body = content;
    this.#headers["content-type"] = "text/plain; charset=utf-8";
    return this;
  }

  redirect(location, code = 302) {
    this.#status = code;
    this.#headers["location"] = location;
    this.#body = `Redirecting to ${location}`;
    return this;
  }

  /** خروجی نهایی برای «سرور» (اینجا: شبیه‌ساز) */
  finalize() {
    return { status: this.#status, headers: { ...this.#headers }, body: this.#body ?? "" };
  }
}
