# آموزش جامع زبان Go — به فارسی

> این سند یک دورهٔ کامل ۱۲ فصلی است: از فلسفهٔ Go و اولین برنامه تا concurrency، مدل حافظه، تست و idiom ها. همراه هر فصل، فایل‌های مثال مستقلی در پوشهٔ `examples/` وجود دارد که با `go run chNN_x.go` اجرا می‌شوند.

---

## فهرست

1. [Go چیست و فلسفهٔ آن](#فصل-۱-go-چیست-و-فلسفهٔ-آن)
2. [متغیرها، انواع داده و رشته‌ها](#فصل-۲-متغیرها-انواع-داده-و-رشتهها)
3. [کنترل جریان: if، for، switch و defer](#فصل-۳-کنترل-جریان)
4. [توابع](#فصل-۴-توابع)
5. [انواع ترکیبی: array، slice، map و struct](#فصل-۵-انواع-ترکیبی)
6. [متدها](#فصل-۶-متدها)
7. [interface ها](#فصل-۷-interface-ها)
8. [مدل حافظه و Garbage Collector](#فصل-۸-مدل-حافظه-و-garbage-collector)
9. [مدیریت خطا](#فصل-۹-مدیریت-خطا)
10. [Concurrency — قلب Go](#فصل-۱۰-concurrency)
11. [تست و ساختار پروژه](#فصل-۱۱-تست-و-ساختار-پروژه)
12. [Idiom ها و الگوهای طراحی](#فصل-۱۲-idiom-ها-و-الگوهای-طراحی)

---

# فصل ۱: Go چیست و فلسفهٔ آن

## ۱.۱ چرا Go اصلاً وجود دارد؟

Go (که گاهی Golang خوانده می‌شود) در سال ۲۰۰۷ داخل Google و توسط سه نفر متولد شد: **Rob Pike** (سابقهٔ Plan 9 و UTF-8)، **Ken Thompson** (خالق Unix و B) و **Robert Griesenberg**. این سه نفر از وضعیت زبان‌های موجود در Google خسته بودند: C++ با build های طولانی و پیچیدگی وحشتناک، Java با verbosity و وابستگی به VM، Python با کندی اجرا. آن‌ها زبانی خواستند که:

- **ساده** باشد — یک زبان را می‌توان در یک آخر هفته یاد گرفت؛ کل spec زبان فقط چند ده صفحه است (مقایسه کنید با هزاران صفحهٔ C++).
- **سریع compile شود** — به‌طوری که بین اجرای `go build` و دیدن خروجی، نفسِ تازه نکنید. سرعت compile به‌قدری جدی گرفته شد که خودِ Go «زبانی است که با scale شدن تعداد فایل‌ها هم کند نمی‌شود».
- **concurrency را به جزء اول‌급 زبان تبدیل کند** — نه thread های سنگین سیستم‌عامل، نه callback hell جاوااسکریپت، نه async/await رنگیِ رنگین‌کمانی (function coloration). فقط `go` keyword و channel.
- **یک ابزار استاندارد** — format، test، dependency، documentation همه در خود toolchain.

فلسفهٔ Go با یک جملهٔ معروف Rob Pike خلاصه می‌شود: **«سادگی، پرهیز از هوشمندی»** (clarity over cleverness). اگر کد Go شما «باحال» و dense است، احتمالاً اشتباه نوشته‌اید. Go عمداً ویژگی‌هایی که در زبان‌های دیگر منبع باگ هستند را ندارد:

- **inheritance و class وجود ندارد** → composition و embedding داریم.
- **exception وجود ندارد** → خطا یک مقدار (value) است.
- **implicit conversion تایپ وجود ندارد** → همه‌چیز صریح است.
- **operator overloading وجود ندارد** (به‌جز عملیات تعریف‌شدهٔ خود زبان).

Go در سال ۲۰۰۹ به‌صورت open-source منتشر شد و نسخهٔ ۱.۰ در ۲۰۱۲ با **تعهد سازگاری (compatibility promise)** معرفی شد: کدی که با Go 1 کار می‌کند، با همهٔ نسخه‌های 1.x کار خواهد کرد. همین تعهد است که Go را برای زیرساخت (Docker، Kubernetes، Prometheus، etcd، Terraform — همه با Go نوشته شده‌اند) به انتخاب اول تبدیل کرده است.

## ۱.۲ نصب

روش استاندارد روی لینوکس، دانلود tarball رسمی است (هرگز نسخهٔ repo توزیع خود را نصب نکنید؛ معمولاً قدیمی است):

```bash
# دانلود و نصب (آخرین نسخه را از go.dev/dl بگیرید)
wget https://go.dev/dl/go1.22.2.linux-amd64.tar.gz
sudo rm -rf /usr/local/go          # حذف نسخهٔ قبلی — مهم!
sudo tar -C /usr/local -xzf go1.22.2.linux-amd64.tar.gz

# اضافه‌کردن به PATH (در ~/.bashrc یا ~/.zshrc)
export PATH=/usr/local/go/bin:$PATH
export GOPATH=~/go                   # پیش‌فرض workspace (از Go 1.15 لازم نیست دست بزنید)

go version   # باید نسخه را چاپ کند
```

متغیرهای مهم محیط:

| متغیر | نقش |
|---|---|
| `GOROOT` | محل نصب Go (معمولاً لازم نیست ست کنید) |
| `GOPATH` | محل module cache و `go install` شده‌ها (پیش‌فرض `~/go`) |
| `GOOS` / `GOARCH` | cross-compile: `GOOS=windows GOARCH=amd64 go build` |

## ۱.۳ ابزارهای زبان

Go یک toolchain کامل دارد؛ هیچ ابزار third-party برای کارهای روزمره لازم نیست:

- **`go run main.go`** — compile و اجرا در یک قدم (برای development). فایل binary ساخته نمی‌شود (در temp می‌رود).
- **`go build`** — تولید executable. برای لینوکس یک فایل **static** و بدون وابستگی می‌سازد؛ کپی آن روی سرور کافی است.
- **`go mod init example.com/foo`** — ساخت ماژول (فایل `go.mod`). از Go 1.16 همهٔ پروژه‌ها باید module داشته باشند.
- **`gofmt` / `go fmt`** — قالب‌بندی کد. بحث و جدل روی قالب‌بندی ممنوع؛ همه با یک استایل می‌نویسند. `gofmt -l .` فایل‌های قالب‌نشده را لیست می‌کند.
- **`go vet`** — آنالیز استاتیک سبک؛ مشکلات مشکوک (مثل `Printf` با تعداد آرگومان اشتباه) را می‌گیرد.
- **`go test`** — اجرای تست‌ها (فصل ۱۱).
- **`go doc net/http.Handler`** — مستندات در ترمینال.

## ۱.۴ Hello World — خط به خط

```go
// ch01_hello.go — همان‌طور که در examples/ هست
package main // هر فایل Go با اعلام package شروع می‌شود؛ برای executable باید main باشد

import "fmt" // import یک package؛ compiler به این name در path نگاه نمی‌کند، به آخرین جزء بله

// تابع main نقطهٔ ورود برنامه است؛ پارامتر و خروجی ندارد (برخلاف C)
func main() {
        // tab برای تورفتگی — gofmt با tab قالب‌بندی می‌کند نه space
        fmt.Println("سلام، دنیا!")
}
```

نکات ساختاری مهم:

1. **`package main` + `func main()`** یعنی «این یک برنامهٔ اجرایی است». package های دیگر library هستند.
2. Go **بر اساس حروف اول (capitalization)** visibility را تعیین می‌کند: شناسه‌ای که با **حرف بزرگ** شروع شود (مثل `Println`) از بیرون package قابل دسترسی است (exported)؛ حرف کوچک یعنی private به آن package. این جای `public/private` keywords را می‌گیرد.
3. سمی‌کالن اجباری نیست — compiler خودش در انتهای خط مناسب درج می‌کند (قانون: اگر خط جدید با token ای شروع شود که می‌تواند ادامهٔ خط قبل باشد، سمی‌کالن درج می‌شود؛ همین قانون گاهی باعث می‌شود پرانتزِ باز را در انتهای خط بگذاریم).
4. تورفتگی با **tab** است و پرانتز باز در همان خط — چون gofmt این شکل را تحمیل می‌کند.

## ۱.۵ go.mod و ماژول‌ها

```bash
mkdir myapp && cd myapp
go mod init example.com/myapp   # فایل go.mod ساخته می‌شود
go run .                        # اجرای کل پکیجِ دایرکتوری فعلی
```

محتوای `go.mod` حداقلی:

```
module example.com/myapp

go 1.22
```

از Go 1.16 رفتار پیش‌فرض این است که import کردن پکیجی که در `go.mod` نیست، خطای build می‌دهد و باید با `go mod tidy` اضافه شود. در این بستهٔ آموزشی **هیچ وابستگی خارجی نداریم** تا همه‌چیز آفلاین کار کند.

---

# فصل ۲: متغیرها، انواع داده و رشته‌ها

## ۲.۱ اعلام متغیر: دو راه

Go دو شکل اصلی دارد:

```go
var name string = "Gopher"  // کامل: var + نام + نوع + مقدار
var age = 30                // نوع از مقدار استنتاج (inference) می‌شود → int
count := 42                 // short declaration — فقط داخل تابع!
```

قانون `:=` (short variable declaration):

- فقط **داخل تابع** مجاز است (در سطح package نه).
- همیشه حداقل یک متغیر **جدید** در سمت چپ باید باشد:

```go
x, y := 1, 2
x, z := 3, 4   // مجاز: z جدید است؛ x فقط مقدار جدید می‌گیرد (redeclare فقط با هم‌زمانی declare جدید)
```

## ۲.۲ انواع پایه

| گروه | انواع |
|---|---|
| عدد صحیح | `int`, `int8/16/32/64`, `uint…`, `uintptr` — `int` در 64bit سیستم 64bit است |
| ممیز شناور | `float32`, `float64` — همیشه پیش‌فرض `float64` |
| اعداد مختلط | `complex64`, `complex128` (کاربرد علمی) |
| بولی | `bool` — صریح؛ در Go هیچ تبدیل implicit بین `bool` و عدد نیست |
| رشته | `string` — دنباله‌ای immutable از **byte های UTF-8** |
| بایت/کاراکتر | `byte` (نام مستعار `uint8`)، `rune` (نام مستعار `int32` = یک code point یونیکد) |

## ۲.۳ Zero Value — مقدار صفرِ مفید

Go متغیر بدون مقدار اولیه را «آشغال» (garbage) نمی‌گذارد؛ هر نوع یک **zero value** مشخص دارد:

| نوع | zero value |
|---|---|
| عددی | `0` |
| `bool` | `false` |
| `string` | `""` (رشتهٔ خالی) |
| pointer / function / interface / slice / map / channel | `nil` |

این تصمیم طراحی عمدی و قدرتمند است: در Go معمولاً می‌توان شیء را بدون constructor ساخت و «همین حالا» استفاده کرد — به این موضوع در فصل ۱۲ (zero value مفید) برمی‌گردیم.

```go
// ch02_zero.go — مقدارهای صفر
var (
        i  int
        s  string
        b  bool
        p  *int
        sl []int
        m  map[string]int
)
fmt.Println(i, s, b, p, sl, m)
// خروجی: 0  false <nil> [] map[]
```

## ۲.۴ تبدیل نوع: همیشه صریح

Go **هیچ تبدیل implicit ندارد**؛ نه `int` به `float64`، نه هیچ. باید cast کنید:

```go
var i int = 42
var f float64 = float64(i)      // صریح — بدون float64(i) خطای compile
var u uint = uint(f)

// دام معروف: تبدیل float به int برش می‌زند (truncate)، round نمی‌کند
fmt.Println(int(3.9)) // → 3
```

تبدیل رشته‌ها هم جالب است:

```go
s := "hello"
b := []byte(s)     // رشته به slice بایت — برای I/O رایج است
r := []rune(s)     // رشته به slice کاراکتر — برای پردازش متن فارسی/یونیکد
s2 := string(r)    // برعکس
string(42)         // ⚠️ این "42" نیست! کاراکتر یونیکدِ شمارهٔ 42 یعنی "*" می‌سازد
strconv.Itoa(42)   // این است که "42" می‌سازد
```

## ۲.۵ const و iota

ثابت‌ها در compile-time تعیین می‌شوند و `:=` ندارند:

```go
const Pi = 3.14159
const (
        StatusOK = 0
        StatusError = 1
)
```

`iota` یک شمارندهٔ داخل `const` block است که در هر خط (نه هر استفاده) یکی اضافه می‌شود — ابزار ساختن enum های واقعی:

```go
// ch02_const.go
type Weekday int

const (
        Sunday Weekday = iota // 0
        Monday                // 1 — نوع و عبارتِ خط قبل تکرار می‌شوند
        Tuesday               // 2
        Wednesday
        Thursday
        Friday
        Saturday
)

// الگوی قدرتمند bit flag:
const (
        FlagRead = 1 << iota // 1  (0001)
        FlagWrite            // 2  (0010)
        FlagExec             // 4  (0100)
)
perm := FlagRead | FlagWrite // 3
```

## ۲.۶ رشته‌ها: immutable و UTF-8

سه حقیقت که هر Gopher باید بداند:

1. **رشته immutable است** — `s[0] = 'H'` خطای compile است. هر «تغییر» رشته یعنی رشتهٔ جدید.
2. **رشته دنباله‌ای از byte های UTF-8 است**، نه کاراکتر. `len("سلام")` برابر **۸** است (هر حرف فارسی ۲ بایت)، نه ۴!
3. **index کردن `s[i]` یک byte می‌دهد**، نه یک کاراکتر. برای کاراکتر واقعی باید `rune` و `for range` استفاده کنید:

```go
// ch02_strings.go
s := "سلام Go"

fmt.Println(len(s))        // 10 → 4 حرف فارسی×2byte + فاصله + G + o
fmt.Println(s[0])          // 216 (بایت اول «س») — عدد، نه حرف!

for i, r := range s {      // for range روی rune ها حرکت می‌کند
        fmt.Printf("%d:%q ", i, r)
}
// i ایندکسِ بایتِ شروعِ هر کاراکتر است؛ 0:س 2:ل 4:ا 6:م 8: ' ' 9:'G' 10:'o'

rs := []rune(s)
fmt.Println(len(rs))       // 7 → تعداد کاراکترها
fmt.Println(string(rs[0])) // «س»

// انجمن/برش رشته (slicing) بر اساس بایت است:
fmt.Println(s[:4]) // «سال» — برش وسط کاراکتر ممکن است خروجی خراب بدهد؛ مراقب باشید
```

پکیج‌های کلیدی: `strings` (Contains، Split، Builder)، `strconv` (Itoa، Atoi، ParseInt)، `unicode/utf8` (RuneCountInString).

---

# فصل ۳: کنترل جریان

## ۳.۱ if با initializer

شکل عمومی:

```go
if x > 10 {
        // ...
} else if x > 5 {
        // ...
} else {
        // ...
}
```

قوس لازم نیست و Go حتی `else if` را بدون قوس می‌پسندد. اما ویژگی منحصربه‌فرد، **initializer در همان خط** است:

```go
// متغیر val فقط در scope همین if/else زنده است — بیرون آن دیده نمی‌شود
if val := compute(x); val > 100 {
        fmt.Println("بزرگ:", val)
} else {
        fmt.Println("کوچک:", val)
}
```

این الگو idiom استاندارد Go است — مخصوصاً وقتی خروجی تابع را با `err` چک می‌کنیم:

```go
if err := doSomething(); err != nil {
        return err
}
```

## ۳.۲ for — تنها حلقهٔ زبان

Go سه شکل `for` دارد و `while` ندارد چون نیازی نیست:

```go
// ۱) شکل کامل C-like
for i := 0; i < 10; i++ { ... }

// ۲) شکل while
n := 1
for n < 100 {          // فقط condition
        n *= 2
}

// ۳) حلقهٔ بی‌نهایت
for {
        break
}

// ۴) for range — روی slice/map/string/channel
for i, v := range slice { ... }
for k, v := range myMap { ... }
for _, v := range "Go" { ... } // v از نوع rune
```

نکته‌های `range`:

- متغیرهای `i` و `v` در هر iteration **کپی** می‌شوند (Go 1.22+ هر iteration متغیر جدید می‌سازد؛ در نسخه‌های قدیمی دام closure معروف `for` وجود داشت).
- اگر index لازم نیست: `for _, v := range xs`.
- اگر فقط کلید: `for k := range m`.

## ۳.۳ switch — بدون fallthrough

تفاوت بزرگ با C: در Go هر `case` به‌طور خودکار `break` می‌شود؛ **fallthrough وجود ندارد** مگر با keyword صریح `fallthrough` (که به‌ندرت لازم می‌شود):

```go
// ch03_switch.go
switch day {
case "sat", "sun": // چند مقدار در یک case
        fmt.Println("آخر هفته")
case "mon":
        fmt.Println("شروع هفته")
        fallthrough // به case بعدی می‌ریزد — عمداً و صریح
case "tue":
        fmt.Println("روز کار")
default:
        fmt.Println("سایر")
}

// switch بدون عبارت = جایگزین تمیز if/else های طولانی:
switch {
case score >= 90:
        grade = "A"
case score >= 50:
        grade = "B"
default:
        grade = "F"
}

// switch با initializer — مثل if:
switch v := compute(); v {
case 1, 2:
        // ...
}
```

**Type switch** — برای کشف نوعِ dynamic داخل interface (در فصل ۷ عمیق‌تر):

```go
switch v := any.(type) {
case int:
        fmt.Println("عدد:", v)
case string:
        fmt.Println("رشته:", v)
case []byte:
        fmt.Println("بایت‌ها:", v)
default:
        fmt.Printf("نوع ناشناخته: %T\n", v)
}
```

## ۳.۴ defer — به تعویق انداختن تا پایان تابع

`defer` یک call را ثبت می‌کند تا **زمان return شدن تابع** (هر مسیر return، حتی panic!) اجرا شود. کاربرد اصلی: **cleanup تضمین‌شده** — بستن فایل، unlock کردن mutex، بستن connection:

```go
// ch03_defer.go
func readFile(path string) error {
        f, err := os.Open(path)
        if err != nil {
                return err // بدون نگرانی برای بستن
        }
        defer f.Close() // بسته شدن تضمین شده — تا آخرِ عمرِ تابع

        data := make([]byte, 100)
        if _, err := f.Read(data); err != nil {
                return err // f.Close() اینجا هم اجرا خواهد شد
        }
        return nil      // باز هم f.Close() اجرا می‌شود
}
```

قوانین مهم `defer`:

1. **آرگومان‌های call با defer شده در لحظهٔ defer ارزیابی می‌شوند**، نه در لحظهٔ اجرا:

```go
i := 1
defer fmt.Println(i) // «1» چاپ می‌شود، چون i الان ارزیابی شد
i = 2
```

2. **defer ها LIFO اجرا می‌شوند** (مثل stack) — آخرین defer اول اجرا می‌شود:

```go
defer fmt.Println("اول") // سوم اجرا
defer fmt.Println("دوم") // دوم اجرا
defer fmt.Println("سوم") // اول اجرا
// خروجی: سوم / دوم / اول
```

3. `defer` روی method call یعنی **receiver و آرگومان‌ها همان لحظه ارزیابی می‌شوند** — این همان چیزی است که `defer mu.Unlock()` را درست کار می‌کند حتی اگر بعدش pointer عوض شود.
4. حلقه + defer = **نشتی منابع** تا پایان تابع! defer داخل حلقه تا return تابع جمع می‌شود:

```go
for _, path := range files {
        f, _ := os.Open(path)
        defer f.Close() // ⚠️ همه تا پایان تابع باز می‌مانند
        // راه درست: بدنهٔ حلقه را به تابع جدا ببرید
}
```

5. با closure می‌توان ارزیابی را به لحظهٔ اجرا برد: `defer func() { fmt.Println(i) }()` — این «2» چاپ می‌کند.

---

# فصل ۴: توابع

## ۴.۱ مقادیر بازگشتی چندگانه — و idiom (v, err)

شاخص‌ترین ویژگی امضای توابع Go:

```go
func divide(a, b float64) (float64, error) {
        if b == 0 {
                return 0, errors.New("تقسیم بر صفر")
        }
        return a / b, nil
}

// الگوی مصرف — به بلوک‌های try/catch عمیق تبدیل نمی‌شود:
res, err := divide(10, 2)
if err != nil {
        return err // خطا را به بالا پاس بده (فصل ۹)
}
fmt.Println(res)
```

`_` (blank identifier) برای discard:

```go
_, err := divide(1, 2) // فقط خطا را می‌خواهیم
res, _ := divide(1, 2) // فقط نتیجه — نادیده‌گرفتن err آدم را می‌کشد؛ نکنید!
```

## ۴.۲ Named return values

می‌توان به خروجی‌ها نام داد؛ Go در ابتدای تابع آن‌ها را با zero value مقداردهی می‌کند و `return` خالی (naked return) آخرین مقدارشان را برمی‌گرداند:

```go
func split(sum int) (x, y int) {
        x = sum * 4 / 9
        y = sum - x
        return // naked return — x و y برگردانده می‌شوند
}
```

مصرف واقعی named returns: **مستندسازی** خروجی‌های هم‌نام در godoc و تغییر مقدار خروجی داخل `defer`:

```go
func do() (result int, err error) {
        defer func() {
                if r := recover(); r != nil {
                        err = fmt.Errorf("panic رخ داد: %v", r) // مقدار خروجی err را بعد از panic تنظیم می‌کنیم
                }
        }()
        ...
}
```

هشدار: naked return های زیاد خوانایی را پایین می‌آورند؛ فقط در توابع کوتاه.

## ۴.۳ Variadic functions

آخرین پارامتر می‌تواند تعداد دلخواه آرگومان بگیرد — در واقع یک slice است:

```go
// ch04_variadic.go
func sum(nums ...int) int { // nums از نوع []int است
        total := 0
        for _, n := range nums {
                total += n
        }
        return total
}

sum(1, 2, 3)          // 6
sum()                 // 0 — slice خالی
nums := []int{4, 5}
sum(nums...)          // 9 — «پخش» slice به آرگومان‌ها
```

نمونه‌های معروف stdlib: `fmt.Println(a ...any)`، `append(slice, elems...)`.

## ۴.۴ تابع به‌عنوان مقدار — و closure

در Go تابع «مردم اول‌کلاس» است: می‌توان آن را در متغیر گذاشت، پاس داد و برگرداند. تابعی که متغیرهای بیرونی را «به اسارت می‌گیرد» **closure** نام دارد:

```go
// ch04_closure.go
func makeCounter() func() int {
        count := 0            // این متغیر توسط closure زنده نگه داشته می‌شود
        return func() int {
                count++           // دسترسی و تغییر متغیر محصور
                return count
        }
}

c1 := makeCounter()
c2 := makeCounter()
c1() // 1
c1() // 2 — هر closure روی «count» خودش کار می‌کند
c2() // 1 — مستقل از c1
```

closure ها در Go همه‌جا هستند: callback های `http.HandleFunc`، predicate های `sort.Slice`، goroutine ها:

```go
sort.Slice(users, func(i, j int) bool {
        return users[i].Age < users[j].Age
})
```

## ۴.۵ init و ترتیب اجرای برنامه

قبل از `main`، Go مقداردهی package level variables و توابع `init()` را اجرا می‌کند:

```go
var config = loadConfig() // ۱) متغیرهای package (به ترتیب وابستگی)

func init() {
        // ۲) init های هر package — فقط یک بار، به ترتیب import
        // کاربرد: ثبت plugin، sanity check، setup لاگر
}

func main() { /* ۳) نقطهٔ شروع */ }
```

ترتیب کلی: متغیرها/`init` پکیج‌های import شده (به ترتیب وابستگی، عمق اول) ← … ← `main`. چند `init` در یک فایل به ترتیب نوشته شدن اجرا می‌شوند. هر package فقط یک بار init می‌شود حتی اگر چند جا import شود (import cycle = خطای compile — dependency ها باید DAG باشند).

---

# فصل ۵: انواع ترکیبی

## ۵.۱ array — نوع ثابتِ به‌ندرت مستقیم استفاده‌شده

array در Go **طولش قسمتی از نوعش است**: `[3]int` و `[4]int` دو نوع متفاوت‌اند:

```go
var a [3]int              // [0 0 0] — zero value
b := [3]int{1, 2, 3}
c := [...]int{1, 2, 3, 4} // طول از تعداد عناصر استنتاج می‌شود → [4]int
```

array **مقداری (value)** است: assign و پاس‌کردن، کل محتوایش را کپی می‌کند. همین وابستگی به طول + کپی‌شدن باعث می‌شود در عمل تقریباً همیشه **slice** استفاده کنیم؛ array بیشتر به‌عنوان building block زیر slice و برای سایزهای ثابت (مثل `[32]byte` در crypto) دیده می‌شود.

## ۵.۲ slice — قدرتمندترین container زبان

slice یک **نمای (view)** روی یک array زیرین است؛ سه فیلد در header خود دارد:

```go
// ساختار درونی slice (runtime.slice):
type sliceHeader struct {
        Data unsafe.Pointer // اشاره‌گر به اولین عنصر قابل مشاهده
        Len  int            // تعداد عناصر فعلی — با len() می‌خوانیم
        Cap  int            // ظرفیت از Data تا انتهای array — با cap() می‌خوانیم
}
```

نتیجه‌های عملی این ساختار:

- پاس‌دادن slice به تابع، **سه-word header را کپی می‌کند نه محتوا را** — ارزان است؛ اما تابع می‌تواند عناصر را تغییر بدهد (shared backing array).
- `s[i:j]` هدر جدیدی می‌سازد که Len و Data عوض می‌شود ولی با همان array زیرین share دارد — تغییر از طریق sub-slice دیده می‌شود.

```go
// ch05_slices.go
s := []int{1, 2, 3, 4, 5} // literal — این خودش slice است (array در shadow)
sub := s[1:4]             // [2 3 4] — share می‌کند
sub[0] = 99               // s[1] هم 99 شد!
fmt.Println(s)            // [1 99 3 4 5]
fmt.Println(len(sub), cap(sub)) // 3, 4 — ظرفیت تا انتهای backing array

// سه راه ساخت:
a := make([]int, 5)       // len=5, cap=5, همه صفر
b := make([]int, 0, 100)  // len=0, cap=100 — الگوی «buffer از قبل رزرو شده»
var c []int               // nil slice — len=0؛ append رویش کاملاً مجاز است!
c = append(c, 1)          // [1]
```

**مکانیزم رشد**: وقتی `append` به خروج از cap می‌رسد، runtime یک array جدید بزرگ‌تر (معمولاً ×۲ برای slice های کوچک؛ رشد کاهش‌یابنده برای بزرگ‌ها) می‌سازد، محتوا را کپی می‌کند و هدر را به آن می‌برد. یعنی:

```go
s := make([]int, 1)
s = append(s, 2) // ممکن است آدرس backing array عوض شده باشد
// ⚠️ دام بزرگ: sub-slice ای که قبل از append گرفته بودید، دیگر با s هم‌راستا نیست!
```

حذف امن عنصر (ترکیب دو append):

```go
s = append(s[:i], s[i+1:]...)  // حذف اندیس i (ترتیبِ بقیه حفظ می‌شود)
s[i] = s[len(s)-1]; s = s[:len(s)-1]  // حذف سریع بدون حفظ ترتیب
```

## ۵.۳ map — جدول hash

```go
// ساخت با make (روش توصیه‌شده) یا literal
ages := make(map[string]int)
ages["علی"] = 30

scores := map[string]int{   // literal
        "math": 19,
        "phys": 18,
}

// خواندن با «comma ok» — تشخیص موجود بودن کلید:
if age, ok := ages["علی"]; ok {   // بدون ok نمی‌شود فهمید «غایب» است یا «صفر»
        fmt.Println(age)
}

// حذف:
delete(scores, "math")

// nil map: خواندن OK (zero value)، نوشتن panic!
var m map[string]int
_ = m["k"] // مجاز — 0
// m["k"] = 1 // ⚠️ panic: assignment to entry in nil map
```

**دو حقیقت مهم دربارهٔ درونیات و رفتار map:**

1. ترتیب iteration **تضمین‌شده نامنظم** است — هر بار اجرای `for range` روی map ممکن است ترتیب متفاوتی بدهد. runtime عمداً شروع iteration را random می‌کند تا هیچ‌کس به ترتیب تکیه نکند. اگر ترتیب لازم است، کلیدها را در slice بریزید و `sort` کنید.
2. map ها **reference-like** هستند (در واقع اشاره‌گر به ساختار hmap دارند): پاس‌دادن map به تابع، همان map واقعی را تغییرپذیر می‌سازد — برخلاف slice که هدرش کپی می‌شود.
3. map برای کلید تایپهای **comparable** قابل استفاده است (تعداد اعضای interface و slice و map و function قابل مقایسه نیستند و کلید نمی‌شوند).

```go
// شمارش فراوانی کلمات — idiom رایج:
freq := make(map[string]int)
for _, w := range strings.Fields(text) {
        freq[w]++ // اگر کلید نبود، zero value صفر برمی‌گردد و ++ کار می‌کند!
}
```

## ۵.۴ struct

ساختار دادهٔ اصلی Go برای model کردن:

```go
// ch05_struct.go
type Task struct {
        ID    int
        Title string
        Done  bool
        tags  []string // فیلد کوچک = فقط داخل همین package
}

// ساخت — سه شکل:
t1 := Task{ID: 1, Title: "یادگیری Go", Done: false} // با نام فیلد — توصیه‌شده
t2 := Task{2, "تمرین", false}                      // posizional — شکننده، فقط برای literal های واضح
var t3 Task                                         // zero value: {0, "", false, nil}

t1.Done = true
p := &t1        // *Task — p.Done sugar برای (*p).Done است؛ dot با pointer خودکار dereference می‌شود
```

**anonymous struct** و struct های تو در تو:

```go
point := struct {
        X, Y int
}{X: 1, Y: 2}
```

## ۵.۵ Embedding — composition به‌جای inheritance

Go ارث‌بری ندارد؛ به‌جایش **embed** کردن یک struct، فیلدها و متدهایش را «تخت» می‌کند:

```go
// ch05_embed.go
type Engine struct {
        Power int
}

func (e Engine) Start() { fmt.Println("موتور روشن شد") }

type Car struct {
        Engine // embedded — بدون نام فیلد؛ نام فیلدِ ضمنی = نام نوع
        Brand string
}

c := Car{Engine: Engine{Power: 300}, Brand: "Pride"}
fmt.Println(c.Power)  // 300 — فیلد Engine از طریق Car بی‌واسطه دیده می‌شود (promotion)
c.Start()             // متدها هم promote می‌شوند
c.Engine.Start()      // همچنان مسیر صریح هم هست

// ⚠️ override: اگر Car خودش Start داشته باشد، c.Start() آن را صدا می‌زند —
// این override واقعی نیست؛ فقط shadowing در سطح اول است.
```

تفاوت با inheritance: embedding **رابطهٔ is-a نمی‌سازد**؛ Car یک Engine *دارد* (has-a) و در صورت نیاز می‌توان به‌صورت صریح `c.Engine` را جایگزین/دوباره استفاده کرد. ارث چندسطحِ وابسته و مشکل fragile base class از این طریق حذف شده است. Embedding روی interface ها هم کار می‌کند (فصل ۷).

## ۵.۶ مقایسهٔ struct ها

اگر **همهٔ فیلدهای** struct comparable باشند، خود struct هم با `==` قابل مقایسه است (مقایسهٔ فیلد‌به‌فیلد). اگر فیلد slice/map/function داشته باشد، struct دیگر با `==` قابل مقایسه نیست و باید با `reflect.DeepEqual` یا مقایسهٔ فیلدبه‌فیلد کار کنید:

```go
type Point struct{ X, Y int }
p1, p2 := Point{1, 2}, Point{1, 2}
fmt.Println(p1 == p2) // true

type Bad struct{ S []int }
// Bad{nil} == Bad{nil} // خطای compile: slices not comparable
```

نکتهٔ idiom: اگر قرار است struct به‌عنوان map key استفاده شود یا با == مقایسه شود، فیلدهای غیر comparable (slice/map) نگذارید؛ یا یک `Compare` method بنویسید.

---

# فصل ۶: متدها

## ۶.۱ تعریف متد — receiver

متد تابعی است با یک «آرگومان ویژهٔ» اول به نام receiver:

```go
type Rect struct{ W, H float64 }

// (r Rect) = value receiver — r یک «کپی» از Rect است
func (r Rect) Area() float64 {
        return r.W * r.H
}

// (r *Rect) = pointer receiver — r اشاره‌گر به اصل است
func (r *Rect) Scale(f float64) {
        r.W *= f // تغییر روی اصل اثر می‌گذارد
}
```

## ۶.۲ value receiver vs pointer receiver — قانون

این مهم‌ترین تصمیم در طراحی متدهاست:

| | value receiver | pointer receiver |
|---|---|---|
| داخل متد | کپی مستقل | اصل شیء |
| تغییر فیلد | بیرون دیده **نمی‌شود** | بیرون دیده **می‌شود** |
| هزینهٔ call | کپی کل struct (بزرگ = گران) | یک آدرس (۸ بایت) |
| در method set | فقط `T` | هم `T` هم `*T` |

قانون رایج جامعهٔ Go: **اگر هر جای struct یک pointer receiver دارد، همه را pointer کنید** (یکدستی). و این موارد **حتماً pointer**:

- متد باید state را تغییر بدهد (mutator).
- struct بزرگ است (کپی گران).
- field خودش pointer یا struct سنگین است.

value receiver مناسب وقتی: type کوچک/immutable است (مثل `time.Time` که value receiver دارد و copy-safe است).

## ۶.۳ Method sets — و connection به interface

مجموعهٔ متدهای قابل مشاهده روی `T` و `*T` فرق دارد:

- method set of `T` شامل متدهای **value receiver فقط**
- method set of `*T` شامل **هر دو**

نتیجه: اگر `Scale` روی `*Rect` تعریف شده باشد، فقط `*Rect` «Scaler» را ارضا می‌کند، نه `Rect`. اما Go در فراخوانی مستقیم (`r.Scale(2)` با r از نوع value) خودش آدرس می‌گیرد (auto-address) — مشکل فقط در جای‌گذاری در interface خودش را نشان می‌دهد. و برعکس، ذخیرهٔ pointer در interface یعنی متدهای value هم دیده می‌شوند.

```go
type Scaler interface{ Scale(float64) }

var s Scaler = &r // ✓ چون Scale با pointer receiver است
// var s Scaler = r // ✗ compile error: r (value) متد Scale را در method set ندارد
```

## ۶.۴ متدها روی هر نوعی — حتی slice و int

برخلاف زبان‌های class-based، می‌توان متد روی **هر named type محلی** تعریف کرد:

```go
type Celsius float64

func (c Celsius) ToF() Fahrenheit { return Fahrenheit(c*9/5 + 32) }

type IntQueue []int
func (q *IntQueue) Push(v int) { *q = append(*q, v) }
```

نمونه‌های معروف stdlib: `[]byte` متد `Read` ندارد ولی `bytes.Buffer` دارد؛ `time.Duration` پر از متدهاست. قید: نوع باید **در همین package** تعریف شده باشد (نمی‌توان روی `string` خام یا `int` stdlib متد زد).

## ۶.۵ embedding متد در عمل — «وارونگی» بدون interface

ترکیب فصل ۵ و ۶: embed یک interface در struct، فقط بخشی از method set را به «ارث» می‌برد و بقیه را به مقدار runtime واگذار می‌کند — این الگو پایهٔ middleware های http است:

```go
type Handler interface { ServeHTTP(ResponseWriter, *Request) }

type LoggingHandler struct {
        Handler // embedded interface — هرچیزی که Handler را ارضا کند
}

func (l LoggingHandler) ServeHTTP(w ResponseWriter, r *Request) {
        log.Println("before:", r.URL.Path)
        l.Handler.ServeHTTP(w, r) // delegate به مقدار درونی
        log.Println("after")
}
```

همین الگو در پروژهٔ restapi این بسته برای middleware ها استفاده شده است.

---

# فصل ۷: interface ها

## ۷.۱ رضایت implicit — مهم‌ترین تصمیم طراحی Go

در Java باید بنویسید `class MyList implements List`. در Go interface ** implicitly** ارضا می‌شود: اگر نوعی همهٔ متدهای interface را داشته باشد، خودکار آن interface است — بدون اعلام. هیچ کلمهٔ کلیدی `implements` وجود ندارد.

مزیت‌های عملی:

- interface ها را **بعد از** پیاده‌سازی می‌توان تعریف کرد (حتی در پکیج مصرف‌کننده — فصل ۱۲).
- decoupling بدون زنجیر وابستگی: package شما فقط چیزی که واقعاً لازم دارد را «می‌خواهد».

```go
type Speaker interface {
        Speak() string // فقط امضا؛ نه بدنه، نه فیلد
}

type Dog struct{}
func (d Dog) Speak() string { return "هاپ هاپ" }

type Robot int
func (r Robot) Speak() string { return "بوق" }

func Introduce(s Speaker) { // هر دو Dog و Robot قابل پاس‌دادن هستند
        fmt.Println(s.Speak())
}
```

## ۷.۲ interface value درونی — دو کلمه‌ای

متغیر interface در حافظه **دو قسمت** دارد:

```
+----------------+------------------+
|  type pointer  |   value pointer  |
+----------------+------------------+
```

- **dynamic type**: نوع واقعیِ ذخیره‌شده در لحظه.
- **dynamic value**: اشاره‌گر به دادهٔ آن نوع (یا خود داده برای انواع کوچک).

مقداردهی `var s Speaker = Dog{}` یعنی: dynamic type = `Dog`، dynamic value = یک `Dog` کپی‌شده. صدا زدن `s.Speak()` در واقع dispatch به متد مربوط به dynamic type است.

نکته: مقدار داخل interface **کپی** می‌شود و قابل تغییر نیست (interface خودش متد setter ندارد) — برای تغییر state باید خودِ مقدار یک pointer باشد.

## ۷.۳ nil interface vs typed nil — دام معروف

این معروف‌ترین باگ Go است؛ آن را درست بفهمید:

- **nil interface**: هر دو قسمت صفرند. صدا کردن هر متدی روی آن → **runtime panic**.
- **typed nil**: dynamic type ست شده، ولی value pointer آن nil.

```go
// ch07_nil.go — دام!
type MyErr struct{}
func (e *MyErr) Error() string { return "خطای من" }

func do(fail bool) error {
        var e *MyErr          // nil pointer از نوع *MyErr
        if fail {
                e = &MyErr{}
        }
        return e // ⚠️ همیشه non-nil interface برمی‌گرداند!
        // وقتی e==nil است: interface = (type=*MyErr, value=nil) — نه nil خالص!
}

func main() {
        err := do(false)
        fmt.Println(err)            // <nil> چاپ می‌شود — چون Error() با receiver nil…
        fmt.Println(err == nil)     // false!! چون dynamic type ست است
}
```

توضیح: مقایسهٔ `err == nil` فقط وقتی true است که **هر دو** فیلد interface صفر باشند. چون تابع ما نوع را «در interface گذاشته»، نتیجه false است — با اینکه مقدار nil است. اصلاح idiom: همیشه **صریح nil برگردانید**:

```go
func do(fail bool) error {
        var e *MyErr
        if fail {
                e = &MyErr{}
                return e // اینجا عمداً غیر-nil
        }
        return nil // ✅ nil خالص — بدون type
}
```

## ۷.۴ type assertion و type switch

برای استخراج dynamic type از interface:

```go
var i any = "hello"

// assertion:
s := i.(string)        // اگر نوع نبود → panic
s, ok := i.(string)    // comma-ok: بدون panic — الگوی امن

// switch روی نوع:
// ch07_typeswitch.go
func describe(i any) {
        switch v := i.(type) {
        case nil:
                fmt.Println("nil")
        case int:
                fmt.Println("int با مقدار", v)
        case string:
                fmt.Println("string با طول", len(v))
        case error:
                fmt.Println("error:", v.Error())
        default:
                fmt.Printf("نوع نامعلوم %T\n", v)
        }
}
```

`any` (از Go 1.18) نام مستعار `interface{}` است — interface خالی که «هر چیزی» را می‌پذیرد (هر نوعی حداقل صفر متد را ارضا می‌کند).

## ۷.۵ interface کوچک بهتر — و io.Reader/io.Writer

قانون طلایی: **interface را در مصرف‌کننده تعریف کن و کوچک نگه دار**. کوچک‌ترین interface ممکن یک‌متدی است و stdlib Go از این ایده سرشار است:

```go
type Reader interface { Read(p []byte) (n int, err error) }
type Writer interface { Write(p []byte) (n int, err error) }
type Closer interface { Close() error }
```

قدرت این کار: `io.Copy(dst, src)` با هر ترکیبی از فایل/شبکه/حافظه/کامپرس کار می‌کند چون فقط `Reader` و `Writer` «می‌خواهد». `fmt.Fprintf(w, ...)` هر Writer — حتی یک struct از خود شما — را می‌پذیرد:

```go
// ch07_writer.go — پیاده‌سازی Writer دلخواه
type CountingWriter struct{ N int }
func (cw *CountingWriter) Write(p []byte) (int, error) {
        cw.N += len(p)
        return len(p), nil
}

cw := &CountingWriter{}
fmt.Fprintf(cw, "سلام %s", "Go") // cw.N = تعداد بایت‌های نوشته‌شده
```

ترکیب embedding interface ها استاندارد است: `io.ReadWriter = Reader + Writer`، `io.ReadCloser` و… — نتیجه: system ای composable بدون یک بار دست‌بردن به پیاده‌سازی‌ها.

## ۷.۶ معیار عملی: کی interface بنویسم؟

- وقتی **چند پیاده‌سازی** واقعی وجود دارد یا خواهد بود (mock برای تست!).
- وقتی می‌خواهید فقط بخشی از رفتار یک type را «ببینید» (مثل Reader).
- interface «تخمین مازاد» نسازید: package ای که فقط یک پیاده‌سازی دارد و interface فقط برای «آینده» تعریف شده، معمولاً یعنی interface اضافه — تا نیاز واقعی پیدا نشده.

---

# فصل ۸: مدل حافظه و Garbage Collector

## ۸.۱ stack vs heap

هر goroutine یک stack خودش را دارد که شروع کوچکی دارد (~8KB) و به‌صورت پویا رشد می‌کند (کپی به محل بزرگ‌تر — ارزان چون هر goroutine به تنهایی stack دارد). متغیرهای محلی معمولاً روی stack می‌روند: تخصیص/آزادسازی تقریباً رایگان (حرکت یک pointer).

اما اگر عمر متغیر بعد از return تابع ادامه پیدا کند (به callers بیرون فرار کند)، runtime آن را روی **heap** می‌گذارد — این تصمیم **escape analysis** در compile-time گرفته می‌شود. heap تخصیصش هزینه دارد (bookkeeping، فشار روی GC) ولی عمر داده مستقل از scope است.

## ۸.۲ دیدن تصمیم compiler با `-gcflags="-m"`

```bash
$ go build -gcflags="-m" ./...
./main.go:12:9: &x escapes to heap
./main.go:15:13: make([]int, 100) does not escape
```

```go
// ch08_escape.go
func stackAlloc() int {
        x := 42          // محلی ساده — روی stack
        return x         // با مقدارش برمی‌گردد؛ خود x نیازی به heap ندارد
}

func heapAlloc() *int {
        x := 42
        return &x        // اشاره‌گر به محلی بیرون تابع «فرار» می‌کند
        // compiler: &x escapes to heap → x روی heap ساخته می‌شود
}

func stackSlice() int {
        s := make([]int, 8) // backing array می‌تواند روی stack بماند
        s[0] = 1
        return s[0]
}

func heapSlice() []int {
        s := make([]int, 8) // اگر s به بیرون برگردد → escape
        return s
}
```

نکتهٔ مهم: escape analysis به **سیاق** نگاه می‌کند نه فقط syntax؛ اگر تابعی inline شود و اشاره‌گر escape نکند، تخصیص heap حذف می‌شود. interface ها و closure ها به‌طور طبیعی escape زیاد می‌سازند (مقدار باید تا زمان فراخوانی متد زنده بماند).

## ۸.۳ GC همزمان Go

GC زبان Go از نوع **tri-color mark & sweep** همزمان (concurrent) است:

- هر object یکی از سه رنگ: سفید (زباله)، خاکستری (در صف بررسی)، سیاه (زنده).
- GC با goroutine های همزمان با برنامه اجرا می‌شود (فقط micro-pause های کوتاه در شروع/پایان cycle) و root set (stack ها، global ها، register ها) را پیمایش و به‌رنگ‌آمیزی می‌کند.
- وقتی همهٔ reachable ها سیاه شدند، سفیدها (unreachable) جمع می‌شوند. برای مقابله با تغییر اشاره‌گرها حین پیمایش، از write barrier استفاده می‌شود.

از Go 1.8+ معمولاً STW (stop-the-world) زیر میلی‌ثانیه است؛ مشکل اصلی نه مکث، بلکه **CPU consumption و فشار allocation** است. پارامتر **GOGC** (env var یا debug.SetGCPercent): نسبت heap جدید به heap زندهٔ قبلی که GC را trigger می‌کند؛ پیش‌فرض 100 یعنی «وقتی heap دو برابر شد، جمع کن». `GOGC=off` غیرفعال؛ `GOGC=200` heap بزرگ‌تر اما GC کمتر؛ `GOMEMLIMIT` (Go 1.19+) سقف نرم حافظه برای container ها — ابزار شمارهٔ یک برای جلوگیری از OOM در k8s.

## ۸.۴ پیامدهای عملی برای performance

قواعد سرانگشتی که انجمن Go تجربه کرده:

1. **تخصیص کمتر = برنامهٔ سریع‌تر.** هر escape یعنی کار برای allocator و بعداً GC.
2. **مقدار برگردانید نه pointer** برای struct های کوچک: `func f() Point` هیچ تخصیص heap نمی‌خواهد؛ `*Point` احتمالاً می‌خواهد.
3. **اندازه‌ی از پیش معلوم → `make(n)` یا `make(0, n)`** بدهید تا append دوباره‌دوباره grow نکند (هر grow یک کپی کل است).
4. **بردارهای ورودی با buffer مشترک**: به API طراحی کنید که caller آرایه را بدهد (مثل `Read(p []byte)`).
5. قبل از بهینه‌سازی: **measure** با benchmark و pprof — فصل ۱۱.

## ۸.۵ sync.Pool — بازیافت اشیاء

برای اشیای سنگین که allocation شان گران است (buffer های بزرگ و موقت)، `sync.Pool` تخصیص‌های قبلی را نگه می‌دارد و دوباره استفاده می‌کند؛ در هر GC cycle پاک می‌شود:

```go
// ch08_pool.go — الگوی استاندارد استفاده از sync.Pool
var bufPool = sync.Pool{
        New: func() any {
                b := make([]byte, 0, 4096)
                return &b // pointer می‌گذاریم تا allocation روی stack ذخیره نشود (escape نکند در pool)
        },
}

func render() string {
        bp := bufPool.Get().(*[]byte)
        defer bufPool.Put(bp) // برگرداندن به pool — بعد از GC از بین می‌رود، درست است

        *bp = (*bp)[:0] // ریست طول — ظرفیت حفظ می‌شود
        *bp = append(*bp, "پردازش..."...)
        return string(*bp)
}
```

قوانین pool: همیشه `Get` را با `defer Put` جفت کنید؛ state حساس در pool نگذارید (ایمن نیست — بین GC ها پاک می‌شود و ممکن است از هر goroutine ای گرفته شود).

---

# فصل ۹: مدیریت خطا

## ۹.۱ خطا یک مقدار است

Go خطا را با exception مدل نمی‌کند؛ `error` یک interface معمولی است:

```go
type error interface {
        Error() string
}
```

هر تابعی که ممکن است شکست بخورد، error را به‌عنوان خروجی (قراردادی: آخرین خروجی) برمی‌گرداند و caller تصمیم می‌گیرد:

```go
func Parse(s string) (int, error) {
        n, err := strconv.Atoi(s)
        if err != nil {
                return 0, fmt.Errorf("ورودی %q معتبر نیست", s)
        }
        return n, nil
}
```

این سبک مزایای روشنی دارد: مسیر خطا در امضای تابع **explicit و در type system** است؛ خطاها «از تابع فراری» نیستند مثل exception هایی که سه لایه بالاتر ظاهر می‌شوند؛ و کنترل جریان ساده می‌ماند. هزینه‌اش کد تکراری `if err != nil` است — جامعهٔ Go این را بهای صراحت می‌داند.

## ۹.۲ sentinel error ها و errors.Is

برخی خطاهای معروف stdlib متغیرهای global هستند («sentinel»):

```go
var ErrNotExist = errors.New("record not found")

if err := Get(id); err != nil {
        if errors.Is(err, ErrNotExist) { // مقایسهٔ «زنجیره‌ای» — فقط == نیست
                // 404 برگردان
        }
}
```

`errors.Is` کل زنجیرهٔ wrap شده را با `==` مقایسه می‌کند؛ پس هرگز خطا را با `==` مستقیم مقایسه نکنید، چون ممکن است وسط زنجیره باشد.

## ۹.۳ custom error types و errors.As

وقتی باید **داده** همراه خطا باشد (کد وضعیت، context)، یک struct با متد `Error` بسازید:

```go
// ch09_errors.go
type ValidationError struct {
        Field   string
        Message string
}

func (e *ValidationError) Error() string {
        return fmt.Sprintf("فیلد %s نامعتبر: %s", e.Field, e.Message)
}

func validate(age int) error {
        if age < 0 {
                return &ValidationError{Field: "age", Message: "منفی است"}
        }
        return nil
}

// استخراج نوع خطا از زنجیره — errors.As:
err := validate(-5)
var ve *ValidationError
if errors.As(err, &ve) { // ⚠️ هدف باید pointer به نوع interface/error باشد
        fmt.Println("مشکل:", ve.Field)
}
```

## ۹.۴ wrapping با %w — زنجیرهٔ خطا

از Go 1.13 استاندارد wrapping با fmt هست:

```go
func loadConfig(path string) error {
        f, err := os.Open(path)
        if err != nil {
                return fmt.Errorf("باز کردن config: %w", err) // %w نه %v
        }
        // ...
}

// زنجیرهٔ نتیجه:
// «باز کردن config: open /etc/app.conf: no such file or directory»
// ولی errors.Is(err, fs.ErrNotExist) حالا true است — چون %w پیوند را حفظ کرده
```

فرق `%w` و `%v`: `%v` فقط متن را می‌چسباند و ارتباط تایپی قطع می‌شود؛ `%w` خطای درونی را در ساختار `fmt.wrapError` نگه می‌دارد تا `errors.Is/As` بتوانند پیمایشش کنند. قانون idiom: **متن خطای خودتان را به پیام خطای زیرین اضافه کنید نه اینکه جایگزینش کنید** (context اضافه شود، علت پایه حفظ شود) و `errors.Unwrap` برای بازکردن دستی زنجیره در دسترس است.

## ۹.۵ panic و recover — فقط برای غیرمنتظره‌ها

`panic` جریان را قطع می‌کند و stack را unwind می‌کند تا deferred ها اجرا شوند؛ اگر هیچ `recover` نباشد برنامه crash می‌کند. `recover` فقط داخل deferred closure کار می‌کند:

```go
// ch09_panic.go
func safeDiv(a, b int) (result int, err error) {
        defer func() {
                if r := recover(); r != nil {
                        err = fmt.Errorf("بازیابی از panic: %v", r)
                }
        }()
        return a / b, nil // اگر b==0 → panic: integer divide by zero
}
```

قانون جامعهٔ Go: panic برای **باگ و حالت غیرممکن** (آرگومان صریح فراخوان که منطقاً هرگز نباید nil باشد، invariant شکسته) — نه برای جریان عادی خطا. کتابخانه‌ها panic نمی‌کنند؛ برنامهٔ top-level (مثل HTTP handler) ممکن است با recover محافظت شود تا یک request، کل سرویس نکُشد — middleware ایی که در پروژهٔ ۲ همین کار را می‌کند.

مقایسه با exception: در Go خطای «منتظره» مقدار است و فقط حالت «ناممکن» panic می‌شود؛ در زبان‌های exception-based این دو مفهوم در هم اند.

## ۹.۶ الگوی complete: خطای زود، لایهٔ به لایه

```go
// خوانا: هر خطا همین‌جا مدیریت یا پاس می‌شود — تو در توِ try ها نیست
func process(path string) error {
        data, err := os.ReadFile(path)
        if err != nil {
                return fmt.Errorf("read %s: %w", path, err)
        }
        res, err := parse(data)
        if err != nil {
                return fmt.Errorf("parse %s: %w", path, err)
        }
        return persist(res)
}
```

---

# فصل ۱۰: Concurrency

> «Concurrency is about dealing with lots of things at once. Parallelism is about doing lots of things at once.» — Rob Pike

## ۱۰.۱ goroutine — سبک مثل تابع

goroutine تابعی است که هم‌زمان با بقیهٔ برنامه اجرا می‌شود — keyword `go`:

```go
go doWork()        // یک goroutine جدید؛ فوراً خط بعد اجرا می‌شود
go func() { ... }() // با closure هم رایج است
```

شروع یک goroutine حدود **۲-۴ KB** stack می‌گیرد (thread سیستم‌عامل ~1MB+). صدها هزار goroutine روی یک لپ‌تاپ عادی ممکن است.

اما قانون طلایی: **خروجی برنامه main منتظر goroutine ها نمی‌ماند**؛ وقتی `main` تمام شد همه چیز می‌میرد. برای هم‌گام‌سازی باید از channel / WaitGroup استفاده کنیم.

## ۱۰.۲ مدل scheduler — GMP

runtime Go scheduler خودش goroutine ها را روی تعداد کمی OS thread پخش می‌کند (به تعداد CPU به‌طور پیش‌فرض). سه مفهوم:

- **G** = goroutine
- **M** = machine = thread واقعی سیستم‌عامل
- **P** = processor = منبعِ مجوز اجرا (تعداد P = `GOMAXPROCS`)

scheduler یک cooperative scheduler بود که از Go 1.14 **preemptive** شد: هر goroutine بعد از ~10ms یا در نقطهٔ فراخوانی تابع، ممکن است قاپیده شود تا یکی starvation نکند. syscalls blocking مثل فایل، M را مشغول می‌گذارد و scheduler P را به M جدید می‌دهد؛ network I/O از netpoller (epoll) استفاده می‌کند و goroutine را تا آماده‌شدن data می‌خواباند.

## ۱۰.۳ channel — ارتباط با حافظهٔ مشترک نکن؛ ارتباط کن

شعار معروف: **«Don't communicate by sharing memory; share memory by communicating.»** channel یک صف type-safe است:

```go
// unbuffered — «rendezvous»: فرستنده تا گیرنده نیاید بلاک می‌شود
ch := make(chan int)

// buffered — تا پر شدن ظرفیت نرفته بلاک نیست
chb := make(chan int, 10)
```

عملیات و semantics — این جدول را حفظ کنید:

| عملیات | حالت عادی | مقدار nil | channel بسته |
|---|---|---|---|
| `ch <- v` | بلاک تا دریافت | **بلاک برای همیشه** | panic |
| `v := <-ch` | بلاک تا ارسال | **بلاک برای همیشه** | zero value فوری |
| `v, ok := <-ch` | — | بلاک | `ok=false` |
| `close(ch)` | آزادسازی گیرنده‌ها | panic | panic |

قوانین: **فقط فرستنده باید بسته کند** (گیرنده هرگز)؛ بستن اختیاری است و فقط برای «دیگر داده‌ای نمی‌آید» لازم است؛ `for v := range ch` تا بسته‌شدن و تخلیه می‌خواند.

```go
// ch10_channels.go
func produce(ch chan<- int) { // chan<- یعنی فقط send (directional)
        for i := 1; i <= 5; i++ {
                ch <- i
        }
        close(ch) // فرستنده می‌بندد — به گیرنده «تمام» را می‌گوید
}

func main() {
        ch := make(chan int)
        go produce(ch)
        for v := range ch { // تا close و تخلیه کامل
                fmt.Println(v)
        }
}
```

## ۱۰.۴ select — چندگانه‌سازی روی channel ها

`select` مثل `switch` ولی برای عملیات channel؛ **اولینِ آماده** اجرا می‌شود و اگر چندتا آماده باشند، **تصادفی** انتخاب می‌شود (منطق ضد-قحطی):

```go
// ch10_select.go
select {
case v := <-ch1:
        fmt.Println("از ch1:", v)
case ch2 <- 42:
        fmt.Println("به ch2 فرستادیم")
case <-time.After(2 * time.Second): // timeout — یک کانال که بعد از مدت سیگنال می‌دهد
        fmt.Println("تایم‌اوت!")
default: // اگر هیچ case آماده نباشد — بدون default بلاک می‌شود
        fmt.Println("فعلاً کاری نیست")
}
```

الگوی tick و timeout:

```go
ticker := time.NewTicker(500 * time.Millisecond)
defer ticker.Stop()
for range 5 {
        select {
        case <-ticker.C:
                fmt.Println("تیک")
        }
}
```

## ۱۰.۵ WaitGroup / Once / atomic — ابزارهای همگام‌سازی کلاسیک

```go
// ch10_waitgroup.go
var wg sync.WaitGroup
for _, url := range urls {
        wg.Add(1) // قبل از go — نه داخل goroutine (race با Wait)
        go func(u string) {
                defer wg.Done()
                fetch(u)
        }(url) // ⚠️ u را پاس بده؛ در Go<1.22 متغیر حلقه با هم share می‌شد
}
wg.Wait() // تا همه Done نکرده‌اند بلاک

// sync.Once — دقیقاً یک بار:
var once sync.Once
once.Do(initDB) // فقط اولین فراخوانی واقعاً اجرا می‌شود

// atomic — عملیات‌های lock-free برای یک متغیر:
var counter atomic.Int64
counter.Add(1) // امن بدون mutex — برای شمارندهٔ ساده
```

قواعد race: هر داده که از چند goroutine خوانده/نوشته می‌شود **یا** با channel/WaitGroup/mutex هم‌گام شود **یا** با `go run -race` کشفش کنید (race detector در runtime با الگوریتم vector-clock کار می‌کند). هرگز نگویید «این فقط یک int است»؛ race حتی روی int یعنی رفتار تعریف‌نشده (undefined behavior).

## ۱۰.۶ context — کنترل و cancellation

`context.Context` روش استاندارد عبور دادن cancel/timeout/deadline/metadata در طول call chain:

```go
// ch10_context.go
func worker(ctx context.Context, id int) {
        for {
                select {
                case <-ctx.Done(): // وقتی cancel یا timeout رخ بدهد این کانال بسته می‌شود
                        fmt.Printf("کارگر %d پایان: %v\n", id, ctx.Err())
                        return
                default:
                        time.Sleep(200 * time.Millisecond)
                        fmt.Printf("کارگر %d در حال کار\n", id)
                }
        }
}

func main() {
        ctx, cancel := context.WithTimeout(context.Background(), 1*time.Second)
        defer cancel() // همیشه cancel را فراخوانی کنید — آزادسازی منابع timer

        go worker(ctx, 1)
        <-ctx.Done()
}
```

- `context.Background()` ریشه؛ `context.WithValue` فقط برای metadata های request-scoped (نه پارامتر تابع!).
- قانون اول ctx: **اولین پارامتر تابع**، نامش `ctx`.
- `context.WithCancel` برای کنترل دستی؛ `WithDeadline` برای لحظهٔ قطعی. pattern استاندارد: `defer cancel()`.
- در HTTP سرور، `r.Context()` از هر request آماده است و با disconnect کلاینت، cancel می‌شود.

## ۱۰.۷ دام‌های شایع

**Deadlock** — runtime معمولاً می‌گیرد («all goroutines are asleep - deadlock!»):

```go
ch := make(chan int)
ch <- 1 // هیچ گیرنده نیست → بلاک ابدی؛ ولی اینجا main هم بلاک شده پس runtime panic می‌دهد
```

**Goroutine leak** — goroutine ای که هیچ‌وقت تمام نمی‌شود و memory/block نگه می‌دارد:

```go
func bad() {
        ch := make(chan int) // unbuffered
        go func() {
                ch <- compute() // اگر گیرنده cancel شود، این برای همیشه بلاک می‌ماند → leak
        }()
        select {
        case v := <-ch:
                use(v)
        case <-ctx.Done():
                return // ⚠️ goroutine بالا هنوز گیرِ send است
        }
}
// درمان: ch را buffered (make(chan int,1)) کن یا در مسیر exit هم دریافت کن
```

**Race** — دسترسی هم‌زمان بدون sync:

```bash
go test -race ./...   # race detector — در CI همیشه روشن
```

## ۱۰.۸ الگوهای واقعی

**Worker pool** — چند goroutine ثابت‌تعداد که job ها را از یک کانال مشترک می‌خورند:

```go
// ch10_workers.go
func workerPool(jobs <-chan Job, results chan<- Result, n int) {
        var wg sync.WaitGroup
        for range n { // Go 1.22+؛ در قدیمی‌تر: for i := 0; i < n; i++
                wg.Add(1)
                go func() {
                        defer wg.Done()
                        for j := range jobs { // تا بسته‌شدن jobs
                                results <- process(j)
                        }
                }()
        }
        wg.Wait()
        close(results) // وقتی همه کارگران تمام شدند، results هم بسته می‌شود
}
```

**Pipeline** — مراحل سری که هر کدام goroutine و channel دارد:

```go
gen → square → filter → main  // مثل لوله‌کشی داده؛ هر stage اصل «تک مالکیت» کانال را رعایت می‌کند
```

**Fan-in / Fan-out** — چند producer به یک merger (fan-in با select یا چند goroutine کپی‌کننده)؛ یک منبع به چند کارگر (fan-out). جهت‌گیری کانال ها (`chan<-` و `<-chan`) در امضای توابع این معاملات را مستند می‌کند.

---

# فصل ۱۱: تست و ساختار پروژه

## ۱۱.۱ go test — فایل‌های `_test.go`

تست Go در همان package (یا `package foo_test` برای تست black-box) و در فایل‌هایی که نامشان با `_test.go` تمام می‌شود قرار دارد. توابع با امضای `func TestXxx(t *testing.T)` اجرا می‌شوند:

```go
// math_test.go
func TestSum(t *testing.T) {
        got := Sum(2, 3)
        if got != 5 {
                t.Errorf("Sum(2,3) = %d; want 5", got)
        }
}
```

```bash
go test ./...          # همهٔ پکیج‌ها
go test -v ./...       # خروجی کامل هر تست
go test -run TestSum . # فیلتر بر اساس نام
go test -cover .       # پوشش (coverage) — با -coverprofile=cover.out + go tool cover -html
```

قواعد مهم شکست: `t.Errorf` (ادامه بده) در برابر `t.Fatalf` (همین تست را متوقف کن)؛ در تست‌های موازی `t.Parallel()`؛ setup/teardown با `t.Cleanup(func(){...})`.

## ۱۱.۲ table-driven tests — idiom ملی Go

به‌جای کپی توابع تست، «جدول cases» بسازید:

```go
// ch11 tests — در پروژه‌ها دیده می‌شود
func TestAdd(t *testing.T) {
        tests := []struct {
                name string
                a, b int
                want int
        }{
                {"positive", 1, 2, 3},
                {"negative", -1, -2, -3},
                {"zero", 0, 0, 0},
                {"mixed", -1, 1, 0},
        }
        for _, tt := range tests {
                t.Run(tt.name, func(t *testing.T) { // subtest — با -run TestAdd/mixed قابل انتخاب
                        if got := Add(tt.a, tt.b); got != tt.want {
                                t.Errorf("Add(%d,%d) = %d; want %d", tt.a, tt.b, got, tt.want)
                        }
                })
        }
}
```

## ۱۱.۳ benchmark و pprof

benchmark امضای `func BenchmarkXxx(b *testing.B)` دارد و بدنه باید `b.N` بار اجرا شود:

```go
func BenchmarkConcat(b *testing.B) {
        for b.Loop() { // Go 1.24+؛ قبلاً: for i := 0; i < b.N; i++
                s := "x"
                _ = s + "y"
        }
}
```

```bash
go test -bench=. -benchmem .   # ns/op و allocations/op را می‌بینید
```

pprof مفهومی: با `go test -cpuprofile` یا `import _ "net/http/pprof"` و endpoint `:6060/debug/pprof/`، پروفایل CPU/heap/goroutine می‌گیرید و با `go tool pprof` تحلیل می‌کنید. workflow استاندارد: benchmark → پیدا کردن hotspot → بهینه‌سازی → benchmark مجدد.

## ۱۱.۴ go vet و کیفیت

`go vet ./...` همیشه در CI اجرا شود — مجموعهٔ چک‌های compile-adjacent مثل فرمت‌های Printf اشتباه، lock کپی‌شده، struct tag نامعتبر. با `gofmt -l .` قالب را چک کنید. هر دو قبل از هر commit.

## ۱۱.۵ ساختار پروژه — cmd / internal / pkg

طرح استاندارد جامعهٔ Go:

```
myapp/
├── go.mod
├── cmd/
│   ├── server/main.go      # هر executable یک پوشه داخل cmd؛ فقط «چسب» است
│   └── cli/main.go
├── internal/               # ⭐ کامپایلر محافظت می‌کند: فقط همین module می‌تواند import کند
│   ├── store/store.go      # منطق واقعی اینجا
│   └── store/store_test.go
└── pkg/                    # کتابخانهٔ قابل import از بیرون (اگر واقعاً لازم است)
```

- `cmd/x/main.go` باید فقط flag parsing و wire-up باشد — منطق در `internal`.
- `internal` در عمق هر مسیر هم کار می‌کند (`a/internal/b` فقط برای `a/...`).
- خدای نکرده پکیج‌های `utils` نسازید؛ نام پکیج باید کارکردش را بگوید (`store`، `parser`).

## ۱۱.۶ go generate و lint

`go generate` برای تولید کد (مثل stringer) — directive در کامنت: `//go:generate stringer -type=Kind`. برای lint سختگیرانه‌تر جامعه از `golangci-lint` استفاده می‌کند (خارج از scope این بسته — فقط stdlib).

---

# فصل ۱۲: idiom ها و الگوهای طراحی

## ۱۲.۱ قواعد طلایی Go

۱. **interface را در مصرف‌کننده تعریف کن، نه تولیدکننده.** پکیجی که داده را «تحویل» می‌دهد، نیازی به اعلام interface ندارد؛ interface را جایی تعریف کنید که استفاده می‌شود — همان جا مشخص است کدام متد واقعاً لازم است، پس interface کوچک می‌ماند. نمونهٔ کلاسیک: stdlib `Reader` را در `io` تعریف نکرد که «همهٔ type ها را مجبور کند implement کنند»؛ بلکه مصرف‌کننده‌ها interface های خودشان را تعریف می‌کنند.

۲. **zero value مفید طراحی کن.** `var b bytes.Buffer` بدون init بلافاصله قابل استفاده است. `var mu sync.Mutex` بدون unlock هم امن است. تلاش کنید type های شما هم همین‌طور باشند: zero value = حالت خالیِ معتبر، نه حالت خرابی که تا constructor صدا نزنی panic می‌کند.

۳. **receiver ها را pointer بگیر** مگر دلیل قوی (type کوچک/immutable) داشته باشی؛ و هر struct را یکدست نگه دار.

۴. **خطا را زود return کن** («early return») — بدنهٔ تابع flat بماند، تو در توِ `else` ها نگیرد.

۵. **goroutine ownership**: هر goroutine یک مالک دارد که مسئول تولد و مرگش است — کانال‌ها را همان کسی می‌بندد که می‌فرستد؛ هر goroutine باید روشن باشد «چطور تمام می‌شود» (کلاس باگ goroutine leak).

۶. **package name را کوتاه و معنادار** بگیر؛ identifier های exported را با نام پکیج بخوان راحت: `store.New` خوب، `store.NewStore` تکراری.

۷. **don't import for side effects** جز برای `net/http/pprof` و مشابهش.

## ۱۲.۲ functional options

وقتی constructor پارامترهای اختیاری زیاد دارد، به‌جای ۱۰ overload (که Go ندارد) یا config struct پر از صفر، از توابع option استفاده کنید:

```go
// ch12_options.go — functional options pattern
type Server struct {
        host string
        port int
        tls  bool
}

type Option func(*Server)

func WithPort(p int) Option       { return func(s *Server) { s.port = p } }
func WithTLS() Option             { return func(s *Server) { s.tls = true } }
func WithHost(h string) Option    { return func(s *Server) { s.host = h } }

func NewServer(opts ...Option) *Server {
        s := &Server{host: "localhost", port: 8080} // پیش‌فرض‌ها
        for _, opt := range opts {
                opt(s)
        }
        return s
}

srv := NewServer(WithPort(9090), WithTLS())
```

همین الگو در stdlib (grpc-style) و خیلی از کتابخانه‌های بزرگ استفاده می‌شود.

## ۱۲.۳ adapter و wrapper

تبدیل یک تابع plain به interface با یک adapter struct — پل بین «تابع» و «interface»:

```go
type HandlerFunc func(ResponseWriter, *Request)

func (f HandlerFunc) ServeHTTP(w ResponseWriter, r *Request) { f(w, r) } // adapter!
```

`http.HandlerFunc` دقیقاً همین است — به همین دلیل `mux.Handle("/", http.HandlerFunc(myFunc))` کار می‌کند.

## ۱۲.۴ Go در برابر Java / Rust / Python

| ویژگی | Go | Java | Rust | Python |
|---|---|---|---|---|
| کامپایل | بله، سریع | بایت‌کد → JVM | بله، کند | نه |
| مدیریت حافظه | GC همزمان | GC چند نسل | ownership (بدون GC) | refcount + GC |
| Concurrency | goroutine/channel | virtual threads / executor | async/await + thread | GIL (بدون async) |
| خطا | value (error) | exception | Result<T,E> | exception |
| generics | 1.18+ (محدود) | کامل | trait کامل | duck typing |
| سرعت اجرا | بسیار خوب | خوب | فوق‌العاده | کند |
| زمان یادگیری | کم | متوسط | بسیار زیاد | کم |
| deploy | یک binary static | JVM لازم/بسته‌های سنگین | binary | runtime + deps |
| موقعیت شغلی | backend/cli/infra | enterprise/android | سیستم/embedded | همه‌جا |

جمع‌بندی صادقانه: Go بین سادگی Python و سرعت Rust نشسته — انتخابی که برای «هم‌تیمی‌های زیاد و کدبیس بزرگ و عمر ۱۰ ساله» بهینه شده است، نه برای کد کاملاً حداکثری-سرعت یا expressive بودن زبان.

## ۱۲.۵ ادامهٔ مسیر

- **الگوریتم‌های advanced**: generics با type parameters (`[T any]`)، iterator ها (Go 1.23 `range over func`)
- **ecosystem**: `net/http` برای وب، `database/sql`، `testing/synctest` (1.24)
- کتاب پیشنهادی: *The Go Programming Language* (Donovan & Kernighan) و *100 Go Mistakes* (Teiva Harsanyi)
- تمرین واقعی: سه پروژهٔ این بسته را کامل کنید و بعد از خودتان بازنویسی کنید.

---

## جمع‌بندی

شما اکنون از همهٔ مفاهیم Core زبان Go عبور کرده‌اید: از فلسفه و انواع داده تا مدل حافظه، GC، concurrency و idiom ها. یادتان باشد Go زبانِ «کم‌ویژگیِ بهینه» است — قدرتش در سادگی، toolchain یکپارچه و مدل concurrency آن است. قدم بعدی: **کدنویسی**. با پروژهٔ ۱ (`taski`) شروع کنید.

