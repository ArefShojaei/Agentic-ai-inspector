# 🌙 آموزش کامل Lua — از صفر تا الگوهای سیستم‌ها

> Lua زبانی کوچک، سریع و قابل‌حمل است که فلسفه‌اش «مکانیزم به‌جای ویژگی» است: به‌جای ده‌ها ساختمان داده و کلاس، فقط یک ساختار داده (table) و یک مکانیزم قدرتمند (metatable) به شما می‌دهد تا بقیه‌ی زبان را خودتان بسازید. همین سادگی باعث شده Lua موتور اسکریپت بازی‌ها (Roblox، World of Warcraft)، پلاگین‌های NeoVim و درگاه‌های API پرترافیک (OpenResty/nginx-lua) باشد. این بسته، Lua را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد الگوهای فایل زمینه (Router، Container، Middleware، Event و...) را با همین tableها و closureها پیاده می‌کند و در پایان، پروژه‌ی **مینی‌فریم‌ورک `minifw`** را می‌سازیم: یک CMS کوچک کامل، بدون هیچ کتابخانه‌ی خارجی.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
lua examples/01_hello.lua
lua examples/02_variables.lua
# ... تا آخر
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `lua project/minifw.lua` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: print، کامنت، local | `01` |
| ۲ | متغیرها و انواع: nil/number/string/boolean | `02` |
| ۳ | شرط و حلقه: while/repeat/for | `03` |
| ۴ | توابع: first-class، closure، multiple returns | `04` |
| ۵ | table — تنها ساختار داده‌ی Lua | `05` |
| ۶ | کتابخانه‌ی table/string و map/filter | `06` |
| ۷ | metatable — شی‌گرایی در Lua | `07` |
| ۸ | وراثت با زنجیره‌ی metatable | `08` |
| ۹ | خطا: error/pcall/xpcall | `09` |
| ۱۰ | coroutine — async بومی Lua | `10` |
| ۱۱ | الگوهای فایل زمینه در Lua | `11` تا `13` |
| ۱۲ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

Lua یعنی «ماه» در زبان پرتغالی — و واقعاً کوچک است: کل زبان در یک کتابخانه‌ی چند‌صد کیلوبایتی جا می‌شود. کامنت یک‌خطی با `--` و چندخطی با `--[[ ... ]]` است.

```lua
print("سلام دنیا!")
print("نسخه Lua:", _VERSION)     -- Lua 5.4
local x = 10        -- local = محدود به scope
print(x)
```

- با `lua file.lua` هر فایل را اجرا می‌کنیم (مفسر در PATH مستقیم پاسخ می‌دهد).
- ⚠️ مهم‌ترین قانون Lua: **همیشه `local` بنویسید**. متغیر بدون local سراسری (global) می‌شود و همه‌جا دیده می‌شود — منبع کلاسیک باگ.

📁 مثال: `examples/01_hello.lua`

## فصل ۲ — متغیرها و انواع

Lua فقط هشت نوع دارد که مهم‌ترین‌ها این‌هاست: `nil` (بی‌مقدار)، `number` (همه‌ی اعداد **double** هستند — نوع صحیح جدا وجود ندارد!)، `string`، `boolean`، `function` و `table`.

```lua
local name = "سارا"
local nothing = nil
print(type(name), type(nothing))    -- string nil

print(10 / 4)          -- 2.5
print("a" .. "b")      -- ab — اتصال رشته با ..
print(#"hello")        -- 5 — طول با #
print(10 == 10.0)      -- true
print(tonumber("42") + 1, tostring(99) .. "!")   -- 43 99!
```

⚠️ تفاوت بزرگ با اکثر زبان‌ها: در Lua فقط `nil` و `false` «نادرست»اند؛ **صفر و رشته‌ی خالی درست هستند!** یعنی `if 0 then` اجرا می‌شود. اگر از پایتون/جاوااسکریپت می‌آیید این مهم‌ترین دام برای شماست.

- `..` عملگر اتصال رشته است و `#` طول می‌دهد.
- `tonumber`/`tostring` تبدیل صریح انجام می‌دهند.

📁 مثال: `examples/02_variables.lua`

