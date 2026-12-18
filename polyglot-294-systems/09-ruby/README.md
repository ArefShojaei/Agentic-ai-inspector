# 💎 آموزش کامل Ruby — از صفر تا الگوهای سیستم‌ها

> Ruby زبانی است که طراحی‌اش برای «شادی برنامه‌نویس» انجام شده: سینتکسی که به زبان طبیعی نزدیک است، همه‌چیز یک expression است و **block** — قلب زبان — به شما اجازه می‌دهد DSLهای خوانا بسازید (همان چیزی که Rails را به Rails تبدیل کرد). این بسته، Ruby را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد الگوهای فایل زمینه (Router، Container، Middleware و...) را با blockها و ماژول‌ها پیاده می‌کند و در پایان، پروژه‌ی **مینی‌فریم‌ورک `minifw`** را می‌سازیم: یک CMS کوچک کامل با DSL واقعی روبی (`app.get '/articles/:id' do ... end`)، بدون هیچ gem خارجی.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
ruby examples/01_hello.rb
ruby examples/02_variables.rb
# ... تا آخر
```

**پروژه پایانی:** `project/README.md` را بخوانید و با `ruby project/minifw.rb` اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: puts و interpolation | `01` |
| ۲ | متغیرها، Symbol و nil | `02` |
| ۳ | شرط/حلقه با modifierها | `03` |
| ۴ | متدها: پیش‌فرض، keyword args، splat | `04` |
| ۵ | Block، Proc و Lambda — قلب Ruby | `05` |
| ۶ | Array و Enumerable (map/select/reduce) | `06` |
| ۷ | Hash — دیکشنری با Symbol key | `07` |
| ۸ | کلاس: attr_accessor، initialize، self | `08` |
| ۹ | Module: namespace و mixin | `09` |
| ۱۰ | mixin قدرتمند: Comparable و Enumerable | `10` |
| ۱۱ | Exception hierarchy و retry | `11` |
| ۱۲ | الگوهای فایل زمینه در Ruby | `12` تا `14` |
| ۱۳ | پروژه پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

Ruby همه‌چیز را انسانی می‌بیند: پرانتزها اغلب اختیاری‌اند، متدها با فعل‌ها نام‌گذاری می‌شوند (`puts`, `gets`) و آخرین expression مقدار برگشتی است. قالب‌بندی رشته با **interpolation** انجام می‌شود: هر عبارت داخل `#{}`.

```ruby
puts "سلام دنیا!"
puts "نسخه Ruby: #{RUBY_VERSION}"      # interpolation با #{}
print("بدون newline؛ ")
puts "این با newline"
```

- با `ruby file.rb` هر فایل را اجرا می‌کنیم (مفسر در PATH مستقیم پاسخ می‌دهد).
- `puts` با newline چاپ می‌کند و `print` بدون آن؛ `p` نسخه‌ی دیباگ (با inspect).
- کامنت با `#` و چندخطی با `=begin/=end`.

📁 مثال: `examples/01_hello.rb`

## فصل ۲ — متغیرها، Symbol و nil

متغیر در Ruby بدون کلمه‌ی کلیدی تعریف می‌شود؛ نام‌گذاری قراردادی مهم است: حرف کوچک = local، `@` = instance variable، `@@` = class variable و حرف بزرگ = **ثابت**.

```ruby
name = "سارا"          # local
nothing = nil           # مثل null
sym = :admin            # Symbol — شناسه‌ی سبک

puts name, nothing.nil?, sym
puts "42".to_i + 1      # 43 — تبدیل صریح
puts 10.to_s + "!"      # 10!
Count = 10              # ثابت با حروف بزرگ
```

- **Symbol** (`:admin`) نکته‌ی متمایز Ruby است: رشته‌ی تغییرناپذیر و سبک که برای کلیدها و نقش‌ها عالی است — در پروژه، نقش‌ها و مجوزها Symbol‌اند (`:admin`, `:article_create`).
- هر چیز متد تبدیل دارد: `to_i`, `to_s`, `to_sym`, `to_f` — و سوالات با `?` تمام می‌شوند: `nil?`.
- `nil` فقط «هیچ» است و در شرط‌ها نادرست حساب می‌شود (برخلاف Lua که فقط nil/false نادرست‌اند — اینجا هم همین است، ولی `0` در **Ruby درست** است، برخلاف C!).

📁 مثال: `examples/02_variables.rb`

