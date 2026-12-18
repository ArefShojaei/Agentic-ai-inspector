# 🔵 آموزش کامل C++ — از صفر تا معماری سیستم‌ها

> این بسته، زبان C++ را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در هر فصل، الگوهای فایل زمینه (Router، Middleware، Container، Repository، Event Bus و...) را با مثال واقعی پیاده می‌کند و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Database-like, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب کامپایل و اجرا کنید:**

```bash
g++ -std=c++17 -Wall -Wextra -o /tmp/ex_01 examples/01_hello.cpp && /tmp/ex_01
g++ -std=c++17 -Wall -Wextra -o /tmp/ex_02 examples/02_variables.cpp && /tmp/ex_02
# ... تا آخر
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `make -C project run` اجرا کنید.

> این بسته با **C++17** نوشته شده و فقط از **کتابخانه استاندارد (STL)** استفاده می‌کند — بدون هیچ وابستگی خارجی (مثل Boost). کامپایلر پیشنهادی: `g++` نسخه ۹ به بالا (این بسته با g++ 14 تست شده است).

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: hello و iostream | `01` |
| ۲ | متغیرها، انواع داده و auto | `02` |
| ۳ | رشته‌ها و std::string | `03` |
| ۴ | عملگرها | `04` |
| ۵ | شرط‌ها، حلقه‌ها و range-based for | `05` |
| ۶ | آرایه‌ها و std::vector | `06` |
| ۷ | References و Pointers | `07` |
| ۸ | توابع: overload و مقدار پیش‌فرض | `08` |
| ۹ | کلاس‌ها، سازنده/مخرب و RAII | `09` |
| ۱۰ | Copy/Move Semantics و قانون پنج | `10` |
| ۱۱ | وراثت، virtual و Polymorphism | `11` |
| ۱۲ | کلاس مجرد و Interface | `12` |
| ۱۳ | Operator Overloading | `13` |
| ۱۴ | Template ها (Generic Programming) | `14` |
| ۱۵ | STL: کانتینرها و الگوریتم‌ها | `15` |
| ۱۶ | Lambda و std::function | `16` |
| ۱۷ | Exceptions و مدیریت خطا | `17` |
| ۱۸ | Smart Pointers (unique_ptr / shared_ptr) | `18` |
| ۱۹ | std::optional و std::variant | `19` |
| ۲۰ | الگوهای فایل زمینه در C++ | `20` تا `26` |
| ۲۱ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

C++ زبانی **کامپایل‌شده و با تایپ ایستا (statically-typed)** است: کد اول به فایل اجرایی تبدیل می‌شود، بعد اجرا می‌شود. هر برنامه از تابع `main` شروع می‌شود و برای چاپ از کتابخانه `<iostream>` استفاده می‌کنیم.

```cpp
#include <iostream>

int main() {
    std::cout << "سلام دنیا!" << std::endl;   // چاپ
    return 0;
}
```

- `std::cout` جریان خروجی استاندارد است؛ با `<<` چند مقدار را پشت سرهم می‌چسبانیم.
- `std::endl` رفت به خط + flush؛ `"\n"` ارزان‌تر است.
- کامپایل: `g++ -std=c++17 -Wall -Wextra -o app file.cpp` — پرچم‌های `-Wall -Wextra` را همیشه روشن نگه دارید.

📁 مثال: `examples/01_hello.cpp`

## فصل ۲ — متغیرها، انواع داده و auto

هر متغیر در C++ یک **نوع مشخص** دارد که در زمان کامپایل معلوم است:

```cpp
int age = 25;              // عدد صحیح
double price = 19.99;      // عدد اعشاری
bool isActive = true;      // بولین
char grade = 'A';          // یک کاراکتر
std::string city = "تهران";
const double PI = 3.14159; // const = غیرقابل تغییر — پیش‌فرض شما

