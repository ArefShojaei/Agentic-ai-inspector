// ⚙️ Configuration System (#9) + Environment System (#10)
// خواندن فایل .env و merge چندلایه‌ی config با دسترسی دات-نوشته

import { readFileSync, existsSync } from "node:fs";
import { join, dirname } from "node:path";
import { fileURLToPath } from "node:url";

/** تجزیه‌ی محتوای فایل .env (KEY=value، پشتیبانی از # کامنت و کوتیشن) */
export function parseEnvFile(content) {
  const result = {};
  for (const rawLine of content.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith("#")) continue;
    const eq = line.indexOf("=");
    if (eq === -1) continue;
    const key = line.slice(0, eq).trim();
    let value = line.slice(eq + 1).trim();
    const m = value.match(/^(["'])(.*)\1$/);
    if (m) value = m[2];
    if (/^(true|false)$/.test(value)) value = value === "true";
    else if (/^-?\d+$/.test(value)) value = Number(value);
    result[key] = value;
  }
  return result;
}

/** merge عمیق دو آبجکت — مقدار source برنده است */
export function deepMerge(target, source) {
  for (const [key, value] of Object.entries(source)) {
    if (value && typeof value === "object" && !Array.isArray(value)) {
      target[key] = deepMerge(target[key] ?? {}, value);
    } else {
      target[key] = value;
    }
  }
  return target;
}

export class Config {
  #data = {};

  /** بارگذاری فایل .env از مسیر پروژه — متغیرهای واقعی محیط اولویت دارند */
  static loadEnv(baseDir, filename = ".env") {
    const path = join(baseDir, filename);
    const fileEnv = existsSync(path) ? parseEnvFile(readFileSync(path, "utf-8")) : {};
    return { ...fileEnv, ...process.env }; // process.env برنده
  }

  load(key, object) {
    this.#data = deepMerge(this.#data, { [key]: object });
    return this;
  }

  /** get("app.name") و get("database.pool.max", 5) */
  get(path, fallback = null) {
    let node = this.#data;
    for (const part of path.split(".")) {
      if (node == null || typeof node !== "object" || !(part in node)) return fallback;
      node = node[part];
    }
    return node ?? fallback;
  }

  set(path, value) {
    const parts = path.split(".");
    let node = this.#data;
    for (const part of parts.slice(0, -1)) {
      node[part] ??= {};
      node = node[part];
    }
    node[parts.at(-1)] = value;
  }

  all() {
    return structuredClone(this.#data);
  }
}
