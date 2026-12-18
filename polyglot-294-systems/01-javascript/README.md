# 🟨 آموزش کامل JavaScript — از صفر تا معماری سیستم‌ها

> این بسته، زبان JavaScript را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در هر فصل، الگوهای فایل زمینه (Router، Middleware، Container، Event و...) را با مثال واقعی پیاده می‌کند و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Database-like, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
node examples/01_hello.js
node examples/02_variables.js
# ... تا آخر
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `node project/src/main.js` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: Node.js و اجرای اول برنامه | `01` تا `02` |
| ۲ | متغیرها، انواع داده و عملگرها | `02` تا `04` |
| ۳ | کنترل جریان: شرط و حلقه | `05` تا `07` |
| ۴ | توابع و Closure | `08` تا `09` |
| ۵ | آرایه‌ها و متدهای کاربردی آن‌ها | `10` تا `11` |
| ۶ | اشیا (Object) و کاربرد آن‌ها | `12` |
| ۷ | کلاس، وراثت و شی‌گرایی | `13` تا `14` |
| ۸ | ماژول‌ها (ES Modules) | `15` |
| ۹ | کار با Promise و async/await | `16` تا `18` |
| ۱۰ | خطاها و Exception Handling | `19` |
| ۱۱ | Event و الگوی Observer | `20` |
| ۱۲ | الگوهای فایل زمینه در JavaScript | `21` تا `28` |
| ۱۳ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

JavaScript زبان برنامه‌نویسی وب است که با Node.js هم در سرور اجرا می‌شود. برای اجرای کدهای JS روی سیستم خودتان باید Node.js نصب باشد.

```js
console.log("سلام دنیا!"); // چاپ در خروجی (کنسول)
```

- با `node file.js` هر فایل JS را اجرا می‌کنیم.
- `console.log` پرکاربردترین دستور چاپ/دیباگ است.

📁 مثال‌ها: `examples/01_hello.js`, `examples/02_variables.js`

## فصل ۲ — متغیرها و انواع داده

```js
let name = "علی";          // رشته (String)
const age = 25;             // عدد (Number) — const قابل تغییر نیست
let price = 19.99;
let isActive = true;        // بولین
let items = null;           // null یعنی «خالی»
let notDefined;             // undefined یعنی «تعریف‌شده اما بدون مقدار»
```

سه راه تعریف متغیر داریم:
- `var`: قدیمی — فقط در کدهای خیلی قدیمی می‌بینید (function scope).
- `let`: مدرن — قابل تغییر (block scope).
- `const`: مدرن — غیرقابل تغییر؛ پیش‌فرض انتخاب شما باشد.

⚠️ JavaScript زبانی با **تایپ پویا (dynamic typing)** است: نوع متغیر موقع اجرا مشخص می‌شود. (برای افزودن تایپ، سراغ TypeScript در بسته `02-typescript` بروید.)

Template literal برای ترکیب رشته‌ها:

```js
console.log(`نام: ${name} — سن: ${age}`);
```

📁 `examples/02_variables.js`, `examples/03_strings.js`

## فصل ۳ — کنترل جریان

```js
if (age >= 18) {
  console.log("بزرگسال");
} else {
  console.log("نوجوان");
}

for (let i = 0; i < 5; i++) console.log(i);       // حلقه کلاسیک
for (const item of ["a", "b", "c"]) console.log(item); // حلقه روی آرایه
```

- `switch` هم برای حالت‌های متعدد کاربرد دارد.
- `while` و `do...while` حلقه‌های شرطی هستند.

📁 `examples/05_conditionals.js`, `examples/06_loops.js`, `examples/07_switch.js`

## فصل ۴ — توابع و Closure

```js
function add(a, b) { return a + b; }   // تعریف کلاسیک
const mul = (a, b) => a * b;           // Arrow function (ES6)
const greet = (name = "مهمان") => `سلام ${name}`; // مقدار پیش‌فرض
```

**Closure** یعنی تابع داخلی، متغیرهای محیط تعریف خود را «به یاد دارد»:

