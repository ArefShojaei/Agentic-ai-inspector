// مثال ۲۸: Queue System (#169) + Job System (#170) — صف و وظایف
// اجرا: node examples/28_queue_events.js
//
// فایل زمینه: ارسال ایمیل نباید کاربر را معطل کند:
//   Register → Dispatch Email Job → Queue → Worker → Send Email

import { EventEmitter } from "node:events";

class Queue extends EventEmitter {
  #jobs = [];
  #failed = [];
  processing = false;

  push(job) {                       // Dispatch
    this.#jobs.push({ ...job, attempts: 0, pushedAt: Date.now() });
    this.emit("job.pushed", job.name);
    this.#process();
  }

  async #process() {                // Worker (#171)
    if (this.processing) return;
    this.processing = true;
    while (this.#jobs.length > 0) {
      const job = this.#jobs.shift();
      try {
        console.log(`  ⚙️  اجرای job «${job.name}» (تلاش ${job.attempts + 1})`);
        await job.handler(job.payload);      // شبیه‌سازی کارِ واقعی
        this.emit("job.done", job.name);
      } catch (err) {
        job.attempts++;
        if (job.attempts < 3) {              // Retry System (#174)
          console.log(`  ↩️  تلاش مجدد «${job.name}» به‌خاطر: ${err.message}`);
          this.#jobs.push(job);
          await new Promise(r => setTimeout(r, 50));
        } else {
          console.log(`  💀 «${job.name}» شکست خورد — به failed jobs`);
          this.#failed.push({ ...job, error: err.message });  // Failed Job Manager #175
          this.emit("job.failed", job.name);
        }
      }
    }
    this.processing = false;
  }

  stats() { return { done: this.listenerCount("job.done") }; }
}

// ---------------- سناریوی فایل زمینه ----------------
const queue = new Queue();

let emailSent = false;
const sendWelcomeEmail = async (user) => {
  await new Promise(r => setTimeout(r, 30));
  if (user.email.includes("fail")) throw new Error("SMTP ارور داد");
  emailSent = true;
  console.log(`  📧 ایمیل خوش‌آمد به ${user.email} ارسال شد`);
};

queue.on("job.done",   name => console.log(`✅ job «${name}» کامل شد`));
queue.on("job.failed", name => console.log(`🚨 هشدار: «${name}» سه بار شکست خورد`));

console.log("۱) کاربر ثبت‌نام می‌کند...");
console.log("۲) درخواست فوری برمی‌گردد (کاربر معطل نمی‌شود!):");
queue.push({ name: "email.welcome", handler: sendWelcomeEmail, payload: { email: "mina@x.com" } });
queue.push({ name: "email.welcome", handler: sendWelcomeEmail, payload: { email: "bad@fail.com" } });
console.log("۳) پاسخ HTTP همین‌جا به کاربر داده می‌شود");

await new Promise(r => setTimeout(r, 600));   // صبر تا worker کارش را بکند
console.log("۴) نتیجه نهایی — ایمیل اول:", emailSent ? "ارسال شد ✅" : "نشده");
console.log("failed jobs:", queue.stats());
