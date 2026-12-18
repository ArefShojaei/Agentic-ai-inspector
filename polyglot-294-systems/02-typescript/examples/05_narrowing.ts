// درس ۵: Narrowing — تایپ، با هر چک دقیق‌تر می‌شود
// اجرا: node examples/05_narrowing.ts

type Shape =
  | { kind: "circle"; radius: number }
  | { kind: "square"; side: number }
  | { kind: "rect"; w: number; h: number };

function area(shape: Shape): number {
  switch (shape.kind) {                    // discriminant — «kind» جنس را تعیین می‌کند
    case "circle":
      return Math.PI * shape.radius ** 2;      // اینجا shape فقط circle است
    case "square":
      return shape.side ** 2;                  // اینجا square
    case "rect":
      return shape.w * shape.h;                // اینجا rect
  }
}

console.log("دایره:", area({ kind: "circle", radius: 2 }).toFixed(2));
console.log("مربع:", area({ kind: "square", side: 3 }));
console.log("مستطیل:", area({ kind: "rect", w: 4, h: 5 }));

// ---------- nullish narrowing ----------
function greet(name: string | null): string {
  if (name === null) return "سلام مهمان!";
  return `سلام ${name}`;                    // اینجا تایپ name فقط string است
}
console.log(greet(null), "|", greet("مینا"));

// ---------- in / typeof / instanceof ----------
function process(input: string | number | Date) {
  if (input instanceof Date) return input.getFullYear();
  if (typeof input === "number") return input * 2;
  return input.toUpperCase();
}
console.log(process(new Date()), process(21), process("ts"));

// این الگوی «تagged union + switch» دقیقاً ساختار رویدادها و خطاهای
// پروژه است: هر event یک kind دارد و TS بعد از switch تایپ دقیق می‌دهد.