## فصل ۳ — شرط و حلقه با modifierها

امضای Ruby استفاده از **modifier** است: شرط یا حلقه بعد از جمله می‌آید — `do X if Y` — که کد را به انگلیسیِ خوانا نزدیک می‌کند.

```ruby
puts "بزرگسال!" if age >= 18           # modifier — روبی‌وار!
puts "نوجوان" unless age >= 20

3.times { |i| print i, " " }           # 0 1 2
(1..5).each { |i| print i, " " }       # 1 2 3 4 5
1.step(10, 3) { |i| print i, " " }     # 1 4 7 10

n -= 1 while n > 0                     # حلقه با modifier
```

- `unless` = `if not`؛ `until` = `while not` — منفی‌بافی را از بین می‌برند.
- `Range` (`1..5`) خودش قابل پیمایش است و `times/step/each` برای شمارش، پله و پیمایش.
- `case/when` هم با مقدار برگشتی expression است: `message = case role ... end` — مثل مثال، نقش‌ها را به پیام نگاشت می‌کند.
- در پروژه، `path.split("/").reject(&:empty?)` همین سبک روان را در Router نشان می‌دهد.

📁 مثال: `examples/03_control.rb`

## فصل ۴ — متدها

متدها در Ruby کم‌حرف‌اند: بدون `return` صریح (آخرین expression برگردانده می‌شود!)، با پیش‌فرض، keyword argument و splat برای تعداد متغیر.

```ruby
def add(a, b)
  a + b                        # آخرین expression برگردانده می‌شود!
end

def greet(name = "مهمان", greeting: "سلام")
  "#{greeting}، #{name}!"
end

def sum(*nums)                  # splat — آرایه
  nums.sum
end

def options(**opts)             # double splat — hash
  opts.map { |k, v| "#{k}=#{v}" }.join(", ")
end
```

- `greet("مینا", greeting: "درود")` فراخوانی با کلیدواژه — همیشه در کدهای روبی می‌بینید.
- `*nums` همه‌ی آرگومان‌ها را در آرایه و `**opts` کلیدواژه‌ها را در hash جمع می‌کند.
- در Container مثال ۱۳، همین `singleton: true` یک keyword arg است که رفتار ثبت را عوض می‌کند.

📁 مثال: `examples/04_methods.rb`

## فصل ۵ — Block، Proc و Lambda: قلب Ruby

**Block** تکه‌کدی است که به متد پاس می‌شود و با `yield` اجرا می‌شود — مهم‌ترین ویژگی Ruby. هر DSL معروف (Rails، Sinatra، RSpec) با همین ساخته شده. Block را می‌توان با `&` به شیء **Proc** تبدیل کرد و Proc سخت‌گیرتر یعنی **lambda**.

```ruby
def with_logging
  puts "→ قبل"
  result = yield                # اجرای block
  puts "← بعد: #{result}"
  result
end
with_logging { "کار اصلی" }

def call_it(&blk)
  blk.call("arg")               # blk یک Proc است
end

square = ->(x) { x * x }         # lambda
puts [1, 2, 3].map { |n| n * 10 }.inspect    # [10, 20, 30]
```

- `yield` block داده‌شده به متد را اجرا می‌کند؛ `block_given?` چک می‌کند block هست یا نه.
- Proc و lambda شیءهای «تابع قابل حمل»اند؛ تفاوت اصلی‌شان در سخت‌گیری تعداد آرگومان و معنی `return` است.
- در الگوهای فایل زمینه، هر handler و middleware یک block است — Router مثال ۱۲ با `&block` handlerها را می‌گیرد و Pipeline مثال ۱۴ با `&next_blk` زنجیره را می‌سازد.

📁 مثال: `examples/05_blocks.rb`

## فصل ۶ — Array و Enumerable

آرایه‌ی Ruby بیش از یک ظرف است: با include کردن ماژول جادویی **Enumerable** به متدهای `map/select/reduce/find/group_by/sort_by` مجهز می‌شود — backbone پردازش داده در Ruby.

```ruby
users = [
  { name: "سارا", age: 25, role: :editor },
  { name: "علی",  age: 30, role: :admin },
]
puts users.map { |u| u[:name] }.inspect
puts users.select { |u| u[:age] >= 18 }.map { |u| u[:name] }.inspect
puts users.sum { |u| u[:age] }.fdiv(users.size)      # میانگین
puts users.group_by { |u| u[:role] }.keys.inspect    # [:editor, :admin]
```

