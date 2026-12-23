# آموزش جامع ++C مدرن (C++17 / C++20)

> این آموزش برای کسی نوشته شده که حداقل یک زبان برنامه‌نویسی دیگر (C، Java، Python و…) را بلد است و می‌خواهد **++C مدرن** را جدی یاد بگیرد. تمرکز روی C++17 و C++20 است؛ یعنی همان چیزی که امروز در صنعت (گیم‌سازی، سیستم‌های مالی، موتورهای بازی، HFT، embedded و زیرساخت‌های پایه) استفاده می‌شود.
>
> **راه استفاده:** هر فصل را بخوانید، کدها را کپی یا از پوشهٔ `examples/` اجرا کنید و خروجی را ببینید. بدون اجرای کد، ++C واقعاً یاد گرفته نمی‌شود.
>
> **کامپایل همهٔ exampleهای این آموزش:**
> ```bash
> g++ -Wall -Wextra -std=c++20 file.cpp -o prog
> ```

---

## فهرست فصل‌ها

1. [C++ چیست؟ تاریخچه، استانداردها و ابزار](#فصل-۱)
2. [انواع داده، auto، uniform initialization و constexpr](#فصل-۲)
3. [کنترل جریان، توابع، overload و lambda](#فصل-۳)
4. [Reference در برابر Pointer و RVO/NRVO](#فصل-۴)
5. [کلاس‌ها: سازنده، rule of 0/3/5 و اعضای static](#فصل-۵)
6. [RAII و مدیریت منابع + Smart Pointers](#فصل-۶)
7. [Move Semantics و Perfect Forwarding](#فصل-۷)
8. [وراثت و Polymorphism: vtable و هزینه‌های پنهان](#فصل-۸)
9. [Templates و Concepts (C++20)](#فصل-۹)
10. [STL: Containers، Iterators، Algorithms](#فصل-۱۰)
11. [مدیریت خطا: Exceptions، optional و variant](#فصل-۱۱)
12. [Concurrency و الگوهای طراحی + مقایسهٔ C++ با C/Java/Rust](#فصل-۱۲)

---

<a id="فصل-۱"></a>
## فصل ۱ — C++ چیست؟ ریشه‌ها، استانداردها و زنجیرهٔ ابزار

### ۱.۱ نسبت C++ با C

C++ سال ۱۹۸۵ توسط **Bjarne Stroustrup** به عنوان «C با کلاس» متولد شد. هدفش این بود که نزدیکی به سخت‌افزارِ C حفظ شود ولی ابزارهای سطح‌بالا (کلاس، انتزاع، type safety) اضافه شود. نتیجه امروز یک زبان **multi-paradigm** است: می‌توانید procedural، object-oriented، generic و حتی functional بنویسید — معمولاً در یک برنامه هر چهار سبک با هم دیده می‌شود.

C تقریباً زیرمجموعهٔ C++ نیست! کد C معتبر ممکن است در C++ معتبر نباشد (تبدیل implicit از `void*`، کلمات کلیدی مثل `class` و `new` به عنوان شناسه، …). اما در عمل اکثر کدهای C با تغییرات جزئی با g++ کامپایل می‌شوند و می‌توان مستقیم کتابخانه‌های C را لینک کرد — به همین دلیل ++C زبان «فرامرزی» بین دنیای سیستم و انتزاع است.

تفاوت ذهنی مهم برای آمدگان از C: در C++ تقریباً هرگز `malloc`/`free` یا `new`/`delete` خام نمی‌نویسیم؛ به جای آن RAII و smart pointerها (فصل ۶) داریم. در C++ به جای آرایه و pointer، `std::vector` و `std::string` به صورت «پیش‌فرض» هستند.

### ۱.۲ استانداردها: 98 → 23

| استاندارد | سال | مهم‌ترین افزوده‌ها |
|---|---|---|
| C++98 | 1998 | زبان اولیه: کلاس، templates، STL، exceptions |
| C++03 | 2003 | رفع ایراد؛ `value initialization` |
| C++11 | 2011 | **انقلاب اول**: `auto`، lambda، `move semantics`، smart pointers، `range-for`، threads، `nullptr`، `constexpr` |
| C++14 | 2014 | generic lambda، `auto` در return type، variable templates |
| C++17 | 2017 | `structured bindings`، `std::optional/variant/any`، `string_view`، `if constexpr`، filesystem |
| C++20 | 2020 | **انقلاب دوم**: `concepts`، `ranges`، `coroutines`، `modules*`، `std::format*`، three-way comparison `<=>` |
| C++23 | 2023 | `std::expected`، `std::print`، `std::flat_map`، deducing this |

\* پشتیبانی modules و `std::format` در g++ 13+ کامل است؛ در g++ 14 (که این آموزش با آن تست شده) هر دو موجودند.

قاعدهٔ عملی: **پروژهٔ جدید را با C++20 شروع کنید** (یا C++17 اگر تیم/کتابخانه‌تان هنوز محدود است). از C++11 قدیمی‌تر نوشتن، یعنی چشم‌بسته از ۱۵ سال پیش‌ماندن.

### ۱.۳ نصب و بررسی g++

در لینوکس (Debian/Ubuntu):

```bash
sudo apt install g++ make
g++ --version          # باید 11 یا بالاتر باشد (این آموزش با 14.2 تست شده)
```

### ۱.۴ flagهای مهم کامپایل

```bash
g++ -Wall -Wextra -Wpedantic -std=c++20 file.cpp -o prog
```

- `-std=c++20`: انتخاب استاندارد (بدون آن، g++ حالت پیش‌فرض قدیمی‌تر را می‌گیرد).
- `-Wall -Wextra`: فعال‌سازی هشدارها؛ **همیشه روشن**. نصف باگ‌های ++C را compiler قبل از runtime می‌گیرد.
- `-O2`: بهینه‌سازی برای release (RVO و inlining و…).
- `-g`: اطلاعات debug برای gdb.
- `-fsanitize=address,undefined`: اجرای تست با sanitizers — فوق‌العاده برای گرفتن memory leak و UB.
- `-g3 -O0`: برای debug با gdb (بدون بهینه‌سازی).
- `-c`: فقط کامپایل به object file (`.o`) برای پروژه‌های چندفایلی.

### ۱.۵ Hello World با تحلیل خط‌به‌خط

```cpp
// ch01_hello.cpp
#include <iostream>   // کتابخانهٔ استاندارد ورودی/خروجی

int main() {          // نقطهٔ شروع اجرا؛ برگرداندن int یعنی exit code
    std::cout << "سلام دنیا!\n";   // << عملگر درج به stream
    return 0;         // 0 = موفقیت (اختیاری در main)
}
```

نکات تحلیلی که از C یا Java متفاوت‌اند:

- `std::` یعنی namespace کتابخانهٔ استاندارد. با `using namespace std;` «تمیزکاری» نکنید — در فایل‌های header ممنوع مطلق است (namespace pollution).
- `main` باید `int` برگرداند؛ خروج صفر یعنی موفقیت، غیر صفر یعنی خطا (`$?` در bash).
- کامپایل و اجرا:

```bash
g++ -Wall -Wextra -std=c++20 ch01_hello.cpp -o ch01
./ch01     # خروجی: سلام دنیا!
```

++C یک زبان **compiled** است: کد مستقیم به کد ماشین می‌رود، بدون interpreter و بدون GC. همین دو ویژگی، دلیل حضورش در سیستم‌های real-time و با-performance است — و همین دو، مسئول پیچیدگی‌هایی مثل مدیریت دستی منابع و undefined behavior هستند که در ادامهٔ این آموزش ابزارهای مدرن (RAII، smart pointer، sanitizers) برای مهارشان را می‌بینید.

**مقایسهٔ سریع کامپایل با Java:** در Java کد به bytecode برای JVM کامپایل می‌شود؛ در ++C خروجی کامپایلر یک فایل اجرایی native است. پیامدها: سرعت اجرا بالاتر، ولی خطاهایی مثل dangling pointer در compile time گرفته نمی‌شوند — در عوض type checking و template metaprogramming در compile time بسیار قوی‌تر از Java عمل می‌کنند.

> **تمرین فصل ۱:** برنامه‌ای بنویسید که نام شما را از ورودی بخواند و سلام کند (با `std::getline(std::cin, name)`). سپس با `-Wall -Wextra` کامپایل کنید و هشدارها را ببینید: صفر هشدار یعنی کد تمیز.

---

<a id="فصل-۲"></a>
## فصل ۲ — انواع داده، auto، uniform initialization و constexpr

### ۲.۱ انواع بنیادی

| نوع | اندازه معمول | کاربرد |
|---|---|---|
| `int`, `long long` | ۴/۸ بایت | عدد صحیح (تقریباً همیشه `int` کافی است) |
| `unsigned` | ۴ بایت | بیت‌ها و اندیس‌ها؛ **هرگز برای منفی‌نشدنی‌ها به‌تنهایی استفاده نکنید** (`unsigned - 1` = عدد غول!) |
| `double` | ۸ بایت | اعشار پیش‌فرض؛ `float` فقط برای صرفه‌جویی حافظه |
| `bool` | ۱ بایت | true/false |
| `char` | ۱ بایت | کاراکتر/بایت خام |
| `std::string` | ۳۲ بایت (sso) | متن — **هرگز `char[]` خام ننویسید مگر دلیل جدی داشته باشید** |
| `std::vector<T>` | ۲۴ بایت | آرایهٔ داینامیک — جایگزین `new T[]` |

نکتهٔ مهم برای آمدگان از Java/Python: اندازهٔ انواع در ++C **implementation-defined** است؛ فقط حداقل‌ها تضمین شده. برای کد قابل‌حمل از `int32_t`/`int64_t` از `<cstdint>` استفاده کنید.

### ۲.۲ auto و type deduction

از C++11 به بعد `auto` نوع را از مقدار اولیه استنتاج می‌کند:

```cpp
auto i = 42;              // int
auto d = 3.14;            // double
auto s = std::string{"hi"}; // std::string
const auto& r = v[0];     // reference به عنصر؛ بدون کپی
auto f = [](int x){ return x * 2.0; };  // lambda — بدون auto نمی‌شود نوعش را نوشت!
```

قاعده: `auto` برای initializerهای پیچیده (iterator، lambda، structured binding) عالی است؛ برای `auto i = 0;` بیهوده است. `auto&` و `const auto&` را در loopها فراموش نکنید وگرنه کپی‌های پرهزینه می‌گیرید.

### ۲.۳ Uniform initialization با `{}`

از C++11، brace-initialization («uniform initialization») تقریباً همه‌جا کار می‌کند:

```cpp
int a{5};                       // int
double d{3.14};
int arr[3]{1, 2, 3};
std::vector<int> v{1, 2, 3, 4}; // initializer_list
std::string s{5, 'x'};          // "xxxxx"
struct Point { int x, y; };
Point p{3, 4};                  // aggregate initialization
```

مزیت کلیدی: **narrowing ممنوع**. یعنی کامپایلر تبدیل‌های داده‌از دست‌رفتنی را نمی‌پذیرد:

```cpp
int a = 3.14;   // OK در پرانتز — سکوت و خطر (a == 3)
int b{3.14};    // ERROR کامپایل: narrowing conversion
char c{300};    // ERROR: 300 در char جا نمی‌شود
```

برای آمدگان از C این یعنی یک طبقهٔ کامل از باگ‌های خاموش حذف می‌شود. عادت کنید `{}` را پیش‌فرض بگیرید و `=` را فقط وقتی مجبورید (مثلاً بعضی تایپ‌ها explicit constructor با `=` دارند).

### ۲.۴ const و constexpr

- `const`: مقدار در runtime ثابت است؛ `const int n = f();` مجاز.
- `constexpr`: مقدار در **compile time** قابل‌محاسبه است — در آرایه‌ها، سایزها و template parameterها لازم:

```cpp
const int n = compute();       // OK
constexpr int m = 10 * 10;     // OK — compile-time
constexpr int bad = compute(); // ERROR اگر compute() constexpr نباشد

constexpr int fact(int k) {    // تابع constexpr در compile time قابل اجراست
    return k <= 1 ? 1 : k * fact(k - 1);
}
int arr[fact(5)];              // سایز آرایه در compile time — 120
```

از C++17 `if constexpr` هم داریم (فصل ۹) و از C++20 توابع `constexpr` می‌توانند تقریباً همه چیز (حتی allocate و throw) باشند.

### ۲.۵ عملگرها و نکات ریز

- تقسیم صحیح: `5 / 2 == 2` (همان C). `5.0 / 2 == 2.5`.
- `++i` (pre) مقدار جدید می‌دهد، `i++` (post) کپی می‌سازد — برای iteratorها `++i` را عادت بگیرید.
- مقایسه زنجیره‌ای `a < b < c` در ++C یعنی `(a < b) < c` — یعنی bool با c مقایسه می‌شود! باگ کلاسیک. از C++20: `a < b && b < c` یا `0 < a && a < 10` را بنویسید.
- اعداد literal با جداکننده: `1'000'000` خواناست.
- `<=>` (three-way، C++20): `auto r = a <=> b; if (r < 0) ...`.

> **تمرین فصل ۲:** با `auto` و `{}` یک `std::vector<double>` بسازید، جمع و میانگین را با حلقهٔ range-based حساب کنید. سپس عمداً `int x{3.9};` بنویسید تا خطای narrowing را ببینید.

---

<a id="فصل-۳"></a>
## فصل ۳ — کنترل جریان، توابع، overload و **Lambda**

### ۳.۱ کنترل جریان و range-based for

`if/else/while/for/switch` مثل C هستند. اضافه‌های مدرن:

```cpp
// if با initializer (C++17) — scope متغیر شرط محدود می‌ماند
if (auto it = m.find(key); it != m.end())
    std::cout << it->second << '\n';
else
    std::cout << "پیدا نشد\n";

// range-based for — روی هر container استاندارد
for (const auto& item : vec)     // const& = بدون کپی
    std::cout << item << ' ';

for (auto& item : vec) item *= 2;   // & = تغییر در جای خودش

// structured bindings (C++17)
for (const auto& [key, value] : mymap)
    std::cout << key << " => " << value << '\n';

// switch روی string نمی‌شود؛ اما روی enum class تمیز است (فصل ۸/۹)
```

### ۳.۲ توابع: overload، default argument و pass

++C **function overloading** دارد (برخلاف C):

```cpp
int    area(int w, int h);          // مستطیل
double area(double r);              // دایره
double volume(double r, double h);  // ...

void log(const std::string& msg, int level = 1);  // آرگومان پیش‌فرض
log("hi");          // level=1
log("hi", 3);
```

قواعد: ambiguity → خطای کامپایل؛ default argumentها فقط از آخر لیست؛ در header تعریف می‌شوند نه در .cpp (چون در هر call-site باید دیده شوند).

نحوهٔ پاس‌دادن (تفصیل در فصل ۴): مقدار کوچک/بنیادی by value؛ بزرگ‌ها by `const&`؛ ورودی که می‌خواهیم «پس بگیریم» by move/value.

### ۳.۳ Lambda — مفصل

lambda یک «function object بی‌نام» است. چون توابع آزاد ++C state (وضعیت) نمی‌توانند داشته باشند، lambda دقیقاً همان چیزی است که closure در Python/JS می‌سازد — ولی **inline و قابل‌بهینه‌سازی توسط کامپایلر** (معمولاً zero-cost).

ساختار کامل:

```cpp
[ /* capture */ ] ( /* params */ ) -> /* return */ { /* body */ }
```

مثال پله‌پله:

```cpp
auto add = [](int a, int b) { return a + b; };        // ساده
std::cout << add(2, 3);                                // 5

int base = 10;
auto addBase = [base](int x) { return x + base; };    // capture by value (کپی)
auto addRef  = [&base](int x) { base += 1; return x + base; }; // by reference

auto all     = [=](int x) { /* همهٔ متغیرهای محیط by value */ };
auto allRef  = [&](int x) { /* همه by reference */ };

[&](){ /* ... */ }();                                 // IIFE — بلافاصله اجرا
```

**قواعد طلایی capture:**
1. `[=]` و `[&]` جمعی نگیرید مگر lambda دو خطی باشد؛ به‌تنهایی بگیرید (`[base, &count]`) تا dangling نشود.
2. هرگز `[&]` را از تابع return نکنید — reference به متغیرهای مرده (dangling)!
3. `mutable` اجازهٔ تغییر کپی‌شدهٔ by-value می‌دهد: `[n]() mutable { ++n; }`.
4. برای اشیای بزرگ غیرکپی‌پذیر (مثل `std::unique_ptr`) از init-capture (C++14) استفاده کنید: `[p = std::move(ptr)]`.

کاربرد واقعی: predicate برای الگوریتم‌های STL:

```cpp
std::sort(v.begin(), v.end(),
          [](const Student& a, const Student& b){ return a.gpa > b.gpa; });

auto it = std::find_if(v.begin(), v.end(),
                       [](int x){ return x % 3 == 0; });
```

از C++14 پارامترهای lambda می‌توانند `auto` باشند (generic lambda) و از C++20 lambdaهای **template**دار می‌شوند:

```cpp
auto twice = []<typename T>(std::vector<T>& v){ for (auto& e : v) e *= 2; };
```

همچنین در C++23، `static operator()` داریم که فراخوانی lambda بدون capture ارزان‌تر می‌شود. یک نکتهٔ مهم: هر lambda یک **نوع یکتا** دارد؛ برای ذخیره در متغیر عضو یا پارامتر تابع از `std::function` (کمی سنگین) یا template (صفر هزینه) استفاده کنید — تفاوت این دو در فصل ۹ روشن می‌شود.

> **تمرین فصل ۳:** یک vector از int بسازید و با `std::count_if` + lambda بشمارید چندتای آن‌ها زوج‌اند. سپس یک lambda بنویسید که مجموع تجمعی را در خودش نگه دارد (state با `mutable`).

---

<a id="فصل-۴"></a>
## فصل ۴ — Reference در برابر Pointer و RVO/NRVO

### ۴.۱ Reference چیست؟

Reference یک **اسم مستعار** (alias) برای یک شیء موجود است — نه pointer پنهان، بلکه از دید semantic «همان شیء» است:

```cpp
int x = 10;
int& r = x;      // r از این به بعد همان x است
r = 20;          // x حالا 20 است
```

سه قاعدهٔ سفت:
1. Reference باید **موقع تعریف initialize شود** و بعداً نمی‌شود به شیء دیگری «باز-متصل» شد.
2. `const T&` به موقت (temporary) هم وصل می‌شود و عمر موقت را تمدید می‌کند: `const std::string& s = getName();` مجاز.
3. reference خودش pointer نیست — `&r` آدرسِ x را می‌دهد. سِمَنتِکِ «آدرس» وجود ندارد.

### ۴.۲ جدول مقایسه

| ویژگی | Pointer `T*` | Reference `T&` |
|---|---|---|
| می‌تواند null باشد | بله | خیر (به‌طور مفهومی) |
| Re-assign (اشاره به شیء دیگر) | بله | خیر |
| Arithmetic | بله (`p+1`) | خیر |
| نیاز به dereference `*p` | بله | خیر — مثل متغیر معمولی |
| برای «خروجی تابع» | کمتر idiomatic | انتخاب اول |
| API‌های سطح پایین/optional | بله | از `T*` یا optional-ref استفاده کنید |

قاعدهٔ مدرن: **هر جا «باید شیءای وجود داشته باشد» reference بدهید؛ هر جا «ممکن است نباشد» pointer یا `std::optional<T&>`-مانند (در C++26؛ فعلاً pointer یا optional<T>) یا iterator برگردانید.**

### ۴.۳ سه حالت پاس‌دادن به تابع

```cpp
void byValue(std::string s);            // کپی کامل — برای انواع کوچک (int، pair کوچک)
void byRef(std::string& s);             // تابع s را تغییر می‌دهد (in/out parameter)
void byConstRef(const std::string& s);  // فقط خواندن، بدون کپی — پیش‌فرض برای انواع بزرگ
void byMove(std::string s);             // فراخوان: byMove(std::move(mystr));
```

الگوی مدرنِ «sink» (تابعی که مالکیت را می‌خواهد): پارامتر را **by value** بگیر و داخل تابع `std::move` کن — آن‌وقت هم lvalue و هم rvalue بهینه پاس داده می‌شود:

```cpp
class Logger {
    std::string name_;
public:
    void setName(std::string n) { name_ = std::move(n); }
};
```

### ۴.۴ RVO و NRVO — کپی حذف خودکار

همین‌جا یکی از شگفتی‌های ++C مدرن: برگرداندن شیء بزرگ از تابع **کپی نمی‌سازد**:

```cpp
std::vector<int> makeRange(int n) {
    std::vector<int> v(n);      // ...
    return v;                   // NRVO: v مستقیم در جای فراخواننده ساخته می‌شود
}
auto v = makeRange(1'000'000);  // صفر کپی — تضمین‌شده از C++17 برای return expr;
```

- **RVO** (Return Value Optimization): وقتی `return Widget{...};` مستقیم بسازید — از C++17 **اجباری** (guaranteed copy elision).
- **NRVO** (Named RVO): وقتی متغیر محلی نام‌دار برمی‌گردانید — تقریباً همیشه توسط کامپایلر انجام می‌شود ولی تضمین استانداردی ندارد.

نتیجهٔ عملی: هرگز `Widget*` یا `out-parameter` برای «جلوگیری از کپی» برنگردانید؛ `return` به‌سادگی بهترین گزینه است. قانون ساده: **return by value، حالا هرچقدر هم بزرگ.**

`std::move` در `return std::move(v);` **ننویسید** — به NRVO آسیب می‌زند! فقط `return v;`.

> **تمرین فصل ۴:** تابعی بنویسید که `std::string` بزرگ بسازد و برگرداند؛ با flag `-fno-elide-constructors` و بدون آن کامپایل و اجرا کنید و با یک static counter در constructor کپی، تعداد کپی‌ها را بشمارید.

---

<a id="فصل-۵"></a>
## فصل ۵ — کلاس‌ها: سازنده، نابودگر، Rule of 0/3/5

### ۵.۱ کلاس در ++C: قدرتمندتر و سخت‌گیرتر از Java

تفاوت ذهنی بزرگ با Java: در ++C شیء می‌تواند **روی stack** زندگی کند — بدون `new`، با عمر مشخص و destructor خودکار. همین «شیء با عمر قطعی» بنیاد RAII (فصل ۶) و همه‌چیزِ مدرن در ++C است.

```cpp
class Vector2 {
public:
    Vector2(double x, double y) : x_{x}, y_{y} {}   // constructor + member init list
    double length() const { return std::sqrt(x_*x_ + y_*y_); }  // const = روشن‌کردن‌عوض‌نکردن
private:
    double x_, y_;
};

Vector2 v{3, 4};        // روی stack — بدون new!
auto len = v.length();  // بدون heap allocation، بدون vtable
```

### ۵.۲ Constructorها، initializer list و ترتیب

```cpp
class Player {
public:
    Player(std::string name, int hp)
        : name_{std::move(name)}, hp_{hp}, id_{nextId++} {}  // member initializer list
private:
    std::string name_;
    int hp_;
    int id_;
    inline static int nextId = 1;    // static: مشترک بین همهٔ instanceها
};
```

- عضوها **به ترتیبِ declaration** initialize می‌شوند نه ترتیبِ initializer list — پس ترتیب‌ها را یکی کنید (وگرنه `-Wall` هشدار می‌دهد).
- **Constructor delegating**: `Player() : Player{"anon", 100} {}`.
- اگر عضوی در لیست نیاید: برای انواع کلاسی default-construct می‌شود؛ برای `int` و pointer **مقداردهی نمی‌شود** (زباله!). راه‌حل: `int hp_{};` در declaration — مقدار صفر تضمینی.

### ۵.۳ Destructor

Destructor به‌صورت خودکار وقتی شیء از scope خارج می‌شود صدا زده می‌شود — روی stack و در unwind exception و آخرِ heap lifetime (با smart pointer). این «قطعیت عمر» همان چیزی است که Java با `finally`/GC تقلیدش می‌کند:

```cpp
class FileGuard {
public:
    explicit FileGuard(const char* path) : f_{std::fopen(path, "r")} {}
    ~FileGuard() { if (f_) std::fclose(f_); }        // cleanup تضمینی
    FileGuard(const FileGuard&) = delete;            // کپی ممنوع (رکوردی است نه داده)
private:
    std::FILE* f_;
};
```

### ۵.۴ Rule of Three / Five / Zero

وقتی کلاسی یکی از این‌ها را لازم دارد، تقریباً همه را لازم دارد:

1. **Destructor**
2. **Copy constructor** `T(const T&)`
3. **Copy assignment** `T& operator=(const T&)`
4. (C++11) **Move constructor** `T(T&&)`
5. (C++11) **Move assignment** `T& operator=(T&&)`

- **Rule of Zero (توصیهٔ مدرن):** اگر همهٔ اعضا خودشان RAII باشند (`std::string`, `std::vector`, `unique_ptr`)، **هیچ‌کدام از پنج‌تا را ننویسید** — کامپایلر همه را صحیح تولید می‌کند.
- اگر منبع خام دارید (FILE*، fd، buffer) Rule of Five کامل بنویسید یا منبع را داخل RAII-wrapper بگذارید.
- برای کلاس‌های value-like که کپی منطقی نیست ولی move منطقی است: copy را `= delete` کنید و move را بدهید.

```cpp
class Buffer {
public:
    explicit Buffer(size_t n) : data_{new int[n]}, n_{n} {}
    ~Buffer() { delete[] data_; }

    Buffer(const Buffer& o) : data_{new int[o.n_}], n_{o.n_}          // deep copy
        { std::copy(o.data_, o.data_+n_, data_); }

    Buffer& operator=(const Buffer& o) {          // copy-and-swap idiom
        if (this != &o) { Buffer tmp{o}; swap(tmp); }
        return *this;
    }

    Buffer(Buffer&& o) noexcept : data_{o.data_}, n_{o.n_}            // steal
        { o.data_ = nullptr; o.n_ = 0; }
    Buffer& operator=(Buffer&& o) noexcept { Buffer tmp{std::move(o)}; swap(tmp); return *this; }

    void swap(Buffer& o) noexcept { std::swap(data_, o.data_); std::swap(n_, o.n_); }
private:
    int* data_;
    size_t n_;
};
```

### ۵.۵ static اعضا، friend و operator overload

```cpp
class Counter {
public:
    static int count() { return total_; }        // متد static — بدون instance
    friend void debug(const Counter&);           // friend: دسترسی به private
    Counter& operator+=(const Counter& o) { v_ += o.v_; total_ += o.v_; return *this; }
private:
    int v_ = 0;
    inline static int total_ = 0;                // static member — C++17 دیگر بیرون کلاس تعریف نمی‌خواهد
};
```

`friend` را برای operatorهای stream (`operator<<`) و testها استفاده کنید، نه به‌عنوان دایرکتوری همگانیِ private. `operator+` منطقی است وقتی کلاسِ شما semantically عدد‌گونه است؛ برای `BankAccount` که نیست!

> **تمرین فصل ۵:** کلاس `Matrix` سادهٔ 2×2 با `std::array<double,4>` بنویسید؛ operatorهای `+ * ==` را overload کنید؛ چون همهٔ اعضا RAII هستند **هیچ destructor/copy/move ننویسید** (Rule of Zero) و در کامنت بنویسید چرا.

---

<a id="فصل-۶"></a>
## فصل ۶ — RAII و مدیریت منابع (مفصل)

### ۶.۱ مشکل صدسالهٔ منابع

منبع (heap memory، فایل، socket، mutex، thread، GPU handle) سه ویژگی دارد: باید گرفته شود، باید آزاد شود، و **اگر فراموش شود یا exception پرتاب شود، leak می‌شود**. الگوهای سنتی:

```c
// سبک C — شکننده
FILE* f = fopen("data.txt", "r");
process(f);            // اگر throw کند؟؟ leak!
fclose(f);             // فراموش می‌شود
```

در Java حل مسئله GC + finally است؛ در Rust با ownership در compile time؛ راه‌حل ایده‌آلِ ++C **RAII** است.

### ۶.۲ ایدهٔ RAII

**Resource Acquisition Is Initialization**: منبع را در constructor بگیر و در destructor آزاد کن؛ چون destructor در **همهٔ مسیرهای خروج** (return عادی، exception، break) خودکار صدا زده می‌شود، cleanup تضمینی است.

```cpp
class FileGuard {
public:
    explicit FileGuard(const char* p) : f_{std::fopen(p, "rb")} {
        if (!f_) throw std::runtime_error{"cannot open file"};
    }
    ~FileGuard() { std::fclose(f_); }                  // همیشه — حتی هنگام exception
    FileGuard(const FileGuard&) = delete;             // کپی = دو بار fclose!
    FileGuard& operator=(const FileGuard&) = delete;
    std::FILE* get() const { return f_; }
private:
    std::FILE* f_;
};
```

قاعدهٔ ذهنی: **هر منبع، یک شیء، یک مالک.** اگر این جمله در معماری‌تان برقرار باشد، leak و double-free در ++C عملاً حذف می‌شود.

### ۶.۳ Stack و Heap — کجا شیء بسازیم؟

| | Stack | Heap (`new`) |
|---|---|---|
| سرعت | فوق‌سریع (حرکت pointer) | allocation واقعی |
| عمر | scope-محدود | دستی/توسط owner |
| Failure | stack overflow | `bad_alloc` |
| کش | عالی | پراکنده |
| کاربرد | پیش‌فرضِ همه چیز | فقط برای عمر دینامیک/های درشت/چندریختی runtime |

در ++C مدرن، «heap» تقریباً همیشه یعنی داخل `std::vector` یا `std::unique_ptr` — خودتان `new`/`delete` خام نمی‌نویسید.

### ۶.۴ چرا `new`/`delete` خام بد است

```cpp
Widget* w = new Widget();
process(w);      // throw? → leak
delete w;        // فراموش؟ → leak
                 // delete دوبار؟ → UB
                 // delete[] با new بدون []? → UB
```

پنج دلیل: leak در مسیر exception، double-free، wrong-delete، ownership نامشخص (چه کسی delete می‌کند؟)، و کد بازبینی‌ناپذیر. جایگزین‌ها در ادامه.

### ۶.۵ Smart Pointers — سه برادر

```cpp
#include <memory>

auto u = std::make_unique<Widget>(args...);   // مالک یکتا — auto delete
// u.get()  → raw pointer خام (فقط برای APIهای C)
// *u, u->member  → استفاده عادی
// auto u2 = std::move(u);  // انتقال مالکیت؛ u حالا null

auto s = std::make_shared<Widget>(args...);   // مالک مشترک — refcount thread-safe
{ auto s2 = s; }         // refcount = 2 → سپس 1
// آخرین shared_ptr آزاد می‌شود → شیء نابود می‌شود

std::weak_ptr<Widget> w = s;                  // مشاهده بدون مالکیت
if (auto sp = w.lock()) { /* زنده است */ }   // حل مسئلهٔ reference cycle
```

| | `unique_ptr` | `shared_ptr` | `weak_ptr` |
|---|---|---|---|
| مالکیت | یکتا | مشترک (refcount) | هیچ |
| سربار | صفر (همان raw pointer) | ۲ pointer + atomic refcount | مثل shared |
| سایز | ۸ بایت | ۱۶ بایت | ۱۶ بایت |
| کاربرد | **پیش‌فرض** | فقط وقتی واقعاً ownership مشترک است | شکستن cycle، cache |

قواعد مدرن (تقریباً قانون):
1. `unique_ptr` **پیش‌فرض** است؛ اگر بعداً shared لازم شد، تغییرش ارزان است.
2. `shared_ptr` = «هر جا ownership را نمی‌شود استاتیک مشخص کرد» — زیاده‌روی نکنید؛ atomic refcount هزینه دارد.
3. پارامتر تابع را smart pointer نگیرید مگر اینکه **مالکیت** منتقل/به‌اشتراک بگذارید؛ برای فقط-استفاده `const Widget&` بدهید.
4. `make_unique`/`make_shared` به‌جای `new` — exception-safe و یک allocation کمتر (برای shared).
5. `shared_ptr` cycle می‌سازد اگر A و B همدیگر را hold کنند → یکی weak.

### ۶.۶ نمونهٔ عملی: منبع دلخواه با RAII

```cpp
class Timer {
public:
    Timer(std::string label) : label_{std::move(label)}, start_{std::chrono::steady_clock::now()} {}
    ~Timer() {
        auto end = std::chrono::steady_clock::now();
        auto ms = std::chrono::duration<double, std::milli>(end - start_).count();
        std::cout << label_ << ": " << ms << " ms\n";
    }
private:
    std::string label_;
    std::chrono::steady_clock::time_point start_;
};

void heavyWork() {
    Timer t{"heavyWork"};    // حتی اگر این تابع throw کند، زمان چاپ می‌شود
    // ...
}
```

**جمع‌بندی فصل:** RAII مهم‌ترین ایدهٔ ++C است. تا وقتی «هر منبع یک شیء است»، برنامهٔ شما در برابر exception، return زودهنگام و بازنویسی مقاوم است — بدون finally، بدون GC، بدون GC-tedious-ness.

> **تمرین فصل ۶:** کلاس RAII برای `std::tm`+mutex فرض نکنید؛ به‌جایش `unique_ptr` را با `[[maybe_unused]] auto p = std::make_unique<int[]>(100);` امتحان کنید و با valgrind یا `-fsanitize=address` نشان دهید صفر leak دارید.

---

<a id="فصل-۷"></a>
## فصل ۷ — Move Semantics و Perfect Forwarding

### ۷.۱ چرا Move؟

کپی `std::vector` با یک میلیون عنصر یعنی تخصیص حافظه + کپی همهٔ عناصر. اما خیلی وقت‌ها منبعِ source بعداً لازم نیست («موقت» است یا قربانی می‌شود). **Move** یعنی «دزدیدن ارزانِ منابعِ داخلی» (مثلاً سه pointerِ vector) و source را خالی کنار گذاشتن:

```cpp
std::vector<int> a(1'000'000, 7);
std::vector<int> b = std::move(a);   // O(1): سه pointer جابه‌جا شد
// a از این به بعد حالت valid-but-unspecified دارد؛ فقط assign/destroy رویش مجاز است
```

### ۷.۲ lvalue و rvalue

| مفهوم | تعریف | مثال |
|---|---|---|
| **lvalue** | چیزی که آدرس دارد و نامش قابل استفاده است | `x`, `v[0]`, `*p`, `str` |
| **prvalue** (rvalue خالص) | موقت بی‌نام | `42`, `x+1`, `Widget{}` |
| **xvalue** | «eXpiring» — lvalueای که می‌داند قرار است نابود شود | `std::move(x)`, `std::string{}.data()`... |

- overload resolution: `T&` فقط lvalue می‌گیرد؛ `T&&` (rvalue reference) فقط rvalue؛ `const T&` هر دو.
- **فرق `T&&` در template با `T&&` عادی** (forwarding reference) — پایین‌تر.

### ۷.۳ std::move و move constructor

`std::move(x)` هیچ moveای انجام نمی‌دهد؛ فقط **cast** به rvalue reference است تا overload مناسب (move constructor/assignment) انتخاب شود. کار واقعی را move constructor انجام می‌دهد:

```cpp
class StrBlob {
public:
    StrBlob(StrBlob&& other) noexcept                     // move ctor
        : data_{std::move(other.data_)}, n_{std::exchange(other.n_, 0)} {}
    StrBlob& operator=(StrBlob&& other) noexcept {
        if (this != &other) {
            data_ = std::move(other.data_);
            n_  = std::exchange(other.n_, 0);
        }
        return *this;
    }
private:
    std::vector<std::string> data_;
    size_t n_;
};
```

- **`noexcept` حیاتی است**: بدون آن، `std::vector` هنگام reallocation از move به کپی برمی‌گردد (چون اگر وسط کار exception شود، rollback ممکن نیست)!
- `std::exchange` مقدار قدیمی را می‌دهد و فیلد را با مقدار جدید جایگزین می‌کند — کوتاه‌تر و امن‌تر از سه خط دستی.
- در Rule of Zero دنیای واقعی، هرگز این‌ها را خودتان نمی‌نویسید؛ اعضای RAII خودشان move بلدند.

**قانون‌های move:**
1. روی شیءای که هنوز لازم دارید `std::move` نکنید.
2. در constructor، پارامتر by-value بگیرید و در initializer با `std::move` به عضو بدهید.
3. `return std::move(local);` ننویسید — NRVO را می‌کُشد؛ فقط `return local;`.
4. `const` عضو، move را مسدود می‌کند (rvalue از نوع const به `const T&` می‌رود) — پس اعضای بزرگ را const نگیرید.

### ۷.۴ جدول رفتار

| عبارت | چه اتفاقی می‌افتد |
|---|---|
| `auto b = a;` | copy constructor |
| `auto b = std::move(a);` | move constructor (اگر باشد؛ وگرنه کپی) |
| `f(a)` با `f(T)` | کپی در ورودی + move داخلی (الگوی sink) |
| `f(std::move(a))` با `f(T)` | مستقیم move-construct پارامتر |
| `f(a)` با `f(T&&)` | **خطای کامپایل** — rvalue لازم است |
| `f(a)` با `f(const T&)` | هیچ کپی — فقط alias |
| `auto p = std::move(uptr);` | انتقال مالکیت unique_ptr؛ uptr == nullptr بعدش |

### ۷.۵ Perfect Forwarding

مشکل: تابع wrapper می‌خواهد آرگومان را «همان‌طور که آمد» (lvalue/rvalue بودن حفظ شود) به تابع داخلی بدهد:

```cpp
template <typename T, typename... Args>
std::unique_ptr<T> make(Args&&... args) {           // Args&& = forwarding reference
    return std::unique_ptr<T>{ new T{std::forward<Args>(args)...} };
    // std::forward فقط در template با T&& معنا دارد؛ rvalue-ness را بازمی‌گرداند
}
```

- `Args&&` وقتی `Args` template parameter است **forwarding reference** (universal reference) نام دارد و lvalue و rvalue هر دو را می‌پذیرد.
- `std::forward<Args>(args)` = «اگر caller rvalue داده بود، دوباره rview کن». بدون آن همهٔ اطلاعات ارزش type در wrapper می‌میرد (رایج‌ترین باگِ forwarding: دوباره کپی شدن).
- `std::move` = «همیشه rvalue»؛ `std::forward` = «مشروط به آنچه بود».

قاعدهٔ خلاصه: **`std::move` برای شیءای که خودتان می‌سوزانید؛ `std::forward` برای آرگومانی که فقط عبور می‌دهید.**

> **تمرین فصل ۷:** کلاسی با `std::vector<int>` عضو بنویسید؛ static counter برای تعداد copy و move بگذارید؛ سپس vector از آن کلاس push_back کنید (هم lvalue هم `std::move`) و با `reserve` قبل از push تعداد کپی‌ها را صفر کنید. حالا `noexcept` را از move constructor بردارید و تفاوت را ببینید (بین `push_back` و reallocation تفاوت تعداد کپی را ببینید).

---

<a id="فصل-۸"></a>
## فصل ۸ — وراثت و Polymorphism: پشت پردهٔ vtable

### ۸.۱ وراثت پایه

```cpp
class Animal {
public:
    explicit Animal(std::string name) : name_{std::move(name)} {}
    virtual ~Animal() = default;                 // حیاتی! پایین‌تر توضیح می‌دهم
    virtual std::string speak() const { return "..."; }
    const std::string& name() const { return name_; }   // غیر-virtual: static dispatch
private:
    std::string name_;
};

class Dog : public Animal {
public:
    explicit Dog(std::string name) : Animal{std::move(name)} {}
    std::string speak() const override { return name() + ": woof!"; }
};
```

- `public` وراثت = «is-a» (رابطهٔ رفتاری). `private/protected` وراثت = «implemented-in-terms-of» — نادر، و معمولاً نشانهٔ نیاز به composition است.
- `override` را **همیشه** بنویسید (C++11): املا/const/امضای اشتباه را خطای کامپایل می‌کند.
- `final` روی کلاس (جلوگیری از وراثت) یا روی متد (جلوگیری از override بیشتر) — به JIT-like devirtualization کامپایلر کمک می‌کند.

### ۸.۲ virtual و vtable — چه اتفاقی می‌افتد؟

وقتی متدی `virtual` است، کامپایلر برای کلاس یک **vtable** (جدول pointer به متدها) می‌سازد و هر شیء یک **vptr** (۸ بایت) پنهان دارد. فراخوانی `p->speak()` این‌طور می‌شود:

```
p->speak();
↓
vptr  = *(void**)p            ; خواندن vptr از شیء
f     = vptr[index_speak]     ; index در compile time مشخص است
call  f(p)                    ; فراخوانی غیرمستقیم
```

هزینه‌ها:
- یک indirect branch (پیش‌بینی شاخه را می‌شکند؛ در loop داغ محسوس است)
- ۸ بایت هر شیء + یک allocation برای vtable
- **مانع inlining** — بزرگ‌ترین هزینهٔ واقعی
- شیءهای polymorphic روی heap (یا داخل unique_ptr) زندگی می‌کنند چون سایز runtime معلوم نیست

چرا با این هزینه‌ها بازهم استفاده می‌کنیم؟ چون **runtime dispatch** تنها راه انتخاب رفتارِ معلوم در زمان اجراست. اما قبل از رسیدن به virtual، سه جایگزین compile-time را بررسی کنید: overloading، templates (فصل ۹) و `std::variant` + `std::visit` (فصل ۱۱).

### ۸.۳ Virtual Destructor — قاتل خاموش

```cpp
Animal* a = new Dog{"rex"};
delete a;    // بدون virtual dtor: فقط ~Animal اجرا می‌شود → UB و leakِ اعضای Dog
```

قاعدهٔ آهنین: **اگر کلاسی virtual متد دارد، destructorش virtual باشد** (حتی اگر خالی = `default`). برعکسش هم درست: کلاسِ بدون virtual متد، destructor virtual نگیرد (vptr اضافه می‌شود بی‌دلیل).

### ۸.۴ کلاس abstract و interface

```cpp
class Shape {                        // abstract — قابل instantiate نیست
public:
    virtual ~Shape() = default;
    virtual double area() const = 0; // = 0 → pure virtual
};

class Circle : public Shape { /*...*/ };
class Rect   : public Shape { /*...*/ };

std::vector<std::unique_ptr<Shape>> shapes;     // polymorphic container
shapes.push_back(std::make_unique<Circle>(2.0));
double total = 0;
for (const auto& s : shapes) total += s->area();
```

نکته‌های معماری: abstract base در ++C تقریباً همان `interface` جاوا است ولی می‌تواند state و پیاده‌سازی هم داشته باشد. سلسله‌مراتب وراثت را کم‌عمق نگه دارید (۲-۳ سطح)؛ مشکل diamond با `virtual` inheritance حل می‌شود ولی پیچیدگی‌اش معمولاً از سودش بیشتر است — ترجیح: composition.

### ۸.۵ نکات پیشرفته

- **Slicing**: `Dog d = Dog{...}; Animal a = d;` — بخش Dog «بریده» می‌شود و گم می‌رود. کپی polymorphic نمی‌شود؛ clone pattern لازم دارید: `virtual std::unique_ptr<Animal> clone() const`.
- فراخوانی متد virtual داخل constructor/destructor کلاس پایه، **dispatch نمی‌شود** به نوع مشتق (شیء هنوز آن نیست) — منبع باگ کلاسیک.
- **CRTPT** (Curiously Recurring Template Pattern) جایگزین static polymorphism است — فصل ۱۲.

> **تمرین فصل ۸:** سلسلهٔ `Shape → Circle/Rect/Triangle` با متد `area()` بسازید؛ در `main` یک `vector<unique_ptr<Shape>>` پر کنید و کل مساحت را جمع بزنید. سپس `virtual ~Shape()` را موقتاً `default` غیر-virtual کنید و با `-fsanitize=address` leak را ببینید.

---

<a id="فصل-۹"></a>
## فصل ۹ — Templates و Concepts (C++20)

### ۹.۱ Function template

```cpp
template <typename T>
T maxOf(const T& a, const T& b) { return a < b ? b : a; }

maxOf(3, 7);            // T=int (deduction)
maxOf<double>(3, 7.5);  // صریح، وگرنه deduction fail می‌کرد
```

Template در compile time «مولد کد» است: برای هر `T` یک instantiation جدا ساخته می‌شود — یعنی **صفر overhead runtime** (برخلاف virtual). هزینه‌اش compile time و پیام‌های خطای طولانی است.

### ۹.۲ Class template

```cpp
template <typename T>
class Stack {
public:
    void push(T v) { data_.push_back(std::move(v)); }
    T pop() { T v = std::move(data_.back()); data_.pop_back(); return v; }
    bool empty() const { return data_.empty(); }
    size_t size() const { return data_.size(); }
private:
    std::vector<T> data_;
};

Stack<int> si;  Stack<std::string> ss;
```

نکته: اعضای template فقط وقتی **استفاده شوند** instantiate می‌شوند — حتی اگر برای یک T خطا داشته باشند، تا وقتی آن متد صدا نشده کامپایل می‌شود (SFINAE-friendly design).

### ۹.۳ Specialization

```cpp
template <typename T> struct TypeName { static constexpr std::string_view value = "unknown"; };
template <> struct TypeName<int>    { static constexpr std::string_view value = "int"; };
template <> struct TypeName<double> { static constexpr std::string_view value = "double"; };
```

Partial specialization برای class template ممکن است (برای pointerها: `template <typename T> struct TypeName<T*> {...}`) ولی برای function template خیر (به‌جایش overload).

### ۹.۴ Concepts (C++20) — انقلاب در پیام‌های خطا

قبل از C++20 قیدهای template با SFINAE/`enable_if` بیان می‌شد که کد را نامفهوم می‌کرد. Concepts قیدها را خوانا می‌کند:

```cpp
#include <concepts>

template <typename T>
concept Numeric = std::integral<T> || std::floating_point<T>;

// روش ۱: requires clause
template <typename T> requires Numeric<T>
T sum(const std::vector<T>& v) { T s{}; for (auto x : v) s += x; return s; }

// روش ۲: shorthand
template <Numeric T>
T sum2(const std::vector<T>& v) { return sum(v); }

// روش ۳: روی auto
Numeric auto triple(Numeric auto x) { return x * 3; }

// requires-expression با قیدهای دلخواه
template <typename T>
concept HasArea = requires(const T& t) {
    { t.area() } -> std::convertible_to<double>;
};
```

پیام خطا حالا انسان‌فهم است: `error: use of function 'sum' with unsatisfied constraints: 'Numeric<std::string>' is not satisfied`.

### ۹.۵ Template در برابر Virtual — کی کدام؟

| | Virtual (dynamic) | Template (static) |
|---|---|---|
| زمان تصمیم | runtime | compile time |
| هزینه | vtable + indirect call + no-inline | صفر — کد جدا per-type |
| کد نهایی | یک نسخه | چند نسخه (bloat احتمالی) |
| انعطاف | type از بیرون می‌آید | type باید در compile time معلوم باشد |
| مثال | plugin، polymorphic hierarchy | `std::sort`، `std::vector<T>` |

قاعدهٔ عملی: «آیا مجموعهٔ انواعِ runtime از بیرون (فایل، plugin) می‌آید؟» → virtual. «آیا انواع در compile time معلوم‌اند و performance مهم است؟» → template یا variant.

### ۹.۶ variadic template و fold expression

```cpp
template <typename... Args>
auto sumAll(Args... args) { return (args + ... + 0); }   // fold (C++17)

sumAll(1, 2, 3, 4.5);   // 10.5
```

این زیربنای `std::format`، `make_unique` و همهٔ APIهای مدرن است — جایگزین varargsِ C با type safety کامل.

> **تمرین فصل ۹:** `Stack<T>` بالا را بنویسید و با concept قید کنید که T movable باشد. سپس `sumAll` را با fold expression بازنویسی و برای رشته‌ها تست کنید.

---

<a id="فصل-۱۰"></a>
## فصل ۱۰ — STL: Containers، Iterators، Algorithms

### ۱۰.۱ Containers و پیچیدگی

| Container | دسترسی | insert/erase وسط | insert آخر | حافظهٔ پیوسته | یادداشت |
|---|---|---|---|---|---|
| `vector<T>` | O(1) | O(n) | amortized O(1) | ✔ | **پیش‌فرضِ همه‌جا**؛ کش-دوست |
| `array<T,N>` | O(1) | — | — | ✔ | سایز کامپایل-تایم؛ روی stack |
| `deque<T>` | O(1) | O(n) | O(1) هر دو سر | تکه‌ای | push_front ارزان |
| `list<T>` | O(n) | O(1)* | O(1) | ✘ | *با iterator؛ تقریباً هرگز بهتر از vector نیست |
| `map<K,V>` (red-black tree) | O(log n) | O(log n) | — | ✘ | **مرتب**؛ iterate به‌ترتیب کلید |
| `unordered_map<K,V>` (hash) | O(1) avg | O(1) avg | — | ✘ | **پیش‌فرض dict**؛ بدترین حالت O(n) |
| `set<K>` / `unordered_set<K>` | مثل map | — | — | — | فقط کلید |
| `priority_queue<T>` | — | O(log n) | O(log n) | تکه‌ای | heap؛ max-heap با `greater<T>` |

قوانین انتخاب: ۱) `vector` مگر دلیل داشته باشید. ۲) جست‌وجوی کلید → `unordered_map` (اگر iterate مرتب لازم نیست). ۳) مرتب‌بودن دائمی → `map`. ۴) صف اولویت → `priority_queue`.

### ۱۰.۲ Iterators

```cpp
std::vector<int> v{3, 1, 4, 1, 5};
for (auto it = v.begin(); it != v.end(); ++it) std::cout << *it;
for (auto& x : v) x *= 2;              // همان بالا با syntactic sugar
auto [minIt, maxIt] = std::minmax_element(v.begin(), v.end());
```

- `begin()`/`end()` نصف‌باز `[begin, end)`؛ `end()` «یک‌بعد از آخر» است و dereference نمی‌شود.
- invalidation: در `vector` هر push_back که reallocation کند همهٔ iteratorها را باطل می‌کند — باگ کلاسیک «erase داخل loop»:
```cpp
// درست: erase برمی‌گرداند iterator بعدی
for (auto it = v.begin(); it != v.end(); ) {
    if (*it % 2 == 0) it = v.erase(it);   // it را جلو نبر!
    else ++it;
}
// مدرن‌تر (C++20): std::erase_if(v, [](int x){ return x % 2 == 0; });
```

### ۱۰.۳ Algorithms — بیش از ۱۰۰ الگوریتم آماده

```cpp
#include <algorithm>
#include <numeric>

std::vector<int> v{3, 1, 4, 1, 5, 9, 2, 6};

std::sort(v.begin(), v.end());                          // introsort O(n log n)
std::sort(v.begin(), v.end(), std::greater<>{});        // نزولی
auto it = std::find_if(v.begin(), v.end(), [](int x){ return x > 5; });

bool found = std::binary_search(v.begin(), v.end(), 4); // فقط روی sorted
auto cnt   = std::count_if(v.begin(), v.end(), [](int x){ return x % 2; });

std::transform(v.begin(), v.end(), v.begin(), [](int x){ return x * x; });

int total = std::accumulate(v.begin(), v.end(), 0);              // جمع
int prod  = std::accumulate(v.begin(), v.end(), 1, std::multiplies{}); // ضرب

std::vector<int> doubled(v.size());
std::transform(v.begin(), v.end(), doubled.begin(), [](int x){ return x*2; });

auto [lo, hi] = std::minmax_element(v.begin(), v.end());
auto nth = v.begin() + 3;
std::nth_element(v.begin(), nth, v.end());    // سه‌تای اول کوچک‌ترین‌ها (بدون sort کامل)

// C++20 ranges: بدون begin/end و با pipe
#include <ranges>
auto evens = v | std::views::filter([](int x){ return x % 2 == 0; })
               | std::views::transform([](int x){ return x * x; });
for (int x : evens) std::cout << x << ' ';    // lazy — هیچ کپی‌ای ساخته نمی‌شود
```

قاعده: قبل از نوشتن loop دستی، اسم کارتان را در لیست الگوریتم‌ها جست‌وجو کنید — نسخهٔ آماده معمولاً سریع‌تر، درست‌تر و خواناتر است.

### ۱۰.۴ string و string_view

- `std::string`: owner واقعی کاراکترها؛ mutable؛ SSO (رشته‌های کوتاه داخل خود شیء، بدون heap).
- `std::string_view` (C++17): «پنجرهٔ فقط-خواندنی» روی کاراکترهای موجود — بدون کپی؛ برای پارامترهای ورودی متنی **پیش‌فرض مدرن** است.
  - خطر: dangling! `string_view` مالک نیست؛ اگر string پشتش نابود شود، view زندهٔ به جسد می‌شود. هرگز از تابع string_view به دادهٔ محلی return نکنید.

```cpp
void print(std::string_view sv) { std::cout << sv << '\n'; }   // بدون هیچ کپی
print("literal");       // از literal
print(str);             // از string
print(sv.substr(0, 3)); // substr روی view خودش هم بدون allocation است
```

### ۱۰.۵ نکات performance

- `v.reserve(n)` قبل از push_backهای زیاد → reallocation صفر.
- `emplace_back(args...)` به‌جای `push_back(T{args...})` → ساخت درجا بدون موقت.
- برای sorted-vector به‌جای map در داده‌های فقط-خواندنی زیاد: `std::lower_bound` lookup با cache بهتر.
- `std::span<T>` (C++20) مثل string_view ولی برای هر آرایهٔ پیوسته — پارامتر «هر چیزی که contiguous است».

> **تمرین فصل ۱۰:** برنامه‌ای که ۱۰۰ عدد رندم بسازد؛ با `priority_queue` k عدد بزرگ را بیابد؛ با `std::map<int,int>` histogram بسازد و با ranges، مربع اعداد زوج را چاپ کند.

---

<a id="فصل-۱۱"></a>
## فصل ۱۱ — مدیریت خطا: Exceptions، optional و variant

### ۱۱.۱ Exceptionها

```cpp
#include <stdexcept>

double divide(double a, double b) {
    if (b == 0) throw std::invalid_argument{"divide by zero"};
    return a / b;
}

try {
    double r = divide(1, 0);
} catch (const std::invalid_argument& e) {   // بر اساس نوع — به‌ترتیب catchها
    std::cout << "خطا: " << e.what() << '\n';
} catch (const std::exception& e) {          // والد — آخر بیاورید
    std::cout << "خطای عمومی\n";
}
```

سلسله‌مراتب استاندارد: `std::exception` → `logic_error` (invalid_argument, out_of_range) و `runtime_error` (overflow, system_error). **همیشه `catch (const T&)` بگیرید** (by value = slicing).

هزینهٔ exception: پرتاب گران است (unwind stack) ولی مسیر بدون خطا تقریباً رایگان (zero-cost model در major compilers). یعنی exception برای «وضعیت استثنایی» عالی است، نه برای جریان عادی کنترل.

### ۱۱.۲ Exception Safety — سه سطح

1. **Basic**: اگر exception پرتاب شود، state معتبر می‌ماند (بدون leak/corruption) ولی مقدار نامشخص.
2. **Strong**: یا کامل موفق، یا state دقیقاً مثل قبل (commit-or-rollback). الگوی دستی: اول روی کپی کار کن، بعد swap («copy-and-swap»).
3. **Nothrow (`noexcept`)**: تضمینی پرتاب نمی‌کند — مثل swap و move operationها و destructor (که ذاتاً noexcept است).

بازنویسی strong guarantee:

```cpp
Stack& operator=(const Stack& o) {
    if (this != &o) { Stack tmp{o}; swap(tmp); }   // کپی ممکن است throw کند — مشکلی نیست
    return *this;                                   // فقط بخش nothrow انجام می‌شود
}
```

### ۱۱.۳ noexcept

```cpp
void f() noexcept;          // اگر throw کند → std::terminate (بدون unwind!)
```

کاربرد: move constructor/assignment، swap، destructor — چون containerها (مثل `vector::realocate`) برای حفظ strong guarantee به nothrow move نیاز دارند. `noexcept` یک بخش قرارداد API است؛ پشتش قول می‌دهید.

### ۱۱.۴ std::optional و std::variant

خیلی از «خطاها» خطا نیستند؛ «نبودن مقدار» هستند. به‌جای sentinel (-1، null، bool-out):

```cpp
#include <optional>

std::optional<int> findIndex(const std::vector<int>& v, int x) {
    for (size_t i = 0; i < v.size(); ++i)
        if (v[i] == x) return static_cast<int>(i);
    return std::nullopt;                       // «هیچ»
}

if (auto idx = findIndex(v, 4))
    std::cout << *idx << '\n';                 // operator* — فقط بعد از چک!
std::cout << idx.value_or(-1) << '\n';         // با پیش‌فرض
```

`std::variant` — union امنِ type-tagged (به‌جای inheritance):

```cpp
#include <variant>
std::variant<int, double, std::string> v = 42;
v = "hello";                                   // اکنون string است

std::visit([](const auto& x){ std::cout << x; }, v);   // dispatch بر نوع فعلی

if (auto p = std::get_if<std::string>(&v)) std::cout << *p;
```

**متغیرِ برگشتیِ modern C++:** تابعی که «یا X یا خطای سبک» می‌دهد `std::optional<T>`؛ «یا A یا B» می‌دهد `std::variant<A,B>`؛ «یا T یا خطای با پیام» می‌دهد `std::expected<T, E>` (C++23، فعلاً با کتابخانهٔ tl::expected). این رویکرد error-code-مانند بدون زشتی C است — «value-or-error» types.

### ۱۱.۵ Error code در برابر Exception — کی کدام؟

| معیار | Exception | Error code / optional/expected |
|---|---|---|
| مسیر خطا نادر است؟ | ✔ عالی | ✔ عالی |
| مسیر خطا معمول/پیش‌بینی‌شده (lookup miss) | ✘ گران | ✔ |
| خطا نباید ignore شود | ✔ خودکار propagate | ✘ باید چک شود |
| ABI/binary boundary، embedded، hard-realtime | ✘ (خیلی جاها ممنوع) | ✔ |
| کد تمیزِ deeply-nested | ✔ | نیاز به plumbing |

قاعدهٔ عملی صنعت: در «application code» exception برای شرایط استثنایی + optional/expected برای «شکستِ انتظارشده». در embedded/کدシステム/بازی‌های AAA معمولاً exception کلاً خاموش است (`-fno-exceptions`) و expected/optional جایگزین.

### ۱۱.۶ assert و پیش‌شرط‌ها

`assert(x > 0)` فقط در debug (با `-DNDEBUG` حذف می‌شود) برای «نقض invariant توسعه‌دهنده». `std::terminate` برای «unrecoverable». assertion جای exception برای ورودی کاربر نیست — ورودی کاربر runtime error است.

> **تمرین فصل ۱۱:** تابع `safeDivide` با `std::expected<double, std::string>` (اگر g++ ≥ 13) یا `std::optional<double>` بنویسید؛ فراخوانش با `and_then`/value_or سه شکل داشته باشد.

---

<a id="فصل-۱۲"></a>
## فصل ۱۲ — Concurrency، الگوهای طراحی و مقایسهٔ نهایی

### ۱۲.۱ std::thread

از C++11 مدل thread استاندارد شد:

```cpp
#include <thread>

void worker(int id) { std::cout << "worker " << id << '\n'; }

std::thread t1{worker, 1};              // شروع فوری
std::thread t2{[](){ std::cout << "lambda worker\n"; }};
t1.join();                              // منتظر پایان (یا detach — خطرناک)
t2.join();
```

- فراموش‌کردن `join` → `std::terminate` هنگام destructor. راه مدرن: `std::jthread` (C++20) که خودکار join می‌شود و `stop_token` دارد.
- `std::thread::hardware_concurrency()` تعداد هسته‌ها را می‌دهد.

### ۱۲.۲ Data Race و mutex

دو thread هم‌زمان به حافظهٔ مشترک بدون synchronization = **data race = UB** (حتی برای یک `int` معمولی):

```cpp
#include <mutex>

std::mutex m;
int counter = 0;

void inc() {
    for (int i = 0; i < 100'000; ++i) {
        std::lock_guard<std::mutex> lock{m};   // RAII! lock در سازنده، unlock در نابودگر
        ++counter;
    }
}
// بدون این lock، نتیجه به‌جای 200000 معمولاً ناقص است
```

- `std::lock_guard`: سبک و ساده. `std::unique_lock`: قابل defer/unlock — برای `condition_variable`.
- `std::scoped_lock{m1, m2}`: قفل چند mutex بدون deadlock.
- راز برگزیده: **dataها را نه بین threadها بلکه از طریق پیام** (queue thread-safe) رد و بدل کنید — همان فلسفه‌ی Go.

### ۱۲.۳ atomic

```cpp
#include <atomic>
std::atomic<int> counter{0};
counter.fetch_add(1, std::memory_order_relaxed);   // ++ بدون قفل
// memory_order: relaxed / acquire / release / seq_cst — سفارش حافظه
```

`atomic` برای شمارنده/flag/lock-free structureها؛ سبکِ تفکرش «عملیات جدا و مشخص» است نه «ناحیهٔ بحرانی».

### ۱۲.۴ async و future

```cpp
#include <future>

auto fut = std::async(std::launch::async, []{ return heavyCompute(42); });
// ... کار دیگر ...
auto result = fut.get();               // منتظر نتیجه

auto [a, b] = std::pair{ std::async(std::launch::async, f1),
                         std::async(std::launch::async, f2) };
```

توجه: `std::async` با `launch::async` یک thread واقعی می‌سازد؛ بدون آن، اجرای تنبل (تا لحظهٔ `get`) ممکن است. در C++20، `std::jthread` + coroutineها (`co_await`) نسل بعدی همزمانی‌اند.

### ۱۲.۵ الگوهای طراحی رایج ++C

**PIMPL** — پنهان‌سازی جزئیات پیاده‌سازی، شکستن وابستگی کامپایل:

```cpp
// widget.hpp — فقط pointer؛ includeهای سنگین به .cpp منتقل می‌شوند
class Widget {
public:
    Widget();
    ~Widget();                                  // باید در .cpp تعریف شود
    Widget(Widget&&) noexcept;                  // (rule of five برای pimpl)
    void doWork();
private:
    struct Impl;                                // forward declaration
    std::unique_ptr<Impl> impl_;
};
```

**CRTP** — static polymorphism بدون vtable:

```cpp
template <typename Derived>
class ShapeBase {
public:
    double area() const { return static_cast<const Derived*>(this)->areaImpl(); }
};
class Circle : public ShapeBase<Circle> {
public:
    double areaImpl() const { return 3.14159 * r * r; }
    double r = 1;
};
// area() بدون virtual و بدون vtable dispatch می‌شود
```

**Type Erasure** — polymorphism با value semantics (مثل `std::function`): با `unique_ptr<BaseConcept>` داخلی + constructor template؛ رفتار polymorphic در stack، کپی‌پذیر. (پیاده‌سازی کاملش را در پروژهٔ ۳ و ۲ تکه‌هایی می‌بینید.)

### ۱۲.۶ جدول نهایی: ++C در برابر C / Java / Rust

| معیار | C | C++ | Java | Rust |
|---|---|---|---|---|
| مدیریت حافظه | کاملاً دستی | دستی + RAII + smart ptr | GC | ownership در compile time |
| Performance | بی‌رقیب خام | هم‌تراز C (+ انتزاع صفر-هزینه) | JVM، JIT خوب، GC pause دارد | هم‌تراز C |
| انتزاع | کم | بسیار بالا (OOP/GP/FP) | بالا | بالا (trait/generics) |
| زمان کامپایل | لحظه‌ای | سنگین (templates) | متوسط | سنگین (borrow check) |
| Curve یادگیری | کوچک ولی شیرین | بزرگ؛ «شکار UB» | ملایم | بزرگ ولی ایمن |
| Use-case | kernel/embedded | گیم/HFT/DB/browsers/infra | enterprise/Android | systemها/نرم‌افزارهای جدید ایمن |
| Safe memory | خطر همیشگی | ممکن ولی اختیاری | امن (به‌جز خود GC) | تضمینی (بدون unsafe) |

جمع‌بندی مسیر شما از این‌جا: پروژهٔ ۱ (bankpp) وراثت و STL و RAII را در برنامهٔ واقعی تمرین می‌کند؛ پروژهٔ ۲ (jsonlite) parser و variant و API-design؛ پروژهٔ ۳ (toycc) عمیق‌ترین کار — کامپایلر و VM — که همهٔ مفاهیم این ۱۲ فصل را هم‌زمان صدا می‌زند. موفق باشید!

---

## ضمیمه A — چک‌لیست Code Review مدرن ++C

- [ ] `-Wall -Wextra` صفر هشدار
- [ ] هیچ `new`/`delete` خام (فقط داخل RAII wrapper یا smart pointer)
- [ ] Rule of Zero رعایت شده مگر دلیل قاطع
- [ ] `const`-correctness: متدهای فقط-خواندن `const`، پارامترها `const&`
- [ ] move operationها `noexcept`
- [ ] `override`/`final` روی همهٔ virtualها؛ virtual dtor در کلاس پایهٔ polymorphic
- [ ] `std::string_view`/`std::span` برای پارامترهای فقط-خواندنی
- [ ] `reserve`/`emplace_back` در حلقه‌های insert سنگین
- [ ] در بخش‌های concurrency: هر دادهٔ مشترک یا mutex یا atomic دارد
- [ ] exception برای استثنا، optional/expected برای شکست انتظارشده

## ضمیمه B — منابع ادامهٔ مسیر

- *C++ Core Guidelines* (Stroustrup & Sutter) — cppreference.com
- *Effective Modern C++* — Scott Meyers
- *C++ Concurrency in Action* — Anthony Williams
- cppreference.com — مرجع روزمرهٔ شما
- Compiler Explorer (godbolt.org) — دیدن کد assembly تولیدی برای فهم «zero-cost abstraction»