auto count = 10;           // auto: کامپایلر نوع را از مقدار حد می‌زند
```

- `const` را پیش‌فرض کنید؛ فقط وقتی تغییر لازم است، آن را نگذارید.
- `auto` (C++11) کد را تمیز می‌کند اما نوع را «مخفی» نمی‌کند — همیشه یک نوع مشخص دارد.
- تبدیل نوع مدرن با `static_cast<double>(x)` انجام می‌شود، نه cast سبک C.

📁 مثال: `examples/02_variables.cpp`

## فصل ۳ — رشته‌ها

`std::string` یک کلاس مدرن است که خودش حافظه را مدیریت می‌کند — هرگز با آرایه‌های خام `char` کار نکنید:

```cpp
std::string s = "سلام دنیا";
s.size();                  // طول به بایت (UTF-8: حرف فارسی ۲ بایت)
s + " — افزودنی";           // اتصال
s.substr(0, 5);            // برش
s.find("دنیا");             // جستجو — npos یعنی پیدا نشد
std::stoi("42");            // رشته → عدد
std::to_string(2024);       // عدد → رشته
```

📁 مثال: `examples/03_strings.cpp`

## فصل ۴ — عملگرها

عملگرهای ریاضی (`+ - * / %`)، مقایسه‌ای (`== != < > <= >=`)، منطقی (`&& || !`) و بیتی (`& | ^ << >>`). دو نکته‌ی مهم:

```cpp
int a = 10, b = 3;
a / b;        // 3 — تقسیم «صحیح»! برای اعشار: static_cast<double>(a) / b
double d = a / b;   // 3.0 — خطای رایج: تقسیم قبل از تبدیل انجام شد
int max = (a > b) ? a : b;   // عملگر سه‌تایی
```

📁 مثال: `examples/04_operators.cpp`

## فصل ۵ — شرط‌ها و حلقه‌ها

```cpp
if (score >= 70) { /* خوب */ } else { /* تلاش بیشتر */ }

for (int i = 1; i <= 5; ++i) { /* ... */ }   // حلقه کلاسیک

// range-based for (C++11) — خواناترین راه پیمایش
for (const auto& fruit : fruits) { /* بدون کپی */ }

while (n > 0) { --n; }
switch (day) { case 5: case 6: /* ... */ break; default: break; }
```

- `break` را در `switch` فراموش نکنید.
- در range-based for از `const auto&` استفاده کنید تا کپی گرفته نشود.

📁 مثال: `examples/05_conditionals_loops.cpp`

## فصل ۶ — آرایه‌ها و vector

آرایه خام اندازه ثابت دارد؛ `std::vector` آرایه پویاست و پرکاربردترین کانتینر C++ است:

```cpp
int scores[5] = {90, 85, 70, 60, 100};   // آرایه خام

std::vector<int> nums;       // پویا
nums.push_back(10);          // افزودن به انتها
nums.at(1);                  // با بررسی محدوده (exception می‌دهد)
nums[1] = 99;                // بدون بررسی — خودتان مواظب باشید
nums.pop_back();             // حذف از انتها
nums.insert(nums.begin() + 2, 3);   // درج در وسط
std::vector<std::vector<int>> matrix{{1,2},{3,4}};  // دو بعدی
```

📁 مثال: `examples/06_arrays_vector.cpp`

## فصل ۷ — References و Pointers

مهم‌ترین تفاوت با زبان‌های مدیریت‌شده:

```cpp
int a = 10;
int& ref = a;    // reference: نام مستعار — همیشه به a گره خورده
int* p = &a;     // pointer: آدرس a را نگه می‌دارد
*p = 50;         // dereference با *
```

- **reference** «همیشه چیز مشخصی است» و نمی‌تواند تهی باشد.
- **pointer** می‌تواند `nullptr` باشد؛ برای «شاید وجود دارد».
- `const T&` به‌عنوان پارامتر = ارزان‌ترین و امن‌ترین ورودی.

```cpp
void addTen(int& x) { x += 10; }     // تغییر روی اصل
void log(const std::string& s) { /* فقط خواندن، بدون کپی */ }
```

📁 مثال: `examples/07_references_pointers.cpp`

## فصل ۸ — توابع

C++ **overload** (توابع هم‌نام با امضای متفاوت) و **مقدار پیش‌فرض** دارد:

```cpp
int power(int base);               // مربع
int power(int base, int exp);      // توان — overload
double power(double base, int exp);

std::string greet(const std::string& name,
                  const std::string& prefix = "آقای/خانم");  // پیش‌فرض