- `<<` push می‌کند؛ `[1..2]` برش و `[-1]` آخرین عضو.
- زنجیره‌ی `select.map` رایج‌ترین الگوی Ruby برای «فیلتر کن، بعد تبدیل کن» است.
- `group_by` و `sort_by` برای گزارش‌ها و داشبوردها فوق‌العاده‌اند؛ در پروژه، dashboard همین شمارش‌ها را می‌گیرد.
- در Repository پروژه، فیلتر/صفحه‌بندی با همین `reject/values/[range, per_page]` نوشته شده.

📁 مثال: `examples/06_arrays.rb`

## فصل ۷ — Hash

Hash دیکشنری Ruby است؛ کلید Symbol با سینتکس کوتاه `key: value` (معادل `:key => value`).

```ruby
user = { name: "سارا", role: "admin", "email" => "s@x.co" }   # دو syntax
puts user[:name], user["email"]
puts user.fetch(:missing, "پیش‌فرض")     # دسترسی امن

defaults = { page: 1, per: 10 }
query = { per: 25 }
puts defaults.merge(query).inspect       # {:page=>1, :per=>25}

def paginate(params)
  params = { page: 1, per: 10 }.merge(params)   # pattern پیش‌فرض‌ها
  "صفحه #{params[:page]} × #{params[:per]}"
end
```

- `merge` الگوی «پیش‌فرض + ورودی کاربر» را در یک خط می‌سازد — در paginate پروژه همین استفاده شده.
- `fetch(k, default)` برخلاف `[k]` که nil می‌دهد، پیش‌فرض صریح دارد.
- `transform_keys/transform_values` نگاشت کلید/مقدار؛ `each` پیمایش جفتی.
- در پروژه، هر رکورد و هر context یک Hash با کلید Symbol است.

📁 مثال: `examples/07_hashes.rb`

## فصل ۸ — کلاس: attr_accessor، initialize، self

کلاس Ruby شبیه پایتون است اما پر از میان‌بر: `attr_accessor` getter و setter را یک‌جا می‌سازد، `initialize` constructor است و متغیرهای نمونه با `@`.

```ruby
class Article
  attr_accessor :title           # reader + writer خودکار
  attr_reader :views             # فقط خواندنی — encapsulation

  def initialize(title)         # constructor
    @title = title
    @views = 0
  end

  def read
    @views += 1
    self                        # برگرداندن self برای زنجیره
  end

  def self.compare(a, b)        # متد کلاس
    b.views <=> a.views          # spaceship
  end
end

a1 = Article.new("Ruby").read.read
puts a1.summary
```

- `attr_reader :views` یعنی بیرون نمی‌توان `views=` نوشت — کپسوله‌سازی بدون کد اضافه.
- `<=>` (spaceship) -1/0/+1 برمی‌گرداند و پایه‌ی مقایسه در Ruby است.
- متدهای `to_s` نمایش رشته‌ای می‌سازند (puts از آن استفاده می‌کند).
- در پروژه، `AppError`, `Container`, `InMemoryRepo`, `AuthService`, `Router` همه همین کلاس‌های تمیزند.

📁 مثال: `examples/08_classes.rb`

## فصل ۹ — Module: namespace و mixin

Module دو نقش دارد: بسته‌بندی (namespace) و **mixin** — وراثت چندگانه‌ی سالم. `include` متدهای ماژول را به کلاس می‌آورد؛ این پاسخ Ruby به مشکل interface/وراثت است.

```ruby
module Security
  ROLE_PERMS = { admin: [:read, :write, :delete], editor: [:read, :write] }

  def can?(role, action)
    ROLE_PERMS.fetch(role, []).include?(action)
  end
end

class User
  include Security                # mixin
  def write?
    can?(@role, :write)           # متد ماژول، انگار متد خودم است
  end
end

puts Security.can?(:admin, :delete)   # یا بدون include — module method
```

