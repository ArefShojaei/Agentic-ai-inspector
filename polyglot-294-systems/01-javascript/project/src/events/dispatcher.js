// 🎫 Event System (#11) + Event Dispatcher (#12) + Observer (#13)
// سرویس‌ها به‌جای فراخوانی مستقیم همدیگر، رویداد منتشر می‌کنند —
// طبق فایل زمینه: «سیستم‌ها به هم وابستگی مستقیم و پیچیده نداشته باشند»

import { EventEmitter } from "node:events";

export class EventDispatcher extends EventEmitter {
  #wildcard = new Map(); // الگوی "user.*" → handlers

  /** ثبت شنونده‌ی عادی */
  on(event, handler) {
    super.on(event, handler);
    return this;
  }

  /** ثبت شنونده با الگو — user.* همه‌ی رویدادهای با پیشوند user. را می‌گیرد */
  onPattern(pattern, handler) {
    this.#wildcard.set(pattern, [...(this.#wildcard.get(pattern) ?? []), handler]);
    return this;
  }

  /** انتشار رویداد با payload و ثبت audit */
  dispatch(event, payload = {}) {
    const envelope = {
      name: event,
      payload,
      firedAt: new Date().toISOString(),
    };
    this.emit("event.dispatched", envelope); // برای Logger/Audit (#238)
    for (const [pattern, handlers] of this.#wildcard) {
      if (this.#matches(event, pattern)) {
        for (const h of handlers) h(envelope.payload, envelope);
      }
    }
    this.emit(event, payload, envelope);
    return envelope;
  }

  #matches(event, pattern) {
    const [prefix] = pattern.split(".*");
    return pattern.endsWith(".*") ? event.startsWith(prefix + ".") : event === pattern;
  }

  /** اجرای همگام شنونده‌ها با قابلیت توقف */
  dispatchUntil(event, payload) {
    let halted = false;
    const envelope = { name: event, payload, firedAt: new Date().toISOString() };
    const listeners = this.listeners(event);
    for (const listener of listeners) {
      const result = listener(payload, envelope);
      if (result === false) { halted = true; break; }
    }
    return halted;
  }
}
