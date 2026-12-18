// مثال ۱۹: Config (#9) + Environment (#10) — با dot-notation تایپ‌دار
// اجرا: node dist/19_config_env.js

type Primitive = string | number | boolean | null;
type ConfigValue = Primitive | ConfigValue[] | { [key: string]: ConfigValue };
type ConfigObject = { [key: string]: ConfigValue };

interface ConfigStore {
  get<T extends ConfigValue>(path: string, fallback?: T): T;
  set(path: string, value: ConfigValue): void;
  all(): ConfigObject;
}

class AppConfig implements ConfigStore {
  private data: ConfigObject = {};

  load(key: string, obj: ConfigObject): this {
    this.data[key] = { ...(this.data[key] as ConfigObject ?? {}), ...obj };
    return this;
  }

  get<T extends ConfigValue>(path: string, fallback?: T): T {
    let node: ConfigValue | undefined = this.data;
    for (const part of path.split(".")) {
      if (node === null || typeof node !== "object" || Array.isArray(node)) {
        return fallback as T;
      }
      node = (node as ConfigObject)[part];
    }
    return (node === undefined ? fallback : node) as T;
  }

  set(path: string, value: ConfigValue): void {
    const parts = path.split(".");
    let node = this.data;
    for (const part of parts.slice(0, -1)) {
      if (typeof node[part] !== "object" || node[part] === null) node[part] = {};
      node = node[part] as ConfigObject;
    }
    node[parts[parts.length - 1]] = value;
  }

  all(): ConfigObject { return structuredClone(this.data); }
}

// ---------- Environment (.env) ----------
function parseEnv(content: string): Record<string, string> {
  const env: Record<string, string> = {};
  for (const line of content.split("\n")) {
    const m = line.match(/^\s*([\w.]+)\s*=\s*(.*)\s*$/);
    if (m && !line.trim().startsWith("#")) {
      const raw = m[2].replace(/^["']|["']$/g, "");
      env[m[1]] = raw;
    }
  }
  return env;
}

const envFile = `APP_ENV=development
APP_SECRET="secret-ish"
DB_MAX_POOL=25`;

const ENV = { ...parseEnv(envFile), ...process.env };   // متغیر واقعی محیط برنده است

const config = new AppConfig()
  .load("app",      { name: "MiniFW-TS", env: ENV.APP_ENV ?? "development" })
  .load("database", { driver: "memory", pool: { max: Number(ENV.DB_MAX_POOL ?? 10) } });

console.log("app.env:", config.get<string>("app.env"));
console.log("database.pool.max:", config.get<number>("database.pool.max"));
console.log("گمشده با fallback:", config.get<string>("mail.host", "smtp.local"));

config.set("features.cache", true);
console.log("features.cache:", config.get<boolean>("features.cache"));
