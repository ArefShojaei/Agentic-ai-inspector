// 📬 Queue تایپ‌دار (#169..#176)
export interface QueuedJob {
  name: string;
  payload: unknown;
  run: (payload: unknown) => Promise<void>;
  attempts: number;
  priority: number;
}

export class Queue {
  private jobs: QueuedJob[] = [];
  private failed: QueuedJob[] = [];
  private processing = false;
  stats = { processed: 0, failed: 0 };

  constructor(private maxAttempts = 3) {}

  push<T>(name: string, payload: T, run: (p: T) => Promise<void>, priority = 0): void {
    this.jobs.push({ name, payload, run: run as (p: unknown) => Promise<void>, attempts: 0, priority });
    this.jobs.sort((a, b) => b.priority - a.priority);        // Job Priority #176
    void this.drain();
  }

  private async drain(): Promise<void> {                       // Worker #171
    if (this.processing) return;
    this.processing = true;
    while (this.jobs.length > 0) {
      const job = this.jobs.shift()!;
      try {
        await job.run(job.payload);
        this.stats.processed++;
      } catch (err) {
        job.attempts++;
        if (job.attempts < this.maxAttempts) {                 // Retry #174
          await new Promise(r => setTimeout(r, 10 * job.attempts));
          this.jobs.push(job);
          this.jobs.sort((a, b) => b.priority - a.priority);
        } else {
          this.failed.push(job);                                // Failed Jobs #175
          this.stats.failed++;
        }
      }
    }
    this.processing = false;
  }

  async flush(): Promise<void> {
    while (this.processing || this.jobs.length > 0) {
      await new Promise(r => setTimeout(r, 5));
    }
  }

  failedJobs(): QueuedJob[] { return [...this.failed]; }
}
