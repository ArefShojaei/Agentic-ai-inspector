# 🔵 آموزش کامل Dart — از صفر تا معماری سیستم‌ها

> این بسته، زبان Dart را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در هر فصل، الگوهای فایل زمینه (Router، Middleware، Container، Event و...) را با مثال واقعی پیاده می‌کند و در پایان، پروژه کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Data, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
dart run examples/01_hello.dart
dart run examples/02_variables.dart
# ... تا آخر
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `dart run project/bin/minifw.dart` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: Dart و اولین برنامه | `01` |
| ۲ | متغیرها، انواع داده و null-safety | `02` |
| ۳ | رشته‌ها و interpolation | `03` |
| ۴ | عملگرها (?? ، ?، cascade و...) | `04` |
| ۵ | کنترل جریان: شرط و حلقه | `05` تا `06` |
| ۶ | توابع و پارامترهای نام‌دار | `07` |
| ۷ | List / Map / Set و متدهای کاربردی | `08` تا `09` |
| ۸ | کلاس‌ها، getter/setter و سازنده‌های نام‌دار | `10` |
| ۹ | وراثت، abstract، Mixin و Interface | `11` تا `12` |
| ۱۰ | Generics | `13` |
| ۱۱ | مدیریت خطا (Exception) | `14` |
| ۱۲ | Future و async/await | `15` |
| ۱۳ | Stream و رویدادهای زنده | `17` |
| ۱۴ | Records و Pattern Matching (Dart 3) | `16` |
| ۱۵ | الگوهای فایل زمینه در Dart | `18` تا `23` |
| ۱۶ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

Dart زبان ساخت گوگل است: **تایپ‌دار، null-safe و شیءگرا** — هم موتور Flutter برای موبایل/دسکتاپ و هم Dart VM برای وب و سرور. هر برنامه از `main()` شروع می‌شود:

```dart
void main() {
  print('سلام دنیا!');
}
```

- اجرا: `dart run file.dart` — بدون کامپایل جدا، مستقیم اجرا می‌شود.
- `print` پرکاربردترین ابزار چاپ است.
- Dart از AOT (موبایل) و JIT (توسعه) هر دو پشتیبانی می‌کند.

📁 مثال: `examples/01_hello.dart`

## فصل ۲ — متغیرها، انواع و null-safety

```dart
var name = 'علی';        // نوع از مقدار حدس زده می‌شود (String)
String city = 'تهران';   // تایپ صریح
final now = DateTime.now(); // یک‌بار مقداردهی در اجرا
const pi = 3.14159;      // ثابت کامپایل‌وقت (سریع‌تر)
String? nickname;        // ? یعنی می‌تواند null باشد
nickname ??= 'ali';      // فقط اگر null بود
```

- `var` / تایپ صریح: قابل تغییر — `final` / `const`: غیرقابل تغییر.
- **Null safety**: تایپ‌های عادی هرگز null نمی‌پذیرند؛ برای nullable از `?` استفاده کنید و با `??`، `?.` و `!` مدیریت کنید.
- تایپ‌های اصلی: `int`, `double`, `num`, `String`, `bool`, `List`, `Map`, `Set`.

📁 مثال: `examples/02_variables.dart`

## فصل ۳ — رشته‌ها

interpolation با `$` و `${}` مهم‌ترین ابزار ساخت متن است:

```dart
var name = 'سارا';
print('نام: $name — طول: ${name.length}');
print('ab' * 3);                 // ababab
print('a,b,c'.split(','));       // [a, b, c]
print(r'raw:\n بدون escape');    // raw string
```

`StringBuffer` برای ساخت رشته در حلقه‌ها (به جای `+` مکرر) کارآمدتر است.

📁 مثال: `examples/03_strings.dart`

## فصل ۴ — عملگرها

علاوه بر عملگرهای معمول (`+ - * ~/ %`، `~/` یعنی تقسیم صحیح)، Dart عملگرهای null-aware دارد:

```dart
x ??= 99;            // فقط اگر null بود مقدار بده
print(y ?? 0);       // اگر null بود جایگزین
print(tags?.length); // فراخوانی امن روی nullable
```

**Cascade (`..`)** چند عمل را روی یک شیء بدون تکرار نامش زنجیر می‌کند:

```dart
var list = <int>[]..add(10)..add(20)..addAll([30, 40]);
```

📁 مثال: `examples/04_operators.dart`

## فصل ۵ — کنترل جریان

```dart
if (score >= 90) { print('A'); } else if (score >= 80) { print('B'); }

for (var i = 1; i <= 5; i++) print(i);
for (var lang in ['Dart', 'Go']) print(lang);

var label = switch (code) {   // switch-expression (Dart 3)
  200 => 'OK',
  404 => 'پیدا نشد',
  _ => 'نامشخص',
};
```

حلقه‌ها: `for`، `for-in`، `while`، `do-while` + `break`/`continue` و حتی `label` برای پرش از حلقه‌ی تو در تو.

📁 مثال‌ها: `examples/05_conditionals.dart`, `examples/06_loops.dart`

## فصل ۶ — توابع

