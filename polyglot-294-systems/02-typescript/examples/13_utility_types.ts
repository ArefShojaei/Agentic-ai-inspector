// درس ۱۳: Utility Types — ابزارهای آماده‌ی TS
// اجرا: node examples/13_utility_types.ts

interface Article {
  id: number;
  title: string;
  content: string;
  status: "draft" | "published";
}

// ---------- Partial — همه اختیاری (ورودی update) ----------
function updateArticle(id: number, changes: Partial<Article>): void {
  console.log(`به‌روزرسانی #${id}:`, Object.keys(changes).join(", ") || "هیچ");
}
updateArticle(1, { title: "عنوان جدید" });

// ---------- Required — برعکس Partial ----------
type Strict = Required<Article>;

// ---------- Pick / Omit — انتخاب/حذف فیلدها ----------
type ArticlePublic = Pick<Article, "id" | "title" | "status">;   // خروجی API
type ArticleInput = Omit<Article, "id" | "status">;              // ورودی create
const input: ArticleInput = { title: "T", content: "C" };

// ---------- Record — دیکشنری تایپ‌دار ----------
const byStatus: Record<Article["status"], ArticlePublic[]> = {
  draft: [], published: [{ id: 1, title: "A", status: "published" }],
};
console.log("منتشرشده‌ها:", byStatus.published);

// ---------- Readonly — snapshot تغییرناپذیر ----------
const frozen: Readonly<Article> = { id: 1, title: "T", content: "C", status: "draft" };
// frozen.title = "x";   // ❌ TS2540

// ---------- ReturnType / Parameters ----------
function makeArticle(t: string, c: string) { return { title: t, content: c }; }
type MakeArgs = Parameters<typeof makeArticle>;   // [string, string]
type Made = ReturnType<typeof makeArticle>;        // { title: string; content: string }
const args: MakeArgs = ["عنوان", "محتوا"];
const made: Made = makeArticle(...args);
console.log(made);

// ---------- Mapped type سفارشی ----------
type Nullable<T> = { [K in keyof T]: T[K] | null };
type NullableArticle = Nullable<Article>;
const draftState: NullableArticle = { id: null, title: "پیش‌نویس", content: null, status: "draft" };
console.log("nullable:", draftState);