## فصل ۳ — شرط و حلقه

کنترل جریان Lua مینیمال اما کامل است: `if/elseif/else`، سه نوع حلقه‌ی `while`، `repeat...until` (معادل do-while) و دو نوع `for` (عددی و generic).

```lua
for i = 1, 5 do io.write(i, " ") end          -- 1 2 3 4 5
for i = 10, 1, -2 do io.write(i, " ") end     -- 10 8 6 4 2

local t = {10, 20, 30}
for i, v in ipairs(t) do print(i, v) end      -- روی بخش آرایه

local user = {name = "سارا", role = "admin"}
for k, v in pairs(user) do print(k, "=", v) end -- روی کل جدول
```

- `ipairs` فقط بخش آرایه‌ای (اندیس ۱ تا n متوالی) را پیمایش می‌کند؛ `pairs` همه‌ی کلیدها را.
- `repeat...until` حداقل یک بار اجرا می‌شود (مثل do-while در C).
- در پروژه، پیمایش رکوردهای Repository و مسیرهای Router با همین `pairs/ipairs` انجام می‌شود.

📁 مثال: `examples/03_control.lua`

## فصل ۴ — توابع: first-class، closure، multiple returns

توابع در Lua «مقدار» (first-class) هستند: می‌توانید در متغیر بریزید، به تابع پاس کنید و برگردانید. دو ویژگی کم‌نظیر: **چند مقدار برگشتی** در یک return و **closure کامل**.

```lua
local function minmax(t)
  local mn, mx = t[1], t[1]
  for _, v in ipairs(t) do
    if v < mn then mn = v end
    if v > mx then mx = v end
  end
  return mn, mx          -- دو مقدار!
end
print(minmax({5, 2, 9, 1}))     -- 1 9

local function counter()        -- closure
  local count = 0
  return function() count = count + 1 return count end
end
local next_ = counter()
print(next_(), next_(), next_())    -- 1 2 3
```

- `local function f()` معادل و خواناترِ `local f = function()` است.
- `...` (varargs) آرگومان‌های متغیر را می‌گیرد: `function sum(...) ... end`.
- closure پایه‌ی Container در مثال ۱۲ است: factoryهایی که به جدول‌های خصوصی `factories/singletons` دسترسی دارند بدون اینکه بیرون دیده شوند.

📁 مثال: `examples/04_functions.lua`

## فصل ۵ — table: تنها ساختار داده

table در Lua همه‌چیز است: آرایه، دیکشنری، رکورد، کلاس، ماژول و namespace — فقط با یک ساختار. آرایه‌ها **۱-based** هستند (اندیس از ۱ شروع می‌شود، نه صفر!).

```lua
local list = {10, 20, 30}          -- 1-based!
print(list[1], #list)              -- 10 3

local user = {                     -- record / dict
  name = "سارا", role = "editor",
  profile = { email = "s@x.co" }, -- تو در تو
}
user.age = 25                       -- افزودن پویا

table.insert(list, 40)
print(table.concat(list, "-"))      -- 10-20-30-40
```

- دسترسی با نقطه (`user.name`) برای کلید شناسه‌ای و با براکت (`user["role"]`) برای هر کلید.
- `#t` طول بخش آرایه‌ای و `table.insert/remove/concat` ابزارهای آرایه‌اند.
- در پروژه، هر چیز یک table است: routes، users، tokens، repos — دقیقاً الگوی «همه‌چیز table».

📁 مثال: `examples/05_tables.lua`

## فصل ۶ — کتابخانه‌ی table/string و map/filter

Lua کتابخانه‌ی استاندارد عمداً کوچک است؛ map/filter ندارد — خودتان می‌سازید و این یک درس مهم است: ساخت ابرابزارهای کوچک با closure.

```lua
local function map(t, fn)
  local out = {}
  for i, v in ipairs(t) do out[i] = fn(v) end
  return out
end
local function filter(t, pred)
  local out = {}
  for _, v in ipairs(t) do if pred(v) then out[#out + 1] = v end end
  return out
end

table.sort(users, function(a, b) return a.age < b.age end)
print(("hello world"):upper())                     -- رشته هم table است!
print(("a,b,c"):gsub(",", " | "))
print(("key=value"):match("(%w+)=(%w+)"))          -- key value
```