```

- کامپایلر با توجه به نوع و تعداد آرگومان‌ها، overload درست را انتخاب می‌کند.
- مقدار پیش‌فرض فقط در **اعلان** نوشته می‌شود و از راست به چپ.
- پارامتر خروجی با reference (`void divmod(int a, int b, int& q, int& r)`) مکمل بازگشت چند مقداری است.

📁 مثال: `examples/08_functions.cpp`

## فصل ۹ — کلاس‌ها، سازنده/مخرب و RAII (مفصل)

**RAII (Resource Acquisition Is Initialization)** مهم‌ترین ایده‌ی C++ است: منابع (حافظه، فایل، قفل) در **سازنده** گرفته و در **مخرب** آزاد می‌شوند؛ چون مخرب خودکار اجرا می‌شود، هیچ منبعی فراموش نمی‌شود — حتی هنگام exception. به همین دلیل C++ به `finally` نیاز ندارد.

```cpp
class Logger {
    std::string name;
public:
    explicit Logger(const std::string& n) : name(n) {  // سازنده + initializer list
        std::cout << "[" << name << "] باز شد\n";
    }
    ~Logger() {                                        // مخرب — خودکار صدا زده می‌شود
        std::cout << "[" << name << "] بسته شد\n";
    }
};

void demo() {
    Logger log("app");   // منبع گرفته شد
}                        // ← اینجا مخرب خودکار اجرا می‌شود
```

- `explicit` از تبدیل ضمنی ناخواسته جلوگیری می‌کند.
- member initializer list (`: name(n)`) روش استاندارد مقداردهی است.
- `private`/`protected`/`public` = کپسوله‌سازی.

📁 مثال: `examples/09_classes_raii.cpp`

## فصل ۱۰ — Copy/Move Semantics و قانون پنج

دو نوع «دریافت مقدار» داریم:
- **کپی (copy)**: محتوای شی جداگانه ساخته می‌شود (گران).
- **انتقال (move)**: مالکیت منابع «دزدیده» می‌شود؛ شی مبدأ تهی می‌شود (ارزان، C++11).

هر کلاسی که منبع مدیریت می‌کند باید **قانون پنج** را کامل کند: مخرب، سازنده کپی، انتساب کپی، سازنده move، انتساب move. اگر منبعی مدیریت نمی‌کنید، **قانون صفر**: هیچ‌کدام را ننویسید.

```cpp
Buffer(const Buffer& other);      // (۲) کپی عمیق
Buffer(Buffer&& other) noexcept;  // (۴) move: دزدیدن + تهی‌کردن مبدأ
Buffer b2 = std::move(b1);         // std::move فقط «اجازه move» می‌دهد
```

📁 مثال: `examples/10_copy_move.cpp`

## فصل ۱۱ — وراثت و Polymorphism

```cpp
class User {
public:
    virtual ~User() = default;              // مخرب virtual الزامی!
    virtual std::string role() const { return "کاربر"; }
};

class Writer : public User {
public:
    std::string role() const override { return "نویسنده"; }  // override
};

std::vector<std::unique_ptr<User>> users;
users.push_back(std::make_unique<Writer>("سارا"));
users[0]->role();   // → «نویسنده» — متد کلاس واقعی اجرا می‌شود (vtable)
```

- `virtual` = انتخاب متد در زمان اجرا (dynamic dispatch).
- `override` = قول به کامپایلر که واقعاً یک متد virtual را بازنویسی می‌کنید.
- مخرب کلاس پایه **باید virtual باشد** وگرنه حافظه نشت می‌کند.

📁 مثال: `examples/11_inheritance_polymorphism.cpp`

## فصل ۱۲ — کلاس مجرد و Interface

تابع «مجرد خالص» با `= 0` تعریف می‌شود؛ کلاسی که آن را داشته باشد مجرد است و نمونه نمی‌سازد. یک interface = کلاسی که فقط توابع مجرد خالص دارد:

```cpp
class Notifier {                       // interface
public:
    virtual ~Notifier() = default;
    virtual void send(const std::string& to, const std::string& msg) = 0;
};