```js
function counter() {
  let count = 0;                 // این متغیر در حافظه می‌ماند
  return () => ++count;          // تابع برگشتی به count دسترسی دارد
}
const next = counter();
next(); // 1
next(); // 2
```

Closure پایه‌ی Middleware، Event Handler و الگوهای بسیار دیگری در JS است.

📁 `examples/08_functions.js`, `examples/09_closures.js`

## فصل ۵ — آرایه‌ها و متدهای کاربردی

آرایه در JS انعطاف‌پذیر است:

```js
const nums = [1, 2, 3, 4, 5];
nums.map(n => n * 2);       // [2,4,6,8,10]  — تبدیل
nums.filter(n => n > 2);    // [3,4,5]       — فیلتر
nums.reduce((s, n) => s + n, 0); // 15      — تجمیع
nums.find(n => n > 3);      // 4            — اولین مورد
nums.some(n => n > 4);      // true         — وجود دارد؟
nums.sort((a, b) => b - a); // مرتب‌سازی نزولی
```

این متدها در پروژه‌های واقعی (فیلتر کردن کاربران، مرتب‌سازی مقالات و...) همیشه استفاده می‌شوند.

📁 `examples/10_arrays.js`, `examples/11_array_methods.js`

## فصل ۶ — اشیا (Objects)

```js
const user = {
  id: 1,
  name: "سارا",
  role: "admin",
  greet() { return `من ${this.name} هستم`; }  // متد
};
console.log(user.name);      // دسترسی با dot
console.log(user["role"]);   // دسترسی با bracket
const { name, role } = user; // Destructuring
```

Objectها در JS نقش «record» و «struct» را بازی می‌کنند؛ در پروژه، هر Request و Response و Config یک Object است.

📁 `examples/12_objects.js`

## فصل ۷ — کلاس‌ها و شی‌گرایی (OOP)

ES6 سینتکس کلاس به JS آورد:

```js
class User {
  #password;                       // فیلد خصوصی (#)
  constructor(id, name, password) {
    this.id = id;
    this.name = name;
    this.#password = password;
  }
  checkPassword(pw) { return this.#password === pw; }
}

class Admin extends User {         // وراثت
  constructor(id, name, pw) { super(id, name, pw); this.permissions = ["*"]; }
}
```

- `extends` + `super()` = وراثت
- `#field` = خصوصی‌سازی (encapsulation)
- `static` members بدون ساخت نمونه صدا زده می‌شوند.

شی‌گرایی برای سیستم‌های فایل زمینه ضروری است: Router یک کلاس است، Container یک کلاس است و...

📁 `examples/13_classes.js`, `examples/14_inheritance.js`

## فصل ۸ — ماژول‌ها (ES Modules)

هر فایل یک ماژول است:

```js
// math.js
export function add(a, b) { return a + b; }
export const PI = 3.14;

// main.js
import { add, PI } from "./math.js";
```

در همه مثال‌ها و پروژه این بسته از `"type": "module"` استفاده می‌کنیم.

📁 `examples/15_modules/`

## فصل ۹ — Promise و async/await

کد غیرهمگام (asynchronous) قلب JS است:

```js
const p = fetch("https://api.example.com/data")  // Promise
  .then(res => res.json())
  .catch(err => console.error(err));

// یا با async/await (سینتکس تمیزتر):
async function getData() {
  try {
    const res = await fetch(url);
    return await res.json();
  } catch (err) {
    // مدیریت خطا
  }
}
```

- **Promise**: نتیجه آینده (resolved / rejected).
- **async/await**: نوشتن کد async به سبک sync.
- فایل زمینه Queue System را با همین ابزار پیاده می‌کنیم.

📁 `examples/16_promise.js`, `examples/17_async_await.js`, `examples/18_event_loop.js`

## فصل ۱۰ — مدیریت خطا

