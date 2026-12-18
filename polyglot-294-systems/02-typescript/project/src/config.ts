// ⚙️ Config (#9) + Environment (#10)
import { readFileSync, existsSync } from "node:fs";
import { join } from "node:path";

export type ConfigValue = string | number | boolean | null | ConfigObject | ConfigValue[];
export interface ConfigObject { [key: string]: ConfigValue }

export function parseEnvFile(content: string): Record<string, string> {
  const out: Record<string, string> = {};
  for (const line of content.split(/\r?\n/)) {
    const t = line.trim();
    if (!t || t.startsWith("#")) continue;
    const eq = t.indexOf("=");
    if (eq === -1) continue;
    const key = t.slice(0, eq).trim();
    let value = t.slice(eq + 1).trim();
    const m = value.match(/^(["'])(.*)\1$/);
    if (m) value = m[2];
    out[key] = value;
  }
  return out;
}

export function loadEnv(baseDir: string, filename = ".env"): Record<string, string> {
  const path = join(baseDir, filename);
  const fileEnv = existsSync(path) ? parseEnvFile(readFileSync(path, "utf-8")) : {};
  const merged: Record<string, string> = { ...fileEnv };
  for (const [k, v] of Object.entries(process.env)) {        // متغیر واقعی محیط اولویت دارد
    if (v !== undefined) merged[k] = v;
  }
  return merged;
}

export class Config {
  private data: ConfigObject = {};

  load(key: string, obj: ConfigObject): this {
    this.data[key] = { ...(this.data[key] as ConfigObject ?? {}), ...obj };
    return this;
  }

  get<T extends Exclude<ConfigValue, ConfigObject | ConfigValue[]>>(path: string, fallback?: T): T {
    let node: ConfigValue | undefined = this.data;
    for (const part of path.split(".")) {
      if (node === null || typeof node !== "object" || Array.isArray(node)) {
        return (fallback as T);
      }
      node = (node as ConfigObject)[part];
    }
    return (node === undefined ? fallback : node) as T;
  }

  all(): ConfigObject { return structuredClone(this.data); }
}