- `table.sort` با comparator و `string.format/upper/gsub/match` تقریباً همه‌ی نیازهای متن را پوشش می‌دهند.
- رشته‌ها هم با `:` متد می‌پذیرند: `("a,b"):gsub(...)` — چون رشته در Lua metatable مشترک دارد.
- pattern خود Lua (مثل `%w+`) با regex فرق دارد — ساده‌تر و سبک‌تر؛ در Router مثال ۱۱ از همان برای `{id}` استفاده می‌کنیم.

📁 مثال: `examples/06_tablelib.lua`

## فصل ۷ — metatable: شی‌گرایی در Lua

مهم‌ترین درس Lua! Lua کلاس ندارد؛ در عضاء **metatable** دارد: جدولی از «رفتارها» که به هر table چسبانده می‌شود. مهم‌ترین کلیدش `__index` است: «اگر فیلد پیدا نشد، این‌جا را نگاه کن». کلاس = table + metatable — همین!

```lua
local Article = {}
Article.__index = Article        -- وقتی فیلد پیدا نشد، این‌جا را نگاه کن

function Article.new(title)
  return setmetatable({title = title, views = 0}, Article)
end

function Article:read()            -- : یعنی self را می‌گیرد
  self.views = self.views + 1
  return self.views
end

local a = Article.new("آموزش Lua")
a:read(); a:read()
print(a:summary())                -- «آموزش Lua» — 2 بازدید
```

- `obj:method(x)` دقیقاً معادل `Class.method(obj, x)` است — `:` فقط self را مخفی پاس می‌کند.
- `__add`, `__tostring`, `__eq` و... عملگرها را overload می‌کنند (در مثال، `Money.new(1000) + Money.new(2500)` کار می‌کند!).
- در پروژه، خودِ `MiniFW` یک table با `__index` است — تمام «کلاس» پروژه همین یک الگوست.

📁 مثال: `examples/07_metatables.lua`

## فصل ۸ — وراثت با زنجیره‌ی metatable

