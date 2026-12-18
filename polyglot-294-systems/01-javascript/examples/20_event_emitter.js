// درس ۲۰: Event System و الگوی Observer — با node:events
// اجرا: node examples/20_event_emitter.js

// دقیقاً همان نمودار فایل زمینه:
//   User A likes Post B → Like System → Event Dispatcher → Notification
//                             → User B receives notification

import { EventEmitter } from "node:events";

class EventBus extends EventEmitter {
  // افزودن یک قابلیت: ثبت همه رویدادها (Audit Logging #238):
  audit = new EventEmitter();
  emitMonitored(event, payload) {
    this.audit.emit("log", event, payload);
    this.emit(event, payload);
  }
}

const bus = new EventBus();

// شنونده‌ها (Observerها) — سیستم‌ها به هم وابستگی مستقیم ندارند:
bus.on("like.created", ({ from, post }) => {
  console.log(`🔔 سیستم اعلان: ${from} مقاله‌ی ${post} را لایک کرد`);
});
bus.on("like.created", ({ from }) => {
  console.log(`📊 سیستم آمار: امتیاز فعالیت برای ${from}`);
});
bus.once("app.ready", () => console.log("🚀 راه‌اندازی (فقط یک‌بار اجرا می‌شود)"));

bus.audit.on("log", (event, payload) =>
  console.log(`📝 [AUDIT] ${event}`, JSON.stringify(payload)));

// انتشار رویدادها:
bus.emitMonitored("app.ready");
bus.emitMonitored("like.created", { from: "سارا", post: 42 });
bus.emitMonitored("like.created", { from: "علی", post: 7 });

// listenerCount:
console.log("تعداد شنونده‌ی like.created:", bus.listenerCount("like.created"));

// مزیت این الگو (طبق فایل زمینه):
// «سیستم‌ها به هم وابستگی مستقیم و پیچیده نداشته باشند» —
// سیستم لایک، هیچ چیزی از سیستم اعلان نمی‌داند؛ فقط رویداد منتشر می‌کند.
