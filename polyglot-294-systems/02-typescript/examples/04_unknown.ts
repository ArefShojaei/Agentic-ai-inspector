// درس ۴: any نکن، unknown کن — داده‌ی بیرونی را ایمن بخوان
// اجرا: node examples/04_unknown.ts

// داده‌ی ورودی کاربر/شبکه همیشه مشکوک است — Validation #134 فایل زمینه.

// ---------- any: تایپ را خاموش می‌کند (خطرناک) ----------
const anyData: any = JSON.parse('{"id": 1}');
// این خط را از کامنت دربیاورید تا خطر any را ببینید — 💣 موقع اجرا می‌ترکد و TS ساکت است:
// console.log(anyData.whatever.doesNotExist);
console.log("any: TS جلوی این خط را نمی‌گیرد — برای همین any ممنوع!");

// ---------- unknown: مجبورت می‌کند اول چک کنی ----------
const raw: unknown = JSON.parse('{"id": 2, "name": "سارا"}');

// raw.name        // ❌ TS2571: Object is of type 'unknown'
// راه درست ۱ — typeof:
if (typeof raw === "object" && raw !== null && "name" in raw) {
  const maybe = (raw as { name: unknown }).name;
  if (typeof maybe === "string") {
    console.log("نام (checked):", maybe.toUpperCase());   // ✅ فقط بعد از اثبات string
  }
}

// ---------- type predicate برای استفاده‌ی مکرر ----------
function isArticle(value: unknown): value is { id: number; title: string } {
  return (
    typeof value === "object" && value !== null &&
    "id" in value && typeof (value as any).id === "number" &&
    "title" in value && typeof (value as any).title === "string"
  );
}

const inputs: unknown[] = [
  { id: 1, title: "معتبر" },
  { id: "بدون عدد", title: 12 },
  "رشته‌ی ساده",
];

for (const item of inputs) {
  if (isArticle(item)) {
    // داخل این بلوک تایپ item خودکار می‌شود { id: number; title: string }:
    console.log("✅ مقاله:", item.id, "—", item.title);
  } else {
    console.log("⛔ رد شد:", JSON.stringify(item));
  }
}

// در پروژه، هر ورودی JSON از type guard رد می‌شود قبل از رسیدن به سرویس‌ها.