وراثت در Lua یعنی `__index` زنجیره‌ای: metatableِ زیرکلاس با کلید `__index` به کلاس والد اشاره می‌کند، پس جستجوی فیلد از نمونه به زیرکلاس و از آن‌جا به والد ادامه پیدا می‌کند. این همان الگوی **Repository فایل زمینه (#128)** است.

```lua
local BaseRepo = {}
BaseRepo.__index = BaseRepo

function BaseRepo:create(data)      -- متد مشترک همه‌ی repositoryها
  local item = {id = self.next_id}
  for k, v in pairs(data) do item[k] = v end
  self.items[item.id] = item
  self.next_id = self.next_id + 1
  return item
end

local ArticleRepo = {}
ArticleRepo.__index = ArticleRepo
setmetatable(ArticleRepo, {__index = BaseRepo})   -- وراثت!

function ArticleRepo:published()     -- متد مخصوص زیرکلاس
  ...
end
```

- `BaseRepo.new(ArticleRepo)` یعنی «نمونه‌ای بساز که __indexش ArticleRepo باشد» — سازنده‌ی polymorphic.
- متدهای والد بدون هیچ کپی، از طریق زنجیره در دسترس زیرکلاس‌اند؛ اگر زیرکلاس متدی هم‌نام تعریف کند، override کرده است.
- این دقیقاً همان چیزی است که در `08_inheritance.lua` برای `BaseRepo → ArticleRepo` با متد `published` ساخته شده.

📁 مثال: `examples/08_inheritance.lua`

## فصل ۹ — خطا: error/pcall/xpcall

مدیریت خطا در Lua کارکردی است: `error` پرتاب می‌کند و `pcall` (protected call) مثل try/catch عمل می‌کند — دو مقدار برمی‌گرداند: `ok` و نتیجه/خطا. پایه‌ی **Exception Handler (#15)** فایل زمینه.

```lua
local function find_article(id)
  if id <= 0 then
    error({code = 422, msg = "شناسه باید مثبت باشد"}, 2)  -- object error
  end
  return {id = id, title = "مقاله " .. id}
end

local ok, result = pcall(find_article, 5)     -- try/catch بومی Lua
if ok then print(result.title)
else print(result.code, result.msg) end       -- result همان پرتاب‌شده است
```

- به `error` می‌توان **هر مقداری** داد — ما جدول `{code, msg}` پرتاب می‌کنیم (مثل exceptionهای ساخت‌یافته) و این همان الگوی پروژه است (`__err = true`).
- `assert(v, "پیام")` اگر v نادرست/nil باشد خطا می‌دهد — برای پیش‌شرط‌ها عالی است.
- `xpcall(f, debug.traceback)` نسخه‌ی پیشرفته با stack trace است (مثل traceback جاوااسکریپت).
- در پروژه، `MiniFW:handle` کل handler را در `pcall` می‌گیرد و خطا را به status HTTP برمی‌گرداند.

📁 مثال: `examples/09_errors.lua`

## فصل ۱۰ — coroutine: async بومی Lua

coroutine رشته‌ی اجرای «قابل توقف/ادامه» است: ارزان‌ترین ابزار همگام‌سازی در Lua — بدون thread، بدون قفل. هر `yield` اجرا را متوقف و هر `resume` ادامه می‌دهد. این پایه‌ی مفهومی **Queue (#169)** و jobهای پروژه است: پردازش تک‌به‌تک کارها با کنترل کامل.

```lua
local co = coroutine.create(function()
  for i = 1, 3 do
    coroutine.yield("job-" .. i)    -- هر yield = یک آیتم
  end
end)
print(coroutine.resume(co))    -- true  job-1
print(coroutine.resume(co))    -- true  job-2
```

- `coroutine.create` + `resume/status` نسخه‌ی کامل است؛ `coroutine.wrap` نسخه‌ی ساده‌تر که مثل تابع صدا زده می‌شود.
- در مثال، یک **worker** با wrap ساخته می‌شود که jobها را یکی‌یکی از میان `yield`ها می‌کشد و با مقدار sentinel (nil) پایان می‌یابد.
- اگر از Go/Python می‌آیید: coroutine شبیه generator است، نه thread — فقط یک هم‌زمان اجرا می‌شود و جابه‌جایی آن deterministic است.

📁 مثال: `examples/10_coroutine.lua`

## فصل ۱۱ — الگوهای فایل زمینه در Lua

در این فصل سه سیستم کلیدی فایل زمینه را با Lua خالص پیاده می‌کنیم (نسخه‌ی ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `11_router.lua` | Routing System | 1 |
| `12_container_mw.lua` | Service Container + DI + Middleware | 7, 8, 5 |
| `13_events.lua` | Event Dispatcher + Observer + Audit | 12, 13, 238 |

**Routing (#1)** در `11_router.lua`: الگوی `/users/{id}` با `gsub` به pattern بومی Lua تبدیل می‌شود (`{(%w+)}` → `(%S+)`)، مسیر با `string.match` تطبیق و پارامترها در جدول `params` به handler می‌روند. Router با metatable ساخته شده و `app:get/app:post/...` متدهای DSL-مانندش هستند؛ مسیر ناشناخته 404 برمی‌گرداند. حتی مسیرهای تو در تو مثل `/users/{id}/posts/{pid}` را می‌گیرد.

**Container (#7) + DI (#8) + Middleware (#5)** در `12_container_mw.lua`: Container یک جدول closure-محور است — `new_container` دو جدول خصوصی `factories/singletons` را زنده نگه می‌دارد و `resolve` خودِ container را به factory پاس می‌دهد (تزریق وابستگی). `singleton` فقط یک بار می‌سازد و `bind` هر بار نمونه‌ی جدید. Middleware همان onion آشناست: `dispatch(i)` بازگشتی هر لایه را با `next()` اجرا می‌کند — logger بعد از اجرا، auth قبل از اجرا.

**Event Dispatcher (#12) + Observer (#13)** در `13_events.lua`: جدولی از شنونده‌ها + wildcard `article.*` (پیشوند مشترک) + تاریخچه‌ی audit (پایه‌ی سیستم Audit #238). این همان الگوی Observer است: ناشر رویداد هیچ کاری با کارهای جانبی (لاگ، اعلان) ندارد — فقط `dispatch` می‌کند.

هر فایل یک سیستم کاملِ کوچک است با کامنت‌های فارسی؛ آن‌ها را اجرا کنید و خروجی را ببینید.

📁 `examples/11_router.lua`, `examples/12_container_mw.lua`, `examples/13_events.lua`

## فصل ۱۲ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/minifw.lua` (تک‌فایل، بدون هیچ کتابخانه) قرار دارد و همه‌ی این الگوها را در یک CMS کوچک جمع می‌کند:

- **Routing System** — GET/POST/PUT/PATCH/DELETE + پارامتر `{id}` با pattern بومی Lua
- **Middleware** — auth_mw چک توکن `x-auth-token` و 401
- **Exception Handling** — `pcall` در `handle()` + خطاهای tableی `{__err, msg, status}`
- **Auth** — register/login با توکن session، نقش‌ها و جدول مجوزها (gate با `can`)
- **Role/Permission** — admin/editor/reader و مجوزهای `article.*`, `comment.moderate`
- **Repository** — دو repo مقالات/دیدگاه‌ها با create/all + Soft Delete (جدول trashed)
- **Event Dispatcher** — wildcard `article.*` + audit
- **CMS** — Article (draft/publish/views) + Comment (pending/moderate با 403 برای بی‌مجاز)

چند مسیر نمونه:

| متد | مسیر | توضیح |
|------|------|--------|
| GET | `/health` | بررسی سلامت |
| POST | `/login` | ورود، خروجی token |
| POST | `/articles` | ساخت draft (login + مجوز `article.create`) |
| POST | `/articles/{id}/publish` | انتشار (policy: نویسنده یا admin) |
| POST | `/articles/{id}/comments` | ثبت دیدگاه (pending) |
| PATCH | `/comments/{id}/moderate` | تأیید/رد (فقط مجوز `comment.moderate`) |

طرز اجرا: `lua project/minifw.lua` — دموی end-to-end همه‌ی statusهای 200/401/403/404 را اجرا، لاگ و رویدادها را چاپ و در `demo-output.txt` ذخیره می‌کند.

📄 مستندات کامل معماری، جدول مسیرها و فهرست سیستم‌ها در `project/README.md`.

---

## تمرین‌های پایانی

1. متد `PUT /articles/{id}` به minifw اضافه کنید؛ policy «فقط نویسنده یا admin» را با الگوی مسیر publish رعایت کنید.
2. یک middleware rate-limit با closure state بسازید: جدول شمارنده داخل closure (الگوی `12_container_mw.lua`) و پاسخ 429 بعد از ۵ درخواست.
3. به Router پشتیبانی از `query string` اضافه کنید: `GET /articles?page=2` — مسیر را قبل از تطبیق با `path:match("^[^?]+")` جدا کنید.
4. یک listener جدید به EventBus پروژه اضافه کنید که رویداد `comment.created` را در جدول audit با فرمت `%H:%M:%S` لاگ کند.
5. یک coroutine بسازید که «پردازش دسته‌ای» مقالات published را شبیه‌سازی کند: هر yield یک مقاله و در پایان آمار چاپ شود (الگوی `10_coroutine.lua`).

> 💡 پاسخ تمرین ۱ عملاً شبیه مسیر publish در کد پروژه است؛ بقیه را خودتان انجام دهید و با اجرای پروژه مقایسه کنید.

## قدم بعدی

حالا که همه‌ی درس‌ها را گذراندید، وارد `project/` شوید: `project/README.md` معماری کامل MiniFW-Lua را توضیح می‌دهد — از metatableِ اصلی تا policyها. کد را بخوانید (کامنت‌های فارسی رهنما هستند)، دمو را اجرا کنید و بعد تمرین‌ها را روی همان پروژه پیاده کنید. اگر خواستید همین الگوها را با زبان دیگری ببینید، بسته‌های خواهری در همین مجموعه دقیقاً همین سیستم‌ها را با ابزارهای آن زبان‌ها می‌سازند. موفق باشید! 🚀
