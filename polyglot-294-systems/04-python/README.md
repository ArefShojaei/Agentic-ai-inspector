# 🐍 آموزش کامل Python — از صفر تا معماری سیستم‌ها

> Python زبانی است که فلسفه‌اش «خوانایی بالاتر از همه‌چیز» است: سینتکسی تمیز و بی‌اغراق، کتابخانه استاندارد غنی و جامعه‌ای که از وب (Django/FastAPI) تا هوش مصنوعی را پوشش می‌دهد. این بسته، Python را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در فصل‌های پایانی، الگوهای فایل زمینه (Router، Container، Middleware، Event و...) را با همان ابزارهایی که یاد گرفتید پیاده می‌کند و در پایان، پروژه‌ی کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Database-like, Auth, CMS) را بدون هیچ وابستگی خارجی پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
python3 examples/01_hello.py
python3 examples/02_variables.py
# ... تا آخر
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `python3 project/minifw.py` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: print و type hints | `01` |
| ۲ | متغیرها، انواع داده و تبدیل | `02` |
| ۳ | رشته‌ها و f-string | `03` |
| ۴ | کنترل جریان: if/for/while/match | `04` |
| ۵ | توابع: پیش‌فرض، *args/**kwargs، lambda | `05` |
| ۶ | لیست‌ها، comprehension و generator | `06` |
| ۷ | دیکشنری و set | `07` |
| ۸ | کلاس‌ها: dataclass، property، staticmethod | `08` |
| ۹ | وراثت و ABC (interface پایتون) | `09` |
| ۱۰ | Exception hierarchy | `10` |
| ۱۱ | Decorator — پایه‌ی Middleware پایتون | `11` |
| ۱۲ | الگوهای فایل زمینه در Python | `12` تا `17` |
| ۱۳ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

Python را با ساده‌ترین دستور ممکن شروع می‌کنیم: `print`. اما از همان خط اول یک عادت حرفه‌ای را تمرین می‌کنیم: **type hint**. پایتون زبانی با تایپ پویاست (نوع متغیر موقع اجرا مشخص می‌شود)، ولی می‌توانید — و حرفه‌ای‌ها می‌نویسند — نوع هر متغیر و تابع را با annotation مشخص کنید؛ این annotationها موقع اجرا چک نمی‌شوند اما مستندِ زنده‌ی کد شما هستند.

```python
print("سلام دنیا!")
name: str = "سارا"          # type hint (اختیاری ولی حرفه‌ای)
age: int = 25
print(f"نام: {name} — سن: {age}")
print(type(age), type(name))   # <class 'int'> <class 'str'>
```

- با `python3 file.py` هر فایل پایتون را اجرا می‌کنیم.
- `print` پرکاربردترین ابزار چاپ و دیباگ است و `type()` نوع هر مقدار را می‌گوید.
- نام‌گذاری پایتون **snake_case** است (PEP 8): `user_name` نه `userName`.

📁 مثال: `examples/01_hello.py`

## فصل ۲ — متغیرها و انواع داده

چهار نوع پایه‌ی پایتون: `int` (عدد صحیح بدون سقف اندازه!)، `float`، `bool` و `None` (معادل null در JS). پایتون برخلاف بعضی زبان‌ها برای عدد صحیح overflow ندارد؛ `2 ** 1000` بدون مشکل حساب می‌شود. تبدیل انواع هم با توابع `int()`, `str()`, `float()`, `bool()` صریح است.

```python
x = 10                  # int
y = 3.14                # float
flag = True             # bool
nothing = None          # مثل null
print(x + int("5"), y, flag, nothing is None)
print(str(10) + "!", bool(0), bool(""))   # 10! False False
```

⚠️ دو نکته که تازه‌کارها را می‌گیرد:
- `bool(0)` و `bool("")` برابر `False`اند اما `bool("0")` برابر `True` است — چون رشته‌ی غیرخالی است.
- مقایسه با `None` همیشه با `is None` انجام می‌شود نه `== None`.

📁 مثال: `examples/02_variables.py`

## فصل ۳ — رشته‌ها و f-string

رشته در پایتون تغییرناپذیر (immutable) است و روش اصلی قالب‌بندی مدرن، **f-string** است: قبل از کوتیشن حرف `f` بگذارید و هر عبارت پایتون را داخل `{}` بنویسید.

```python
s = "Hello World"
print(s.upper(), s.lower(), len(s))
print(s[0:5], s.split(), "-".join(["a", "b"]))   # Hello ['Hello','World'] a-b
print(f"{3.14159:.2f}")                          # 3.14 — فرمت اعشار
print(s.replace("World", "دنیا"))
print("py" in "python")                          # True — عضویت
```

- برش (slicing) با `s[a:b]` است و اندیس منفی از آخر می‌شمارد (`s[-1]` = آخرین کاراکتر).
- `split`/`join` جفت همیشگی پردازش متن‌اند: اول بشکن، تبدیل کن، بعد با `-` بچسبان.
- در پروژه، هر پاسخ JSON و هر پیام خطا با f-string ساخته می‌شود.

📁 مثال: `examples/03_strings.py`

## فصل ۴ — کنترل جریان

پایتون به‌جای آکولاد از **تورفتگی (indentation)** استفاده می‌کند — همین باعث خوانایی معروفش می‌شود. `elif` کوتاه‌شده‌ی `else if` است و از 3.10 هم `match/case` برای پرش بین حالت‌ها داریم (سوئیچ مدرن با قابلیت pattern matching).

```python
for i in range(5):
    print(i, end=" ")           # 0 1 2 3 4

for k, v in {"a": 1, "b": 2}.items():
    print(k, v)

match role:                      # Python 3.10+
    case "admin":  print("همه مجوزها")
    case "editor": print("مقاله‌ها")
    case _:         print("فقط خواندن")
```

- `range(start, stop, step)` حلقه‌ی عددی است؛ `items()` روی دیکشنری هم کلید هم مقدار می‌دهد.
- `while` برای شرط و `break/continue` برای کنترل دقیق، مثل همه‌ی زبان‌ها موجودند.
- در فصل Auth پروژه، نقش کاربر را با همین ساختارهای شرطی به مجوزها نگاشت می‌کنیم.

📁 مثال: `examples/04_control_flow.py`

## فصل ۵ — توابع

توابع پایتون سه ابرقدرت دارند: مقدار پیش‌فرض پارامتر، جمع‌کردن آرگومان‌های موضعی با `*args` و کلیدواژه‌ای با `**kwargs`، و `lambda` برای توابع یک‌خطی.

```python
def add(a: int, b: int = 0) -> int:
    return a + b

def summarize(*args, **kwargs):
    return sum(args), kwargs

square = lambda x: x * x            # lambda یک‌خطی
print(add(2, 3), add(5))            # 5 5
print(summarize(1, 2, 3, mode="fast"))   # (6, {'mode': 'fast'})
```

- فراخوانی با کلیدواژه خوانایی را بالا می‌برد: `paginate(per_page=25)`.
- `lambda` فقط یک expression می‌گیرد؛ برای منطق پیچیده `def` بنویسید.
- در الگوهای فایل زمینه، handlerها و ruleهای اعتبارسنجی همیشه توابع‌اند — مثلاً هر rule در `15_validation_auth.py` یک lambda داخل یک dict است.

📁 مثال: `examples/05_functions.py`

## فصل ۶ — لیست‌ها و comprehension

لیست پایتون آرایه‌ی انعطاف‌پذیر است، اما چیزی که پایتون را متمایز می‌کند **comprehension** است: حلقه + فیلتر + تبدیل در یک خط. این دقیقاً معادل `map`/`filter` کارکردی است و بیشتر پایتون‌کارها آن را ترجیح می‌دهند.

```python
nums = [5, 3, 8, 1, 9]
doubled = [n * 2 for n in nums]        # ← comprehension
big = [n for n in nums if n > 4]        # با شرط
gen = (n * n for n in range(5))        # generator — تنبل و کم‌حافظه
print(list(map(lambda n: n * 2, nums))) # معامل functional
```

- `sorted`, `sum`, `min`, `max` و متدهای `append/sort` ابزارهای روزمره‌اند.
- **generator** (پرانتز به‌جای براکت) فقط وقتی مقدار می‌گیرد که بخواهید — برای داده‌ی بزرگ عالی است.
- در Repository پروژه، فیلتر و جستجوی لیست مقالات با همین comprehensionها نوشته شده.

📁 مثال: `examples/06_lists.py`

## فصل ۷ — دیکشنری و set

dict پایتون (از 3.7 به بعد مرتب) نقش object در JS را دارد: نگاشت کلید→مقدار با زمان دسترسی O(1). در پروژه، هر رکورد مقاله، هر context درخواست و جدول توکن‌ها یک dict است.

```python
user = {"id": 1, "name": "سارا", "role": "editor"}
print(user["name"], user.get("email", "ندارد"))   # دسترسی امن با get
user["email"] = "s@x.co"                          # افزودن پویا
d = {**user, "active": True}                     # unpack/merge
s = {"a", "b", "a"}                               # set — یکتا
print(s, "a" in s)                                # {'a','b'} True
```

- `user["email"]` اگر نباشد KeyError می‌دهد؛ `user.get("email", "پیش‌فرض")` نه — در کد دفاعی همیشه get.
- `{**a, **b}` دو dict را ادغام می‌کند؛ در Repository پروژه برای افزودن id به داده‌ی ورودی استفاده شده (`{"id": ..., **data}`).
- **set** برای عضویت سریع و یکتاسازی است — در سیستم‌های Cache فایل زمینه نقش دارد.

📁 مثال: `examples/07_dicts.py`

## فصل ۸ — کلاس‌ها: dataclass، property، staticmethod

شی‌گرایی پایتون ساده اما عمیق است. `@dataclass` (از 3.7) boilerplate ساخت کلاس‌های «داده‌محور» را حذف می‌کند: constructor و `__repr__` و `__eq__` را خودکار می‌سازد.

```python
@dataclass
class Article:
    title: str
    views: int = 0
    tags: list[str] = field(default_factory=list)   # پیش‌فرض mutable امن

    @property
    def summary(self) -> str:      # مثل فیلد خوانده می‌شود
        return f"{self.title} ({self.views})"

    @staticmethod
    def compare(a: "Article", b: "Article") -> int:   # بدون self
        return b.views - a.views
```

- اولین پارامتر هر متد `self` است — پایتون ارسال نمونه را صریح کرده است.
- `@property` فیلد محاسبه‌شده می‌سازد؛ `@staticmethod` متد بدون نمونه.
- `field(default_factory=list)` چون مقدار پیش‌فرض mutable (مثل لیست) نباید بین نمونه‌ها مشترک شود — دام کلاسیک!
- در پروژه، `Request` دقیقاً یک `@dataclass` است.

📁 مثال: `examples/08_classes.py`

## فصل ۹ — وراثت و ABC (interface پایتون)

پایتون کلمه‌ی `interface` ندارد؛ در عوض ماژول `abc` (Abstract Base Class) قرارداد می‌سازد: کلاسی که متد abstract دارد، نمونه‌شدنی نیست تا زیرکلاس همه‌ی متدها را پیاده کند. این دقیقاً همان چیزی است که **Repository System (#128)** فایل زمینه لازم دارد: قرارداد لایه داده، مستقل از پیاده‌سازی.

```python
class Repository(ABC):                 # Abstract = interface
    @abstractmethod
    def find(self, id: int) -> dict | None: ...
    @abstractmethod
    def create(self, data: dict) -> dict: ...

class InMemoryRepo(Repository):        # پیاده‌سازی با حافظه
    ...

repo = InMemoryRepo()
print(isinstance(repo, Repository))    # True
```

- `class Child(Parent)` وراثت است و `super()` به والد دسترسی می‌دهد.
- `dict | None` یونیون تایپ مدرن (3.10+) به‌جای `Optional[dict]`.
- این مثال جدی است: در پروژه، `InMemoryRepo` همین کلاس را کامل می‌کند و اگر فردا دیتابیس واقعی بیاید، فقط یک زیرکلاس جدید می‌نویسید — بدون دست زدن به بقیه کد.

📁 مثال: `examples/09_inheritance.py`

## فصل ۱۰ — Exception hierarchy

خطا در پایتون کلاس است: `raise` پرتاب می‌کند، `try/except/finally` می‌گیرد. ساختار درختی exceptionها یعنی می‌توانید یک خطای عمومی برای کل اپلیکیشن تعریف کنید و زیرکلاس‌های تخصصی برای Validation و NotFound — پایه‌ی **Exception Handler (#15)** و **Error Handler (#16)** فایل زمینه.

```python
class AppError(Exception):
    def __init__(self, message: str, status: int = 500):
        super().__init__(message)
        self.status = status

class ValidationError(AppError):       # زیرکلاس با status=422
    ...

try:
    print(find_article(0))
except AppError as e:                  # هر دو کلاس را می‌گیرد
    print("خطا:", e.status, e)
finally:
    pass                               # همیشه اجرا می‌شود
```

- ترتیب exceptها مهم است: خاص قبل از عمومی.
- در پروژه، متد `handle()` کل اپلیکیشن یک try/except بزرگ است که `AppError` را به status HTTP و خطاهای ناشناخته را به 500 تبدیل می‌کند.

📁 مثال: `examples/10_exceptions.py`

## فصل ۱۱ — Decorator: پایه‌ی Middleware پایتون

**Decorator** تابعی است که تابع دیگری می‌گیرد و نسخه‌ی تقویت‌شده برمی‌گرداند — با سینتکس `@نام`. این مهم‌ترین ابزار پایتون برای الگوهای فایل زمینه است: Middleware (#5)، route guard، caching و rate limiting در پایتون واقعی همگی decorator هستند (مثل `@app.get` در Flask!).

```python
def auth_required(func):
    @functools.wraps(func)             # نام و docstring را حفظ می‌کند
    def wrapper(user, *args, **kwargs):
        if user.get("token") is None:
            return "⛔ 401: ورود لازم است"
        return func(user, *args, **kwargs)
    return wrapper

@timer
@auth_required                         # ترتیب: اول auth، بعد timer
def dashboard(user):
    return f"✅ خوش آمدی {user['name']}"
```

- decorator با آرگومان یک «کارخانه‌ی decorator» است: `@repeat(3)` سه لایه تابع تو در تو — الگوی `rateLimiter(max=10)` همین است.
- `functools.wraps` را فراموش نکنید وگرنه نام و docstring تابع اصلی گم می‌شود.
- در پروژه، زنجیره‌ی middleware (logger → auth → role guard) دقیقاً با همین تکنیک wrapper ساخته می‌شود.

📁 مثال: `examples/11_decorators.py`

## فصل ۱۲ — الگوهای فایل زمینه در Python

در این فصل شش سیستم کلیدی فایل زمینه را با Python خالص پیاده می‌کنیم (نسخه‌ی ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `12_router.py` | Routing System | 1 |
| `13_container.py` | Service Container + DI | 7, 8 |
| `14_middleware.py` | Middleware System | 5 |
| `15_validation_auth.py` | Validation + Auth/Role/Gate/Policy | 134, 21–38 |
| `16_repository.py` | Repository + Soft Delete + Pagination | 128, 147, 138 |
| `17_events_queue.py` | Event Dispatcher + Observer + Queue/Job/Retry | 12, 13, 169–175 |

**Routing (#1)** در `12_router.py` با regex ساخته می‌شود: الگوی `/users/{id}` به regex `^/users/([^/]+)/?$` کامپایل و در dispatch، گروه‌های گرفته‌شده به‌عنوان kwargs به handler می‌روند — همان کاری که Flask/FastAPI می‌کنند. مسیر ناشناخته 404 برمی‌گرداند.

**Container/DI (#7/#8)** در `13_container.py`: جدولی از factoryها که `resolve` خودِ container را به هر factory پاس می‌دهد؛ `bind` هر بار نمونه‌ی جدید و `singleton` فقط یک بار می‌سازد. تزریق وابستگی از constructor انجام می‌شود: `UserService(repo)`.

**Middleware (#5)** در `14_middleware.py` به سبک onion پیاده می‌شود: هر middleware قبل و بعد از `next()` کار می‌کند؛ logger بعد از اجرا وضعیت را چاپ می‌کند و auth قبل از اجرا جلوی مسیر را می‌گیرد. `role_guard("admin", "editor")` نمونه‌ی middleware کارخانه‌ای است (Role #35).

**Validation (#134) + Auth (#21–#38)** در `15_validation_auth.py`: ruleها dictی از lambdaهاست (`required`/`email`/`min`) و خطاها در «errors bag» جمع می‌شوند؛ رمز با `salt + sha256` هش می‌شود، توکن تصادفی برای session صادر می‌شود (Session-Token #26) و `gate`/`policy` مجوزها را چک می‌کنند (Permission #36, Policy #37).

**Repository (#128)** در `16_repository.py`: قرارداد ABC با `create/find/all/update/delete`، به‌علاوه‌ی فیلتر، مرتب‌سازی، صفحه‌بندی (Pagination #138) و **Soft Delete (#147)** — حذف یعنی رفتن به `_trashed`، نه پاک شدن رکورد.

**Event/Queue (#12/#13/#169)** در `17_events_queue.py`: EventBus با wildcard (`article.*`) و audit log، به‌علاوه‌ی صف با worker و **Retry (#174)**: job شکست‌خورده تا ۳ بار به صف برمی‌گردد و بعد به failed می‌رود.

هر فایل یک سیستم کاملِ کوچک است با کامنت‌های فارسی؛ آن‌ها را اجرا کنید و خروجی را ببینید.

📁 `examples/12_router.py` … `examples/17_events_queue.py`

## فصل ۱۳ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/minifw.py` (تک‌فایل، فقط stdlib) قرار دارد و همه‌ی این الگوها را در یک CMS کوچک جمع می‌کند:

- **Routing System** — GET/POST/PUT/PATCH/DELETE + پارامتر مسیر (`/articles/{id}`) + 404 خودکار
- **Request/Response** — `@dataclass Request` و `Response` با helper `json()`
- **Middleware Pipeline** — زنجیره‌ی onion: logger → auth → staff_guard
- **Service Container + DI** — bind/singleton/resolve
- **Event Dispatcher** — wildcard + audit؛ رویدادهای `article.created/published/deleted`
- **Validation System** — rules با errors bag و پاسخ 422
- **In-Memory Repository** — فیلتر/جستجو/مرتب‌سازی/صفحه‌بندی/Soft Delete
- **Auth System** — register/login با هش sha256+salt، توکن در هدر `x-auth-token`
- **Role/Permission/Policy** — gate و policy نویسنده (editor فقط مقاله‌ی خودش)
- **CMS** — Article (draft/publish/views) + Comment (pending/moderate) + Like + Dashboard ادمین
- **Queue System** — job با retry تا ۳ بار و آمار ok/failed

چند مسیر نمونه:

| متد | مسیر | توضیح |
|------|------|--------|
| POST | `/register` | ثبت‌نام + اعتبارسنجی + job ایمیل در صف |
| POST | `/login` | ورود، خروجی token |
| POST | `/articles` | ساخت draft (نیاز به login + مجوز) |
| POST | `/articles/{id}/publish` | انتشار (policy: نویسنده یا admin) |
| PATCH | `/comments/{id}/moderate` | تأیید/رد دیدگاه (فقط admin/editor) |
| GET | `/admin/dashboard` | آمار، فقط نقش staff |

طرز اجرا: `python3 project/minifw.py` — دموی end-to-end همه‌ی statusهای 200/401/403/404/422 را اجرا و در `demo-output.txt` ذخیره می‌کند.

📄 مستندات کامل معماری، جدول مسیرها و فهرست سیستم‌ها در `project/README.md`.

---

## تمرین‌های پایانی

1. یک middleware بنویسید که اگر هدر `x-api-key` وجود نداشت، پاسخ 401 برگرداند (الگوی `mw_auth` در پروژه را ببینید).
2. متد `PUT /articles/{id}` به minifw اضافه کنید؛ policy «فقط نویسنده یا admin» را رعایت کنید (تابع `policy_update` از قبل هست — استفاده کنید).
3. یک decorator بنویسید که هر تابع را rate-limit کند: بیش از ۵ فراخوانی در ۱۰ ثانیه → خطای 429 (از الگوی decorator-factory در `11_decorators.py`).
4. به Repository یک صفحه‌بندی cursor ساده اضافه کنید که به‌جای شماره صفحه، از `after_id` استفاده کند (Pagination #138).
5. یک رویداد به EventBus اضافه کنید که هنگام انتشار مقاله، یک job «اشتراک‌گذاری» به صف اضافه کند (الگوی `_h_register` را ببینید که همین کار را برای ایمیل خوش‌آمد انجام می‌دهد).

> 💡 پاسخ تمرین ۱ و ۲ عملاً در کد پروژه وجود دارد؛ تمرین ۳ تا ۵ را خودتان انجام دهید و با اجرای پروژه مقایسه کنید.

## قدم بعدی

حالا که همه‌ی درس‌ها را گذراندید، وارد `project/` شوید: `project/README.md` معماری کامل MiniFW-Python را توضیح می‌دهد — از Container تا Policy. کد را بخوانید (کامنت‌های فارسی رهنما هستند)، دمو را اجرا کنید و بعد تمرین‌ها را روی همان پروژه پیاده کنید. اگر خواستید همین نقشه را با زبان دیگری بروید، بسته‌های خواهری در همین مجموعه دقیقاً همین سیستم‌ها را با ابزارهای آن زبان‌ها می‌سازند. موفق باشید! 🚀