class Shape {                          // مجرد: متد مجرد + متد پیاده‌شده
public:
    virtual double area() const = 0;
    void report() const { std::cout << area() << "\n"; }  // Template Method
};
```

📁 مثال: `examples/12_abstract_interface.cpp`

## فصل ۱۳ — Operator Overloading

می‌توانید برای کلاس‌های خودتان معنای `+`، `==`، `<<` و... تعریف کنید:

```cpp
class Money {
public:
    Money operator+(const Money& rhs) const;
    bool operator==(const Money& rhs) const;
    Money& operator+=(const Money& rhs);
    friend std::ostream& operator<<(std::ostream& os, const Money& m);
};
Money total = price + shipping;    // مثل انواع داخلی!
```

📁 مثال: `examples/13_operator_overloading.cpp`

## فصل ۱۴ — Template ها (Generic)

`template` تایپ را پارامتر می‌کند — یک بار بنویسید، با هر نوعی کار کند. کل STL روی همین بنا شده است:

```cpp
template <typename T>
T maxValue(const T& a, const T& b) { return a > b ? a : b; }

template <typename T, size_t Capacity = 100>
class Stack { /* ... */ };          // کلاس template با پارامتر پیش‌فرض

Stack<int, 10> nums;                // instantiation در زمان کامپایل
```

📁 مثال: `examples/14_templates.cpp`

## فصل ۱۵ — STL: کانتینرها و الگوریتم‌ها

STL سه بخش دارد: **کانتینر** (`vector`, `map`, `set`)، **الگوریتم** (`sort`, `find`, `count_if`) و **iterator**. با ترکیبشان بیشتر کارها بدون حلقه دستی حل می‌شود:

```cpp
std::sort(v.begin(), v.end(), std::greater<int>());    // مرتب‌سازی نزولی
auto it = std::find(nums.begin(), nums.end(), 19);     // جستجو
int total = std::accumulate(v.begin(), v.end(), 0);     // تجمیع
std::transform(in.begin(), in.end(), back_inserter(out),
               [](int n) { return n * 2; });            // تبدیل
v.erase(std::remove_if(v.begin(), v.end(), pred), v.end());  // erase-remove

std::map<std::string, int> ages;
for (const auto& [name, age] : ages) { /* C++17 structured bindings */ }
```

📁 مثال: `examples/15_stl_algorithms.cpp`

## فصل ۱۶ — Lambda و std::function

lambda تابع بی‌نام درجاست: `[capture](params) { body }`. `std::function` هر تابع/lambda با امضای مشخص را نگه می‌دارد — پایه‌ی callback و middleware:

```cpp
int factor = 3;
auto times = [factor](int x) { return x * factor; };   // capture by value

std::function<int(int)> op = [](int x) { return x + 1; };
op = [](int x) { return x * x; };    // تعویض در زمان اجرا

std::map<std::string, std::function<int(int,int)>> ops{   // جدول dispatch
    {"+", [](int a, int b) { return a + b; }},
};
```

- `[=]` همه را کپی، `[&]` همه را با مرجع می‌گیرد.
- lambda + closure = کارخانه‌ی تابع (مثل `makeMultiplier`).

📁 مثال: `examples/16_lambda_function.cpp`

## فصل ۱۷ — Exceptions

```cpp
class AppError : public std::runtime_error { /* ... */ };   // سلسله‌مراتب خطا
class ValidationError : public AppError { /* ... */ };

try {
    validateAge(-5);
} catch (const ValidationError& e) {     // از خاص به عمومی بگیرید
    std::cout << e.what() << "\n";
} catch (const std::exception& e) {     // همیشه با const&
    std::cout << e.what() << "\n";
}
```

- حین unwind شدن پشته، **مخرب‌های شیءهای محلی اجرا می‌شوند** — RAII از خطاها هم جان سالم به در می‌برد.
- برای «مقدار احتمالاً موجود» به‌جای exception از `std::optional` استفاده کنید (فصل ۱۹).

📁 مثال: `examples/17_exceptions.cpp`

## فصل ۱۸ — Smart Pointers

در C++ مدرن `new/delete` دستی ممنوع است؛ مالکیت را به smart pointer بدهید (که همان RAII روی pointer است):

```cpp
auto conn = std::make_unique<Connection>("db");   // مالک انحصاری — پیش‌فرض شما
auto shared = std::make_shared<Connection>();     // مالکیت اشتراکی با شمارنده
std::weak_ptr<Connection> observer = shared;      // مشاهده بدون مالکیت

