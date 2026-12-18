# 🟦 آموزش کامل TypeScript — از صفر تا معماری سیستم‌ها

> این بسته، زبان TypeScript را **به ترتیب و از پایه** آموزش می‌دهد؛ با این پیش‌فرض که JavaScript بلد هستید (اگر نه، اول بسته `01-javascript` را بخوانید). در هر فصل، الگوهای فایل زمینه (Router، Middleware، Container، Event و...) را **با تایپ‌های واقعی** پیاده می‌کنیم و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** با تایپ‌کاملی که نشان‌دهنده‌ی قدرت TS در معماری است.

**روش اجرا — Node 24+ مستقیم فایل‌های TS را اجرا می‌کند (type stripping):**

```bash
node examples/01_hello.ts
```

**روش دوم — کامپایل با tsc (برای دیدن خطاهای تایپ، پیشنهاد می‌شود):**

```bash
npx tsc --noEmit examples/01_hello.ts          # فقط بررسی تایپ
npx tsc examples/*.ts --outDir dist --target es2022 --module nodenext --moduleResolution nodenext   # کامپایل
node dist/01_hello.js
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `node project/src/main.ts` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع: چرا TypeScript؟ نصب و اجرا | `01` |
| ۲ | تایپ‌های پایه و type inference | `02` تا `03` |
| ۳ | Union، Literal، Narrowing و any/unknown | `04` تا `05` |
| ۴ | توابع: parameter/return types و overloads | `06` |
| ۵ | Interface و Type Alias — قراردادهای سیستم‌ها | `07` تا `08` |
| ۶ | کلاس‌ها: implements، abstract، generics | `09` تا `10` |
| ۷ | Generics عمیق: Repository و Container تایپ‌دار | `11` تا `12` |
| ۸ | Utility Types و Mapped Types | `13` |
| ۹ | Modules و project setup (tsconfig) | `14` |
| ۱۰ | خطاها و type guards | `15` |
| ۱۱ | الگوهای فایل زمینه در TypeScript | `16` تا `23` |
| ۱۲ | پروژه پایانی: مینی‌فریم‌ورک تایپ‌دار `minifw` | `project/` |

---

## فصل ۱ — چرا TypeScript؟

TypeScript = JavaScript + **Type System**. سه انگیزه‌ی اصلی (طبق فایل زمینه که «API ساده و خوانا» و «قابلیت اتصال» می‌خواهد):

1. **خطاها موقع کامپایل گیر می‌افتند، نه در production.**
2. **تایپ = مستندات زنده** — امضای هر سرویس بدون باز کردن بدنه‌اش معلوم است.
3. **autocomplete و refactor ایمن** — در پروژه‌های ۲۹۴ سیستمی، وقتی امضای Container عوض شود، کامپایلر همه‌ی جاهای استفاده را نشان می‌دهد.

```ts
const user: { id: number; name: string } = { id: 1, name: "سارا" };
// user.id = "x";  ❌ compile error: Type 'string' is not assignable to type 'number'
```

📁 `examples/01_hello.ts`

## فصل ۲ — تایپ‌های پایه و Inference

```ts
let count: number = 0;
let title: string = "TS";
let tags: string[] = ["ts", "web"];
let tuple: [number, string] = [1, "admin"];     // طول و نوع ثابت

// Inference — TS خودش تایپ را حدس می‌زند؛ annotation اضافه لازم نیست:
const nums = [1, 2, 3];           // number[]
// nums.push("x");  ❌ خطا

// تایپ توابع:
function add(a: number, b: number): number { return a + b; }
```

📁 `examples/02_basics.ts`

## فصل ۳ — Union و Literal Types

```ts
type Method = "GET" | "POST" | "PUT" | "DELETE";     // literal union — دقیقاً ردیف ۱ فایل زمینه!
type Status = "draft" | "published" | "archived";