پارامترهای **نام‌دار** (`{}`) خوانایی API را چند برابر می‌کنند — امضای خودِ Flutter:

```dart
String greet({String name = 'مهمان', String? title}) => 'سلام $name!';

greet(name: 'علی', title: 'جناب'); // ترتیب مهم نیست
```

- پارامتر اختیاری موقعیتی: `[ ]` با مقدار پیش‌فرض.
- `=>` برای بدنه‌ی یک‌خطی (arrow).
- توابع در Dart «شهروند درجه‌یک»‌اند: در متغیر ذخیره، به تابع پاس و بازگشت داده می‌شوند.

📁 مثال: `examples/07_functions.dart`

## فصل ۷ — مجموعه‌ها (List/Map/Set)

```dart
var langs = <String>['Dart', 'Go'];
langs.add('Rust');

var ages = <String, int>{};  // Map
ages['علی'] = 25;

var tags = <String>{};        // Set — بدون تکرار
```

متدهای کاربردی — پایه‌ی کد مدرن Dart:

```dart
nums.where((n) => n > 10);             // فیلتر
nums.map((n) => n * 2);                // تبدیل
nums.reduce((a, b) => a + b);          // تجمیع
users.fold('', (s, u) => '$s,${u.name}'); // با مقدار اولیه
```

ویژگی‌های ویژه: **spread** (`...` و `...?`)، **collection-if** و **collection-for** برای ساخت پویای لیست‌ها.

📁 مثال‌ها: `examples/08_collections.dart`, `examples/09_collection_methods.dart`

## فصل ۸ — کلاس‌ها و OOP

```dart
class User {
  final int id;
  String name;
  String _password;                 // private با _

  User(this.id, this.name, this._password);      // سازنده کوتاه
  User.guest() : id = 0, name = 'مهمان', _password = '';  // نام‌دار

  bool get isGuest => id == 0;      // getter
  set password(String pw) { ... }   // setter با اعتبارسنجی
}
```

- `this.x` در پارامترهای سازنده = کوتاه‌نویسی ویژه‌ی Dart.
- سازنده‌های نام‌دار (`User.guest`, `User.fromMap`) چند راه ساخت شیء می‌دهند.
- `_` در ابتدای نام = private در سطح کتابخانه.

📁 مثال: `examples/10_classes.dart`

## فصل ۹ — وراثت، Mixin و Interface

```dart
abstract class Shape {
  double area();               // متد abstract — فرزندان مجبور به پیاده‌سازی
  void describe() => print(area()); // با بدنه — مشترک
}
class Circle extends Shape { ... }

mixin Logger {
  void log(String m) => print('[LOG] $m');
}
class Service with Logger, Counter { ... }  // ترکیب چند قابلیت
```

- Dart وراثت چندگانه ندارد؛ به جای آن **mixin** داریم: قابلیت‌های قابل ترکیب.
- هر کلاس Dart، **ضمناً یک interface** است: `class MemoryRepo implements Repository` یعنی «قرارداد را (دوباره) پیاده کن».
- `is` برای type-check و بعدش cast خودکار (promotion).

📁 مثال‌ها: `examples/11_inheritance.dart`, `examples/12_mixins.dart`

## فصل ۱۰ — Generics

```dart
class Repository<T extends Identifiable> {
  T save(T item) { ... }
  T? findById(int id);
  List<R> pluck<R>(R Function(T) f) => ...;
}
```

Generics کد را تایپ‌امن می‌کند: `Repository<Article>` فقط Article می‌پذیرد و `findById` همان را برمی‌گرداند — بدون cast و بدون خطای runtime. با `extends` می‌توان به T «نیازمندی» تحمیل کرد.

📁 مثال: `examples/13_generics.dart`

## فصل ۱۱ — مدیریت خطا

```dart
class ValidationException implements Exception {
  final String message;
  ValidationException(this.message);
}

try {
  throw ValidationException('ایمیل نامعتبر');
} on ValidationException catch (e) {
  print(e.message);       // فقط همین نوع
} catch (e, st) {
  print(e);               // هر Exception + stack trace
} finally {
  // پاک‌سازی — همیشه
}
```

- `on T catch` برای خطای نوع‌دار، `catch` عمومی برای بقیه، `rethrow` برای عبور خطا به لایه‌ی بالاتر.
- فرق مهم: **Exception** قابل بازیابی (خطای کاربر) — **Error** باگ برنامه (نکشیدنش!).

📁 مثال: `examples/14_errors.dart`

## فصل ۱۲ — Future و async/await

```dart
Future<String> fetchUser(int id) =>
    Future.delayed(Duration(milliseconds: 100), () => 'user#$id');

Future<void> main() async {
  var user = await fetchUser(1);            // مثل کد ساده
  var all = await Future.wait([fetchUser(1), fetchUser(2)]); // موازی!
}
```

- `Future` = نتیجه‌ی آینده (مثل Promise در JS)؛ `await` فقط داخل تابع `async`.
- `Future.wait` چند کار را **موازی** اجرا می‌کند — برای I/O همزمان عالی.
- `.timeout(...)` برای گران‌کردن عملیات و `then/catchError` برای سبک زنجیره‌ای.

