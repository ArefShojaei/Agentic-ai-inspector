// 🎫 Event Dispatcher تایپ‌دار (#11, #12, #13)
import type { EventMap, EventName, EventListener } from "./types.js";

export class EventDispatcher {
  private listeners = new Map<EventName, EventListener<EventName>[]>();
  private auditLog: { name: EventName; at: string }[] = [];

  on<K extends EventName>(event: K, listener: EventListener<K>): this {
    const list = (this.listeners.get(event) ?? []) as EventListener<EventName>[];
    list.push(listener as EventListener<EventName>);
    this.listeners.set(event, list);
    return this;
  }

  /** الگوی wildcard: "article.*" همه‌ی رویدادهای مقاله را می‌گیرد */
  private wildcard = new Map<string, EventListener<EventName>[]>();
  onPattern(pattern: string, listener: EventListener<EventName>): this {
    const list = this.wildcard.get(pattern) ?? [];
    list.push(listener);
    this.wildcard.set(pattern, list);
    return this;
  }

  dispatch<K extends EventName>(event: K, payload: EventMap[K]): void {
    this.auditLog.push({ name: event, at: new Date().toISOString() });   // Audit #238
    for (const l of this.listeners.get(event) ?? []) (l as EventListener<K>)(payload);
    const match = (pattern: string) => pattern.endsWith(".*")
      && event.startsWith(pattern.slice(0, -2) + ".");
    for (const [pattern, ls] of this.wildcard) {
      if (match(pattern)) for (const l of ls) (l as EventListener<K>)(payload);
    }
  }

  history(): { name: EventName; at: string }[] { return [...this.auditLog]; }
}