```js
class ValidationError extends Error {
  constructor(message) {
    super(message);
    this.name = "ValidationError";
  }
}

try {
  throw new ValidationError("ایمیل نامعتبر است");
} catch (err) {
  if (err instanceof ValidationError) console.log("خطای اعتبارسنجی:", err.message);
} finally {
  console.log("همیشه اجرا می‌شود");
}
```

فایل زمینه سیستم **Exception Handler** (#15) و **Error Handler** (#16) دارد؛ پایه هر دو، همین try/catch است.

📁 `examples/19_errors.js`

## فصل ۱۱ — Event System و الگوی Observer

Node.js از birth با Event کار می‌کند:

```js
import { EventEmitter } from "node:events";
const emitter = new EventEmitter();

emitter.on("user.registered", (user) => {   // شنونده
  console.log(`خوش آمدی ${user.name}!`);
});
emitter.emit("user.registered", { name: "مینا" }); // انتشار رویداد
```

این دقیقاً همان **Event Dispatcher (#12)** و **Observer (#13)** فایل زمینه است: تولیدکننده رویداد نباید خودش کارهای جانبی (ارسال ایمیل، ثبت لاگ و...) را انجام دهد؛ فقط رویداد منتشر می‌کند و شنونده‌ها واکنش نشان می‌دهند.

📁 `examples/20_event_emitter.js`

## فصل ۱۲ — الگوهای فایل زمینه در JavaScript

در این فصل، هفت سیستم کلیدی فایل زمینه را با JS خالص پیاده می‌کنیم (نسخه‌ی ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `21_router.js` | Routing System | 1 |
| `22_container.js` | Service Container + DI | 7, 8 |
| `23_middleware.js` | Middleware System | 5 |
| `24_config_env.js` | Configuration + Environment | 9, 10 |
| `25_validation.js` | Data Validation | 134 |
| `26_auth_roles.js` | Authentication + Role | 21, 35 |
| `27_repository.js` | Repository System | 128 |
| `28_queue_events.js` | Queue + Job System | 169, 170 |

هر فایل یک سیستم کاملِ کوچک است با کامنت‌های فارسی؛ آن‌ها را اجرا کنید و خروجی را ببینید. بعد از خواندن این فصل، وارد پروژه شوید.

## فصل ۱۳ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/` قرار دارد و شامل:

- **Routing System** — GET/POST/PUT/DELETE + پارامتر مسیر (`/users/:id`)
- **Request/Response** — مدل‌های HTTP با helper های JSON/HTML
- **Middleware Pipeline** — زنجیره‌ی قابل‌اضافه‌شدن (auth, logging, rate-limit)
- **Service Container + DI** — bind/singleton/resolve
- **Config + Env** — خواندن `.env` و config
- **Event Dispatcher + Observer**
- **Validation System** — rules + errors bag
- **In-Memory Repository** — لایه داده بدون دیتابیس (الگوی Repository #128)
- **Auth System** — register/login/session-token + Password Hash
- **Role/Permission/Polic**y — Authorization فایل زمینه
- **CMS App** — Article + Category + Comment + Like (دسته ۳ فایل زمینه)
- **Queue System** — job های deferred با setTimeout worker

📄 مستندات کامل معماری، اجرا و تست در `project/README.md`.

---

## تمرین‌های پایانی

1. یک middleware بنویسید که اگر هدر `x-api-key` وجود نداشت، پاسخ 401 برگرداند.
2. متد `PUT /articles/:id` را به پروژه اضافه کنید (update مقاله).
3. یک Event به نام `article.published` اضافه کنید که هنگام انتشار مقاله، یک job به صف اضافه کند.
4. سیستم Rate Limiter ساده بنویسید: بیش از ۵ درخواست در ۱۰ ثانیه از یک IP = 429.
5. Permission `articles.delete` را اضافه و به Policy متصل کنید.

> 💡 پاسخ تمرین ۱ تا ۳ عملاً در کد پروژه وجود دارد (فایل‌های middleware و events را ببینید)؛ تمرین ۴ و ۵ را خودتان انجام دهید و با اجرای پروژه مقایسه کنید.

موفق باشید! 🚀