function route(method: Method, path: string) { ... }
route("GET", "/users");      // ✅
route("FETCH", "/users");    // ❌ خطا — قبل از اجرا!
```

📁 `examples/03_union_literal.ts`

## فصل ۴ — Narrowing و unknown

`any` دزدِ تایپ است؛ `unknown` اما **مجبورت می‌کند اول تایپ را چک کنی** (Data Validation #134 به همین شکل کار می‌کند):

```ts
function parse(json: string): unknown {
  return JSON.parse(json);
}
const data: unknown = parse('{"id":1}');
if (typeof data === "object" && data !== null && "id" in data) {
  // اینجا data تایپ دقیق ندارد اما چک شده است
}
```

📁 `examples/04_unknown.ts`, `05_narrowing.ts`

## فصل ۵ — توابع تایپ‌دار

```ts
type Handler = (req: Request, res: Response) => Response | Promise<Response>;

function debounce(fn: Handler, ms: number): Handler { ... }

// Optional و default parameters:
function paginate(page = 1, perPage = 10): { page: number; perPage: number } { ... }

// Function Overloads:
function find(id: number): Article;
function find(slug: string): Article;
function find(key: number | string): Article { ... }
```

📁 `examples/06_functions.ts`

## فصل ۶ — Interface: قرارداد سیستم‌ها

Interface مهم‌ترین ابزار TS برای معماری فایل زمینه است — همان «Interfaces» بخش استاندارد ۴ فایل زمینه:

```ts
interface Repository<T> {           // قرارداد Repository System (#128)
  create(data: Partial<T>): T;
  find(id: number): T | null;
  all(options?: QueryOptions): Paginated<T>;
  update(id: number, changes: Partial<T>): T | null;
  delete(id: number): boolean;
}

interface Middleware {              // قرارداد Middleware System (#5)
  (ctx: Context, next: () => Promise<Response>): Promise<Response> | Response;
}
```

- `?` برای فیلد اختیاری، `readonly` برای تغییرناپذیری.
- `extends` برای گسترش قراردادها.
- index signature برای config داینامیک: `[key: string]: unknown`.

📁 `examples/07_interfaces.ts`, `08_type_alias.ts`

## فصل ۷ — کلاس‌ها با تایپ: implements و abstract

```ts
abstract class BaseRepository<T extends { id: number }> implements Repository<T> {
  abstract create(data: Partial<T>): T;
  protected items = new Map<number, T>();
}

class ArticleRepo extends BaseRepository<Article> {
  create(data: Partial<Article>): Article { ... }   // تایپ دقیق، نه any
}
```

- `implements` = کلاسِ قرارداد را اجرا می‌کند (نوع)؛ `extends` = ارث‌بری (پیاده‌سازی).
- modifierها: `public` (پیش‌فرض)، `protected`، `private`، `readonly`.
- `abstract` = باید در زیرکلاس پیاده شود.

📁 `examples/09_classes.ts`, `10_abstract.ts`

## فصل ۸ — Generics: قلب کدهای قابل‌استفاده‌مجدد

Generics یعنی «تایپ به‌عنوان پارامتر» — با یک‌بار نوشتن Container، برای همه‌ی ۲۹۴ سیستم تایپ‌دار کار می‌کند:

```ts
class Container {
  #singletons = new Map<string, unknown>();
  singleton<T>(key: string, factory: (c: Container) => T): void;
  resolve<T>(key: string): T;         // ← خروجی دقیقاً همان تایپی که factory ساخته
}

const users = container.resolve<UserService>("users");   // users: UserService بدون cast!
```

- `<T extends X>` = constraint (محدود کردن تایپ).
- `<K extends keyof T>` = keyof operator.
- Generic defaults: `<T = string>`.

📁 `examples/11_generics.ts`, `12_container_types.ts`

## فصل ۹ — Utility و Mapped Types

TS ابزارهای آماده برای تبدیل تایپ‌ها دارد — در «رؤیای هر معمار»:

```ts
interface Article { id: number; title: string; content: string; status: string; }

