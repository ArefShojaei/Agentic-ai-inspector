<div dir="rtl">

# پروژهٔ ۱ — bankpp: سیستم بانکی CLI

پروژهٔ **مقدماتی** برای تثبیت فصل‌های ۳ تا ۸ و ۱۰ آموزش: وراثت و polymorphism، STL (`map/vector/algorithm`)، ذخیره و بارگذاری فایل، و گزارش‌گیری با lambda.

## معرفی

`bankpp` یک برنامهٔ خط فرمانی مدیریت حساب‌های بانکی است:

- دو نوع حساب: **Savings** (پس‌انداز با سود ماهانه) و **Checking** (جاری با overdraft و کارمزد)
- تراکنش‌ها با تاریخچهٔ کامل
- گزارش‌ها: رتبه‌بندی موجودی، جمع دارایی، تراکنش‌های بزرگ
- ذخیره/بارگذاری کامل state در فایل متنی ساده

## مفاهیم آموزشی مرتبط

| مفهوم | کجا |
|---|---|
| وراثت + `virtual` + `override` + `final` | `account.h`, `savings_account.*`, `checking_account.*` |
| کلاس abstract (pure virtual) | `Account::withdraw`, `Account::applyMonthly` |
| virtual destructor و چرایی‌اش | `account.h` |
| `unique_ptr` + `map` برای ownership | `bank.h/.cpp` |
| `[[nodiscard]]` | همهٔ متدهایی که نتیجه‌شان مهم است |
| `std::sort` / `accumulate` با lambda | `bank.cpp` (`rankedByBalance`, `totalAssets`) |
| تابعِ به‌عنوان-پارامتر (callback) | `Bank::collectTransactions` |
| exception در لایهٔ domain، چک ساده در UI | `BankError` در برابر return `bool` |
| persistence با format خط‌محور | `bank.cpp` (`save/load`) |

## معماری

```
main.cpp            ← لایهٔ UI: منو، پارس دستور، چاپ
  │
bank.h / bank.cpp   ← لایهٔ domain: مجموعهٔ حساب‌ها، گزارش‌ها، persistence
  │ (unique_ptr<Account>)
  ├─ account.h/.cpp        ← کلاس پایهٔ abstract + Transaction
  ├─ savings_account.h/.cpp
  └─ checking_account.h/.cpp
```

- `Bank` مالک (`std::map<std::string, std::unique_ptr<Account>>`) حساب‌هاست؛ کلید = شمارهٔ حساب.
- هر `Account` تاریخچهٔ `std::vector<Transaction>` خودش را نگه می‌دارد.
- `load` روی یک `Bank` موقت می‌سازد و فقط در صورت موفقیت کامل state را عوض می‌کند (نزدیک به strong guarantee).

## پیش‌نیاز

- g++ ≥ ۱۲ با پشتیبانی C++20 و GNU make.

## ساخت و اجرا (لینوکس)

```bash
cd 02-projects/project1-basic-bankpp
make                # ساخت bankpp
./bankpp            # اجرای تعاملی
make test           # تست دودی خودکار (ورودی pipe می‌شود)
make clean          # پاک‌سازی
```

اجرای مستقیم با فایل داده:

```bash
./bankpp accounts.txt     # state اولیه از فایل
```

### یک نشست نمونه

```
> open savings 1001 sara 5000
حساب ساخته شد: 1001   sara   Savings   5000.00
> open checking 2001 nima 300
> deposit 1001 1500 salary
انجام شد. موجودی جدید: 6500.00
> withdraw 2001 800 rent
انجام شد. موجودی جدید: -500.00
> month
یک ماه گذشت: سود/کارمزد اعمال شد.
> save /tmp/bank.txt
> quit
```

## فرمت فایل ذخیره

```
A <type> <id> <owner> <balance> <extra>     # extra = نرخ سود یا سقف overdraft
T <id> <kind> <amount> <balanceAfter> <note>
# خطوط با # کامنت هستند
```

## توضیح نکات کلیدی کد

- **`Account` abstract است اما data دارد** — ترکیب interface و implementation پایه، الگوی رایج وقتی همهٔ مشتق‌ها فیلد مشترک (id/owner/balance) دارند.
- **`withdraw` مقدار `bool` برمی‌گرداند نه exception** — چون «رد شدن برداشت» رویداد عادی برنامه است نه خطای غیرعادی (فصل ۱۱ آموزش: error code برای جریان عادی).
- در مقابل، `Bank::at` و `load` **exception** می‌پراند چون «نبودِ حسابی که caller ادعا می‌کند» نقض قرارداد است.
- **`rankedByBalance`**: ساخت `vector<BalanceRow>` و `std::sort` با lambda — «اول flattening، بعد الگوریتم» الگوی STL با map است چون map خودش به‌ترتیب کلید است نه مقدار.
- **`forceBalance/forceHistory`**: مسیر بازسازی state از فایل. اینها «در» را عمداً باز می‌گذارند چون load از فرآیند عادی deposit/withdraw نمی‌تواند تاریخچهٔ قدیمی را دقیق بازسازی کند.

## تمرین‌ها (۵+)

1. **انتقال بین حساب‌ها:** دستور `transfer <from> <to> <amount>` اضافه کنید — باید اتمیک باشد: یا هر دو برداشت/واریز، یا هیچ‌کدام (راهنما: اول برداشت، اگر false شد هیچ‌کاری نکن؛ بعد واریز).
2. **حساب سرمایه‌گذاری:** `InvestmentAccount` با سود متغیر ماهانه (مثلاً نرخ پایه + ۰.۱٪ به‌ازای هر ماه سپرده‌شده). `open investment ...` را هم بپذیرید.
3. **دستور `stat <id>`:** با `std::accumulate` روی `history()` آمار بدهید: تعداد تراکنش، مجموع واریزها، مجموع برداشت‌ها، میانگین مبلغ.
4. **مرتب‌سازی با انتخاب کاربر:** `list <by-balance|by-owner|by-id>` — سه lambda مختلف به `std::sort` بدهید.
5. **JSON خروجی:** خروجی `save` را به فرمت JSON ساده تغییر دهید (یا پروژهٔ ۲ را به‌عنوان کتابخانه لینک کنید!).
6. **تست با ASAN:** برنامه را با `-fsanitize=address,undefined` بیلد و `make test` را دوباره اجرا کنید — باید بدون خطای sanitizer پاس شود.

</div>