- `def self.x` داخل ماژول «module method» می‌سازد: هم با `include` قابل استفاده هم با `Security.x`.
- namespace با `::` است: `App::Core::Container`.
- الگوی `ROLE_PERMS` همین مثال، عیناً در Authorization پروژه (Permission #36) استفاده شده.

📁 مثال: `examples/09_modules.rb`

## فصل ۱۰ — mixin قدرتمند: Comparable و Enumerable

Ruby از شما فقط یک متد کوچک می‌خواهد و در عوض ده‌ها متد رایگان می‌دهد: فقط `<=>` بنویسید تا با `include Comparable` همه‌ی مقایسه‌ها (`<`, `>`, `max`, `sort`) فعال شوند؛ فقط `each` بنویسید تا با `include Enumerable` کل جعبه‌ابزار `map/select/reduce` روشن شود.

```ruby
class Article
  include Comparable
  def <=>(other)
    @views <=> other.views
  end
end

arts = [Article.new("A", 10), Article.new("B", 30), Article.new("C", 20)]
puts arts.max.title                    # Comparable → max/min/sort رایگان!

class Articles
  include Enumerable
  def each(&blk); @items.each(&blk); end
end
puts list.map(&:upcase).inspect        # map/select/reduce همه رایگان شدند
```

- `&:symbol` میان‌بر «به‌عنوان block» است: `map(&:upcase)` یعنی `map { |s| s.upcase }`.
- این همان فلسفه‌ی «قرارداد کوچک، رفتار زیاد» است — معادل interface پایتون اما با پیاده‌سازی رایگان.
- در الگوهای فایل زمینه همین ایده حیاتی است: Repository فقط قرارداد `each` را رعایت می‌کند و همه‌ی ابزارهای Enumerable رایگان می‌شوند.

📁 مثال: `examples/10_mixins.rb`

## فصل ۱۱ — Exception hierarchy و retry

خطا در Ruby شیء است: `raise` پرتاب می‌کند و `begin/rescue/ensure` می‌گیرد. سلسله‌مراتب کلاس‌های خطا (مثل `StandardError → AppError → ValidationError`) پایه‌ی **Exception Handler (#15)** فایل زمینه است و `retry` مکانیزمی برای تلاش دوباره — پایه‌ی Retry #174.

```ruby
class AppError < StandardError
  attr_reader :status
  def initialize(msg, status = 500)
    super(msg); @status = status
  end
end

begin
  puts find_article(id)
rescue ValidationError => e            # خاص اول
  puts "⛔ #{e.status}: #{e.errors.inspect}"
rescue AppError => e                   # عمومی بعد
  puts "⛔ #{e.status}: #{e.message}"
ensure
  puts "  → درخواست تمام شد"           # همیشه اجرا می‌شود
end

retry                                  # دوباره از begin شروع کن
```

- `rescue => e` بدون کلاس یعنی StandardError — برای خطاهای عمومی.
- `retry` در rescue بدنه‌ی begin را از اول اجرا می‌کند — در مثال با شمارنده، تلاش تا موفقیت.
- در پروژه، `handle` با دو rescue (AppError و StandardError) خطاها را به status HTTP برمی‌گرداند.

📁 مثال: `examples/11_exceptions.rb`

## فصل ۱۲ — الگوهای فایل زمینه در Ruby

در این فصل سه سیستم کلیدی فایل زمینه را با Ruby خالص پیاده می‌کنیم (نسخه‌ی ساده‌شده‌ی همان چیزی که در پروژه کامل می‌شود):

| مثال | سیستم فایل زمینه | # |
|------|-------------------|---|
| `12_router.rb` | Routing System | 1 |
| `13_container.rb` | Service Container + DI | 7, 8 |
| `14_middleware.rb` | Middleware System | 5 |

**Routing (#1)** در `12_router.rb`: یک **DSL واقعی** می‌سازیم — `app.get "/users/:id" do |p| ... end`. جادویش `define_method` است: در حلقه‌ای روی `%w[get post put patch delete]` متدهای مسیر را داینامیک تعریف می‌کنیم؛ تطبیق مسیر هم سگمنت‌به‌سگمنت است (سگمنت `:id` پارامتر می‌گیرد) و chainable برمی‌گردد. مسیر ناشناخته 404 می‌دهد.

**Container (#7) + DI (#8)** در `13_container.rb`: با block! `c.register(:repo, singleton: true) { Repo.new }` — resolve خودِ container را به block پاس می‌دهد (تزریق وابستگی: `UserService.new(cc.resolve(:repo))`). `singleton: true` یک بار می‌سازد و `register` معمولی هر بار نمونه‌ی جدید؛ مثال با `equal?` تفاوت را اثبات می‌کند.

**Middleware (#5)** در `14_middleware.rb`: همان onion، اما با lambda و `&next_blk` — هر middleware بعد از کار خودش `next_blk.call` را اجرا می‌کند. سه لایه‌ی logger → auth → staff_only (role_guard کارخانه‌ای برای Role #35) و هر سه سناریوی 200/401/403 را دمو می‌کند.

هر فایل یک سیستم کاملِ کوچک است با کامنت‌های فارسی؛ آن‌ها را اجرا کنید و خروجی را ببینید. بقیه‌ی سیستم‌های فایل زمینه (Auth، Validation، Repository، Event) در پروژه با همین سبک‌ها ساخته می‌شوند.

📁 `examples/12_router.rb`, `examples/13_container.rb`, `examples/14_middleware.rb`

## فصل ۱۳ — پروژه پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/minifw.rb` (تک‌فایل، بدون gem) قرار دارد و همه‌ی این الگوها را در یک CMS کوچک جمع می‌کند:

- **Router DSL** — `@router.get/post/put/patch/delete` با پارامتر `:id` و 404 خودکار
- **Container + DI** — `register(:articles, singleton: true) { ... }` و resolve با block
- **Event Dispatcher** — wildcard `article.*` + audit با timestamp
- **Repository** — `InMemoryRepo` با فیلتر، مرتب‌سازی، صفحه‌بندی و **Soft Delete (#147)**
- **Auth** — register/login با توکن session در هدر `x-auth-token`
- **Role/Permission/Policy** — `can?(user, :article_create)` و policy نویسنده در publish
- **Exception Handling** — `AppError` با status؛ rescue سلسله‌مراتبی در `handle`
- **CMS** — Article (draft/publish/views/slug) + Comment (pending/moderate) + dashboard

چند مسیر نمونه:

| متد | مسیر | توضیح |
|------|------|--------|
| GET | `/health` | بررسی سلامت |
| POST | `/register` | ثبت‌نام |
| POST | `/login` | ورود، خروجی token |
| POST | `/articles` | ساخت draft (login + مجوز `article_create`) |
| POST | `/articles/:id/publish` | انتشار (policy: نویسنده یا admin) |
| POST | `/articles/:id/comments` | ثبت دیدگاه (pending) |
| GET | `/articles/:id/comments` | فقط دیدگاه‌های approved |
| PATCH | `/comments/:id/moderate` | تأیید/رد (مجوز `comment_moderate`) |

طرز اجرا: `ruby project/minifw.rb` — دموی end-to-end همه‌ی statusهای 200/401/403/404 را اجرا، لاگ و audit را چاپ و در `demo-output.txt` ذخیره می‌کند.

📄 مستندات کامل معماری، جدول مسیرها و فهرست سیستم‌ها در `project/README.md`.

---

## تمرین‌های پایانی

1. `PUT /articles/:id` با policy نویسنده اضافه کنید — از `define_method(:put)` پروژه و الگوی `publish` کمک بگیرید.
2. یک Rack-style middleware بنویسید که به هر پاسخ هدر `X-Request-Id` تصادفی اضافه کند (الگوی Pipeline در `14_middleware.rb`).
3. یک validator ساده به سبک Ruby بسازید: `validate(user, name: :required, email: :email)` با keyword args و raising `ValidationError` (فصل ۱۱).
4. متد `DELETE /articles/:id` با Soft Delete اضافه کنید و با `repo.find` بعد از حذف، حذف‌نرم بودن را اثبات کنید.
5. به EventBus پروژه یک listener برای `article.published` اضافه کنید که «اشتراک‌گذاری» را در `@logs` ثبت کند (الگوی `listen_events`).

> 💡 پاسخ تمرین ۱ و ۴ با نگاه به `publish` و `InMemoryRepo#delete` پروژه ساده می‌شود؛ بقیه را خودتان انجام دهید و با اجرای پروژه مقایسه کنید.

## قدم بعدی

حالا که همه‌ی درس‌ها را گذراندید، وارد `project/` شوید: `project/README.md` معماری کامل MiniFW-Ruby را توضیح می‌دهد — از DSL تا policyها. کد را بخوانید (کامنت‌های فارسی رهنما هستند)، دمو را اجرا کنید و بعد تمرین‌ها را روی همان پروژه پیاده کنید. اگر خواستید همین الگوها را با زبان دیگری ببینید، بسته‌های خواهری در همین مجموعه دقیقاً همین سیستم‌ها را با ابزارهای آن زبان‌ها می‌سازند. موفق باشید! 🚀