std::vector<std::unique_ptr<User>> users;          // پرکاربردترین الگوی polymorphism
```

- `unique_ptr` کپی نمی‌شود؛ فقط با `std::move` جابه‌جا می‌شود (سربار صفر).
- `shared_ptr` ارزان نیست؛ فقط وقتی واقعاً مالکیت اشتراکی دارید.
- `weak_ptr` چرخه‌های مرجع را می‌شکند.

📁 مثال: `examples/18_smart_pointers.cpp`

## فصل ۱۹ — std::optional و std::variant (C++17)

```cpp
std::optional<std::string> findUser(const std::string& name);
if (auto email = findUser("سارا")) use(*email);     // مقدار موجود
findUser("هیچ‌کس").value_or("-");                    // یا پیش‌فرض

std::variant<Success, Failure> result = parse(input);  // مثل Result<T,E>
std::visit([](const auto& r) { /* dispatch روی نوع فعلی */ }, result);
```

- `optional` جایگزین بهتر «null pointer + کد خطا» است.
- `variant` union امن است و همیشه می‌داند کدام نوع در آن است.

📁 مثال: `examples/19_optional_variant.cpp`

## فصل ۲۰ — الگوهای فایل زمینه در C++

در این فصل، هفت سیستم کلیدی فایل زمینه را با C++ خالص پیاده می‌کنیم (نسخه ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `20_router.cpp` | Routing System | 1 |
| `21_container_di.cpp` | Service Container + DI | 7, 8 |
| `22_middleware.cpp` | Middleware System | 5 |
| `23_validation.cpp` | Data Validation | 134 |
| `24_auth_roles.cpp` | Authentication + Role/Permission | 21, 35, 36 |
| `25_repository.cpp` | Repository System | 128 |
| `26_eventbus_queue.cpp` | Event Bus + Queue + Retry | 11-13, 169, 170, 174 |

نکته‌ی کلیدی این فصل: این الگوها در C++ با ترکیب **`std::function`** (برای handler/middleware/listener)، **کلاس مجرد + `unique_ptr`** (برای Repository و Controller)، **`map`/`vector`** (برای جدول dispatch) و **RAII** (برای Logger و منابع) ساخته می‌شوند. هر فایل یک سیستم کاملِ کوچک است با کامنت فارسی؛ اجرا کنید و خروجی را ببینید.

## فصل ۲۱ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/` قرار دارد و یک **CMS کوچک چند-فایلی** است:

- **Routing System** — GET/POST/PUT/PATCH/DELETE + پارامتر مسیر (`/articles/{id}`) + 404
- **Request/Response** — مدل HTTP با status/body
- **Middleware Pipeline** — logging / auth / rate-limit روی همه یا بخشی از مسیرها
- **RAII Logger** — لاگر scope-محور با سرریز به audit trail
- **Service Container** — ثبت singleton ها و resolve وابستگی‌ها
- **Validation** — قواعد required/min/email + errors bag → 422
- **Auth + Token** — register/login با session-token → 401
- **Role/Permission/Policy** — enum class Role، مجوز نویسنده برای ویرایش → 403
- **Repository مجرد** — interface + پیاده‌سازی In-Memory (بدون دیتابیس) + SoftDelete
- **CMS** — Article/Comment/Like/Moderation + Slug + Pagination + Dashboard
- **Queue با Retry** — job های deferred با تلاش مجدد و dead-letter

📄 مستندات کامل معماری، اجرا و تست در `project/README.md`. خروجی دمو در `project/demo-output.txt`.

---

## تمرین‌های پایانی

1. یک middleware بنویسید که هدر `X-Api-Key` را چک کند و بدون آن 401 برگرداند (فصل ۲۲ را گسترش دهید).
2. متد `PATCH /articles/{id}` را به Router مثال ۲۰ اضافه کنید که فقط `published` را toggle کند.
3. در پروژه `minifw` یک رویداد `article.published` اضافه کنید که یک job «اطلاع‌رسانی» به صف بفرستد.
4. RateLimiter ساده بنویسید: بیش از ۵ درخواست در ۱۰ ثانیه از یک IP = 429 (راهنمایی: `map` + timestamp).
5. یک `FileArticleRepository` بنویسید که مقالات را در `std::map` روی دیسک (فایل متنی) ذخیره کند و جای `InMemory` بگذارید — به‌واسطه interface نباید چیزی جز یک خط عوض شود.

> 💡 پاسخ تمرین ۳ عملاً در کد پروژه وجود دارد (events و queue را ببینید)؛ تمرین‌های ۱، ۲، ۴ و ۵ را خودتان انجام دهید.

موفق باشید! 🚀
