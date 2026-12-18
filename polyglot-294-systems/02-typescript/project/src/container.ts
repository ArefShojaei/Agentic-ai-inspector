// 📦 Service Container تایپ‌دار (#7) + DI (#8)
import type { FactorylessKeys } from "./container-keys.js";

export class Container {
  private factories = new Map<string, (c: Container) => unknown>();
  private singletons = new Map<string, unknown>();
  private shared = new Set<string>();

  bind<T>(key: string, factory: (c: Container) => T): this {
    this.factories.set(key, factory as (c: Container) => unknown);
    return this;
  }

  singleton<T>(key: string, factory: (c: Container) => T): this {
    this.factories.set(key, factory as (c: Container) => unknown);
    this.shared.add(key);
    return this;
  }

  instance<T>(key: string, value: T): this {
    this.singletons.set(key, value);
    return this;
  }

  has(key: string): boolean {
    return this.singletons.has(key) || this.factories.has(key);
  }

  resolve<T>(key: FactoryKeys | string): T {
    if (this.singletons.has(key)) return this.singletons.get(key) as T;
    const factory = this.factories.get(key);
    if (!factory) throw new Error(`[Container] binding «${key}» ثبت نشده است`);
    const obj = factory(this) as T;
    if (this.shared.has(key)) this.singletons.set(key, obj);
    return obj;
  }

  keys(): string[] {
    return [...new Set([...this.singletons.keys(), ...this.factories.keys()])];
  }
}

// برای جلوگیری از import چرخه‌ای، کلیدهای معروف در فایل جدا تعریف می‌شوند:
export type FactoryKeys = FactorylessKeys;