📁 مثال: `examples/15_async.dart`

## فصل ۱۳ — Stream

`Future` یک مقدار در آینده است؛ **Stream دنباله‌ای از مقدارها** در طول زمان — مبنای WebSocket، تیک تایمرها و رویدادهای زنده:

```dart
await for (var n in counter(1, 5)) {
  print('دریافت: $n');
}
counter(1, 8).where((x) => x.isEven).map((x) => x * 10);
```

با `StreamController` می‌توان خودتان Stream تولید کنید (مثل EventEmitter).

📁 مثال: `examples/17_stream.dart`

## فصل ۱۴ — Records و Pattern Matching (Dart 3)

```dart
(int, String) parseStatus(int code) => (404, 'پیدا نشد');   // Record
var (code, text) = parseStatus(404);                        // تجزیه

var result = switch (command) {
  ('login', var user, var ok) when ok == true => 'خوش آمدی $user',
  ('article', int id) => 'مقاله#$id',
  _ => 'نامشخص',
};
```

- Record: چند مقدار بسته‌بندی‌شده بدون تعریف کلاس — با برابری ساختاری رایگان.
- Pattern matching: تجزیه‌ی tuple/list/map/شیء + شرط `when` — جایگزین تمیز if-else های طولانی.

📁 مثال: `examples/16_patterns.dart`

## فصل ۱۵ — الگوهای فایل زمینه در Dart

در این فصل، شش سیستم کلیدی فایل زمینه را با Dart خالص پیاده می‌کنیم (نسخه‌ی ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `18_router.dart` | Routing System | 1 |
| `19_container.dart` | Service Container + DI | 7, 8 |
| `20_middleware.dart` | Middleware System | 5 |
| `21_validation.dart` | Data Validation | 134 |
| `22_auth.dart` | Authentication + Role + Policy | 21, 35, 37 |
| `23_repository_events.dart` | Repository + Event/Observer | 128, 12, 13 |

نکته‌ی معماری: Router با `RegExp` و named group پارامترها را استخراج می‌کند؛ Container با `Map<Type, Object Function()>` سرویس‌ها را تایپ‌دار نگه می‌دارد (`resolve<T>()`)؛ Middleware همان ترکیب توابع است و Policy تصمیم می‌گیرد «چه کسی، با چه نقشی، روی چه منبعی» اجازه‌ی چه کاری دارد. هر فایل یک سیستم کاملِ کوچک است؛ اجرایشان کنید و بعد وارد پروژه شوید.

## فصل ۱۶ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/` قرار دارد (Dart خالص، فقط stdlib) و شامل:

- **Routing System** — GET/POST/PUT/PATCH/DELETE + پارامتر مسیر (`/articles/{id}`)
- **Request/Response** — مدل HTTP با body و status
- **Middleware Pipeline** — زنجیره‌ی Onion: Logger, RateLimiter, Auth
- **Service Container + DI** — bind/singleton/resolve تایپ‌امن
- **Config + Env** — تنظیمات و متغیر محیطی
- **Event Dispatcher + Observer** — audit و اعلان‌ها
- **Validation** — قواعد فارسی + خطای 422
- **Repository درون‌حافظه‌ای + Soft Delete + Pagination + Slug**
- **Auth** — register/login/token + Role/Permission/Policy
- **Rate Limiter** — بیش از حد = 429
- **CMS** — Article/Comment/Like/Moderation (Queue با Job و Retry)
- سناریوی کامل: ثبت‌نام → ورود → ساخت/انتشار/ویرایش/حذف مقاله → دیدگاه → تأیید/رد → لایک → داشبورد ادمین → خطاهای 401/403/404/422

📄 مستندات کامل معماری، اجرا و نقشه‌ی سیستم‌ها در `project/README.md`.

---

## تمرین‌های پایانی

1. یک متد `PATCH /users/{id}` به Router پروژه اضافه کنید و با Policy چک کنید فقط خودِ کاربر یا ادمین اجازه‌ی ویرایش پروفایل را دارد.
2. یک mixin به نام `Sluggable` بنویسید که `slug` را از `title` بسازد (فارسی→انگلیسی با جدول ساده) و به Article اضافه‌ش کنید.
3. یک middleware بنویسید که اگر هدر `x-api-key` نداشت، 401 برگرداند و آن را وسط زنجیره قرار دهید.
4. در `examples/17_stream.dart` یک Stream بسازید که هر ۲۰۰ms یک «رویداد سفارشی» منتشر کند و بعد از ۵ رویداد بسته شود.
5. Permission جدید `articles.pin` اضافه کنید: فقط admin بتواند مقاله را «سنجاق» کند (فیلد `pinned` در Article).

> 💡 پاسخ تمرین ۱ و ۳ الگوی همین پروژه است (فایل‌های routing و middleware را ببینید)؛ تمرین‌های ۲، ۴ و ۵ را خودتان انجام دهید و با `dart run` مقایسه کنید.

موفق باشید! 🚀
