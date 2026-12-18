// درس ۹: کلاس‌ها — modifierها، parameter properties، implements
// اجرا: node examples/09_classes.ts

// ---------- کلاس تایپ‌دار ----------
class Article {
  // parameter properties — تعریف + تخصیص در یک خط:
  constructor(
    public id: number,
    public title: string,
    private views: number = 0,
    readonly createdAt: Date = new Date(),
  ) {}

  read(): number {
    this.views++;                       // ✅ داخل کلاس مجاز
    return this.views;
  }

  get summary(): string {
    return `«${this.title}» — ${this.views} بازدید`;
  }
}

const art = new Article(1, "TS Classes");
art.read(); art.read();
console.log(art.summary);
// art.views;      // ❌ TS2341: private
// art.id = 99;    // ❌ readonly

// ---------- implements — کلاسِ قرارداد ----------
interface Stringable { toString(): string; }

class Money implements Stringable {
  constructor(private amount: number, public unit: string = "IRR") {}
  toString(): string { return `${this.amount.toLocaleString("fa-IR")} ${this.unit}`; }
}
console.log(String(new Money(150000)));

// ---------- static ----------
class Counter {
  static instances = 0;
  constructor() { Counter.instances++; }
  static get count() { return Counter.instances; }
}
new Counter(); new Counter();
console.log("تعداد نمونه:", Counter.count);

// ---------- abstract ----------
abstract class Shape2 {
  abstract area(): number;
  describe(): string { return `مساحت: ${this.area().toFixed(2)}`; }
}
class Circle extends Shape2 {
  constructor(private r: number) { super(); }
  area(): number { return Math.PI * this.r ** 2; }
}
console.log(new Circle(3).describe());
