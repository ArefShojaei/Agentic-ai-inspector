// 🧅 Middleware Pipeline (#5) — تایپ‌دار
import type { Middleware, Context } from "./types.js";
import type { ResponseShape } from "./types.js";

type Result = ResponseShape | Record<string, unknown> | string | void;

export class Pipeline {
  private stack: Middleware[] = [];

  use(mw: Middleware): this { this.stack.push(mw); return this; }

  run(ctx: Context, final: (ctx: Context) => Result): Result {
    let index = -1;
    const dispatch = (i: number): Result => {
      if (i <= index) throw new Error("[Pipeline] next() بیش از یک‌بار");
      index = i;
      if (i < this.stack.length) return this.stack[i](ctx, () => dispatch(i + 1));
      return final(ctx);
    };
    return dispatch(0);
  }
}
