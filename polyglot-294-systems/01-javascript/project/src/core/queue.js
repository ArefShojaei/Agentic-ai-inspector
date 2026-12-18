// 📬 Queue System (#169) + Job System (#170) + Worker (#171) + Retry (#174) + Failed Jobs (#175)
// طبق فایل زمینه: کارهای سنگین (ایمیل و...) باید بعد از پاسخ اجرا شوند.

export class Queue {
  #jobs = [];
  #failed = [];
  #processing = false;
  #maxAttempts = 3;
  stats = { processed: 0, failed: 0 };

  constructor(maxAttempts = 3) { this.#maxAttempts = maxAttempts; }

  /** افزودن job به صف — handlers از Container resolve می‌شوند */
  push(name, handler, payload = {}, { priority = 0 } = {}) {   // Job Priority (#176)
    this.#jobs.push({ name, handler, payload, priority, attempts: 0, pushedAt: Date.now() });
    this.#jobs.sort((a, b) => b.priority - a.priority);
    this.#drain();
    return this;
  }

  /** Worker (#171) — تا خالی شدن صف اجرا می‌کند */
  async #drain() {
    if (this.#processing) return;
    this.#processing = true;
    while (this.#jobs.length > 0) {
      const job = this.#jobs.shift();
      try {
        await job.handler(job.payload);
        this.stats.processed++;
      } catch (err) {
        job.attempts++;
        job.lastError = err.message;
        if (job.attempts < this.#maxAttempts) {                 // Retry System (#174)
          await new Promise(r => setTimeout(r, 20 * job.attempts));
          this.#jobs.push(job);
          this.#jobs.sort((a, b) => b.priority - a.priority);
        } else {
          this.#failed.push(job);                                // Failed Job Manager (#175)
          this.stats.failed++;
        }
      }
    }
    this.#processing = false;
  }

  /** برای تست: اجرای همه‌ی jobهای باقیمانده و مکث تا پایان */
  async flush() {
    while (this.#processing || this.#jobs.length > 0) {
      await new Promise(r => setTimeout(r, 10));
    }
  }

  failedJobs() { return [...this.#failed]; }
  pending() { return this.#jobs.length; }
}
