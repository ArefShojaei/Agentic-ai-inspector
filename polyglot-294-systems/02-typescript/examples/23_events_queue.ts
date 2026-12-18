// مثال ۲۳: Event System (#11) تایپ‌دار + Queue (#169)
// اجرا: node dist/23_events_queue.js

// ---------- EventMap — رویدادها با payload تایپ‌دار ----------
interface EventMap {
  "user.registered":  { userId: number; email: string };
  "article.published": { articleId: number; title: string };
  "comment.created":   { commentId: number; articleId: number };
}

type EventName = keyof EventMap;
type Listener<K extends EventName> = (payload: EventMap[K]) => void;

class TypedEventBus {
  private listeners = new Map<EventName, Listener<EventName>[]>();

  on<K extends EventName>(event: K, listener: Listener<K>): this {
    const list = (this.listeners.get(event) ?? []) as Listener<EventName>[];
    list.push(listener as Listener<EventName>);
    this.listeners.set(event, list);
    return this;
  }

  dispatch<K extends EventName>(event: K, payload: EventMap[K]): void {
    for (const l of this.listeners.get(event) ?? []) {
      (l as Listener<K>)(payload);
    }
  }
}

// ---------- Queue تایپ‌دار ----------
interface Job<T> { name: string; payload: T; attempts: number; run: (p: T) => Promise<void> }

class Queue {
  private jobs: Job<unknown>[] = [];
  private processing = false;
  constructor(private maxAttempts = 3) {}

  push<T>(name: string, payload: T, run: (p: T) => Promise<void>): void {
    this.jobs.push({ name, payload, attempts: 0, run: run as (p: unknown) => Promise<void> });
    void this.drain();
  }

  private async drain(): Promise<void> {
    if (this.processing) return;
    this.processing = true;
    while (this.jobs.length > 0) {
      const job = this.jobs.shift()!;
      try {
        await job.run(job.payload);
      } catch (err) {
        job.attempts++;
        console.log(`  ↩️  «${job.name}» تلاش ${job.attempts} شکست: ${(err as Error).message}`);
        if (job.attempts < this.maxAttempts) this.jobs.push(job);
        else console.log(`  💀 «${job.name}» رها شد`);
      }
    }
    this.processing = false;
  }

  async flush(): Promise<void> {
    while (this.processing || this.jobs.length) await new Promise(r => setTimeout(r, 5));
  }
}

// ---------- سناریو ----------
const bus = new TypedEventBus();
bus.on("article.published", ({ title }) => console.log(`🔔 اعلان: «${title}» منتشر شد`));
bus.on("user.registered", ({ email }) => console.log(`📧 ایمیل خوش‌آمد به ${email}`));

const queue = new Queue();
let attempts = 0;
queue.push("email.send", { to: "x@y.z" }, async () => {
  attempts++;
  if (attempts < 2) throw new Error("SMTP موقتاً قطع");
  console.log("  📤 ایمیل رفت (بعد از retry)");
});

async function main(): Promise<void> {
  bus.dispatch("user.registered", { userId: 1, email: "mina@x.co" });
  bus.dispatch("article.published", { articleId: 9, title: "TS Events" });
  // bus.dispatch("article.published", { wrong: true });  ← کامپایلر payload اشتباه را نمی‌پذیرد!

  await queue.flush();
  console.log("تمام.");
}
void main();
