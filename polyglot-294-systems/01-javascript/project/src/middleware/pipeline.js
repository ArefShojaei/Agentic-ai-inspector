// 🧅 Middleware System (#5) — Pipeline با الگوی Onion
// هر middleware: (ctx, next) => ... — قبل و بعد از کنترلر اجرا می‌شود

export class Pipeline {
  #middlewares = [];

  use(mw) {
    if (typeof mw !== "function") throw new Error("[Pipeline] middleware باید تابع باشد");
    this.#middlewares.push(mw);
    return this;
  }

  /** اجرای زنجیره روی ctx و رسیدن به finalHandler */
  async run(ctx, finalHandler) {
    let index = -1;
    const dispatch = async (i) => {
      if (i <= index) throw new Error("[Pipeline] next() بیش از یک‌بار صدا زده شد");
      index = i;
      if (i < this.#middlewares.length) {
        return this.#middlewares[i](ctx, () => dispatch(i + 1));
      }
      return finalHandler(ctx);
    };
    return dispatch(0);
  }

  count() { return this.#middlewares.length; }
}
