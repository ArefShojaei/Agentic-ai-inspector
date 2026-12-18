// مثال ۲۴: Configuration System (#9) + Environment System (#10)
// اجرا: node examples/24_config_env.js
//      یا با متغیر محیطی: APP_ENV=production node examples/24_config_env.js

import { readFileSync, existsSync } from "node:fs";
import { join, dirname } from "node:path";
import { fileURLToPath } from "node:url";

// ---------------- ۱) Environment (.env) ----------------
// فایل زمینه: «مدیریت متغیرهای محیطی و فایل .env»
function parseEnv(content) {
  const env = {};
  for (const rawLine of content.split("\n")) {
    const line = rawLine.trim();
    if (!line || line.startsWith("#")) continue;
    const eq = line.indexOf("=");
    if (eq === -1) continue;
    const key = line.slice(0, eq).trim();
    let value = line.slice(eq + 1).trim();
    if ((value.startsWith('"') && value.endsWith('"')) ||
        (value.startsWith("'") && value.endsWith("'"))) {
      value = value.slice(1, -1);        // حذف کوتیشن
    }
    env[key] = value;
  }
  return env;
}

const here = dirname(fileURLToPath(import.meta.url));
const envPath = join(here, "env.txt");
const fileEnv = existsSync(envPath) ? parseEnv(readFileSync(envPath, "utf-8")) : {};
// اولویت: متغیر واقعی محیط > فایل .env
const ENV = { ...fileEnv, ...process.env };
const env = (key, fallback) => ENV[key] ?? fallback;

// ---------------- ۲) Config — چند لایه با «merge عمیق» ----------------
const deepMerge = (target, source) => {
  for (const [key, value] of Object.entries(source)) {
    if (value && typeof value === "object" && !Array.isArray(value)) {
      target[key] = deepMerge({ ...target[key] ?? {} }, value);
    } else {
      target[key] = value;
    }
  }
  return target;
};

class Config {
  #data = {};
  load(name, obj) { this.#data = deepMerge(this.#data, { [name]: obj }); }
  get(path, fallback) {
    return path.split(".").reduce((o, k) => (o?.[k] ?? undefined) ?? (o?.[k] === 0 ? 0 : o?.[k]), this.#data) ?? fallback;
  }
  all() { return structuredClone(this.#data); }
}

const config = new Config();
config.load("app",     { name: "MiniFW", env: env("APP_ENV", "development"), debug: env("APP_ENV", "development") !== "production" });
config.load("database", { driver: "memory", host: "localhost", pool: { min: 1, max: env("DB_MAX_POOL", 10) } });
config.load("mail",     { from: "no-reply@minifw.dev", retries: 3 });

console.log("APP_ENV:", config.get("app.env"));
console.log("debug:", config.get("app.debug"));
console.log("pool.max:", config.get("database.pool.max"));
console.log("mail کامل:", config.get("mail"));
console.log("db.driver:", config.get("database.driver"));

// در پروژه، همین Config با دات-نوشتن (app.database.pool.max) همه‌جا استفاده می‌شود؛
// و .env اسرار (کلید API، رمز DB) را از کد جدا می‌کند تا در git commit نشوند.
