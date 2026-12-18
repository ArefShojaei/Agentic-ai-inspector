// 📦 Service Container + Dependency Injection — قلب MiniFW
// پیاده‌سازی سیستم‌های #7 (Service Container) و #8 (Dependency Injection) فایل زمینه

export class Container {
  #bindings = new Map(); // key → { factory, shared }
  #singletons = new Map(); // key → instance
  #resolving = new Set(); // برای کشف circular dependency

  /** ثبت binding عادی — هر بار resolve یک نمونه‌ی جدید */
  bind(key, factory) {
    this.#bindings.set(key, { factory, shared: false });
    return this;
  }

  /** ثبت singleton — فقط یک نمونه در کل برنامه */
  singleton(key, factory) {
    this.#bindings.set(key, { factory, shared: true });
    return this;
  }

  /** ثبت یک مقدار از پیش‌ساخته */
  instance(key, value) {
    this.#singletons.set(key, value);
    return this;
  }

  /** آیا binding ثبت شده؟ */
  has(key) {
    return this.#singletons.has(key) || this.#bindings.has(key);
  }

  /** ساخت/بازیابی سرویس — تزریق وابستگی با پاس دادن خود container به factory */
  resolve(key, args = {}) {
    if (this.#singletons.has(key)) return this.#singletons.get(key);
    const binding = this.#bindings.get(key);
    if (!binding) {
      throw new Error(`[Container] هیچ binding برای «${key}» ثبت نشده است`);
    }
    if (this.#resolving.has(key)) {
      throw new Error(`[Container] وابستگی چرخه‌ای هنگام resolve("${key}")`);
    }
    this.#resolving.add(key);
    try {
      const instance = binding.factory(this, args);
      if (binding.shared) this.#singletons.set(key, instance);
      return instance;
    } finally {
      this.#resolving.delete(key);
    }
  }

  /** فراخوانی متد یک نمونه با تزریق خودکار پارامترهای نامی (اختیاری) */
  call(instance, method, args = {}) {
    const fn = instance[method];
    if (typeof fn !== "function") {
      throw new Error(`[Container] متد «${method}» وجود ندارد`);
    }
    return fn.call(instance, this, args);
  }

  /** لیست کلیدهای ثبت‌شده (برای debug) */
  keys() {
    return [...new Set([...this.#singletons.keys(), ...this.#bindings.keys()])];
  }
}