type ArticleInput   = Partial<Article>;       // همه‌ی فیلدها اختیاری (برای create)
type ArticleDraft   = Omit<Article, "id">;    // بدون id (id را DB می‌سازد)
type ArticlePublic  = Pick<Article, "id" | "title" | "status">;   // فقط فیلدهای عمومی
type ArticleLabels  = Record<string, Article>;
type ReadonlyArticle = Readonly<Article>;    // snapshot — Frozen

// Mapped + keyof:
function pluck<T, K extends keyof T>(items: T[], key: K): T[K][] {
  return items.map(item => item[key]);
}
```

📁 `examples/13_utility_types.ts`

## فصل ۱۰ — Modules و tsconfig

```json
{
  "compilerOptions": {
    "target": "ES2022",
    "module": "NodeNext",
    "moduleResolution": "NodeNext",
    "strict": true,               ← همیشه true!
    "outDir": "dist",
    "declaration": true
  }
}
```

📁 `examples/14_modules/` (با tsconfig نمونه)

## فصل ۱۱ — خطاها و Type Guards

```ts
class AppError extends Error {
  constructor(message: string, public status: number = 500) { super(message); }
}

function isAppError(e: unknown): e is AppError {    // "e is X" = type guard
  return e instanceof AppError;
}

try { ... } catch (e: unknown) {
  if (isAppError(e)) console.log(e.status);         // ✅ تایپ‌دار
}
```

📁 `examples/15_type_guards.ts`

## فصل ۱۲ — الگوهای فایل زمینه در TypeScript

همان هشت سیستم بسته‌ی JS، این بار **با اینترفیس‌ها و generics واقعی** — تفاوت را حس کنید:

| مثال | سیستم فایل زمینه | تایپ کلیدی |
|------|-------------------|------------|
| `16_router.ts` | Routing #1 | `type Method = "GET"\|"POST"\|...` |
| `17_container.ts` | Container #7 + DI #8 | `resolve<T>()` |
| `18_middleware.ts` | Middleware #5 | `interface Middleware` |
| `19_config_env.ts` | Config #9 + Env #10 | `interface ConfigStore` |
| `20_validation.ts` | Validation #134 | `Rule<T>` |
| `21_auth_roles.ts` | Auth #21 + Role #35 | `type Role`, `Permission` |
| `22_repository.ts` | Repository #128 | `Repository<T>` |
| `23_events_queue.ts` | Events #11 + Queue #169 | `EventMap` typed events |

## فصل ۱۳ — پروژه پایانی: `minifw` تایپ‌دار

در `project/` — همان مینی‌فریم‌ورک بسته‌ی JavaScript اما با:
- **اینترفیس برای هر سیستم**: `IRepository<T>`, `IMiddleware`, `IValidator`, `EventMap`
- **Container تایپ‌دار**: `resolve<T>` بدون cast
- **Result type** برای خطاها و `EventMap` برای رویدادهای type-safe
- **tsconfig.json strict** — همه‌ی فایل‌ها با `tsc --noEmit` چک می‌شوند

📄 مستندات در `project/README.md`.

---

## تمرین‌های پایانی

1. یک type guard بنویسید که تشخیص دهد یک `unknown` ،`ArticleInput` معتبر است.
2. `EventMap` پروژه را گسترش دهید: رویداد `comment.approved` با payload تایپ‌دار اضافه کنید.
3. یک utility type بنویسید: `DeepPartial<T>` (تمام فیلدهای تودرتو اختیاری).
4. متد `PUT /articles/:id` را با تایپ دقیق input/output به پروژه اضافه کنید.
5. `resolve` را طوری تغییر دهید که اگر تایپ درخواستی با binding ناسازگار باشد، **موقع کامپایل** خطا بدهد (راهنمایی: symbol key یا `typedKey<T>()`).

> 💡 تمرین ۱ تا ۳ در مثال‌ها ردپایی دارند؛ ۴ و ۵ را در خود پروژه اجرا کنید.

موفق باشید! 🚀
