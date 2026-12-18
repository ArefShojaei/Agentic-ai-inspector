# ماژول Commerce — فروشگاه، کیف پول و فاکتور

## چی هست؟
فروشگاه کامل: کاتالوگ، سبد، تخفیف، سفارش، پرداخت، کیف پول Ledger-محور، فاکتور.

## فایل‌ها
| فایل | نقش |
|---|---|
| `ProductService.php` | کاتالوگ + قیمت (عدد صحیح؛ پول اعشار ندارد!) |
| `InventoryService.php` | رزرو **اتمیک** (UPDATE...WHERE qty>=n) — ضد فروش بیش از موجودی |
| `CartService.php` | سبد مهمان→عضو (merge) با رزرو موجودی زنده |
| `CouponService.php` | percent/fixed + سقف + حداقل سبد + ظرفیت مصرف |
| `OrderService.php` | سفارش با **snapshot قیمت** + چرخه‌ی وضعیت |
| `PaymentGateway.php` + `FakePaymentGateway.php` | قرارداد درگاه (زرین‌پال همین را پیاده می‌کند) |
| `WalletService.php` | **Ledger**: موجودی = SUM(تراکنش‌ها)؛ قابل‌حساب‌رسی |
| `WalletPayment.php` | پرداخت سفارش از کیف پول |
| `InvoiceService.php` | شماره‌گذاری ۱۴۰۵-۰۰۰۱ و صدور خودکار بعد از پرداخت |

## مثال
```php
$order = $orders->createFromCart($cartId, $userId, 'NOWRUZ20');
$paid  = $walletPay->pay($userId, $order['id']);
// رویداد order.paid → اعلان + صدور فاکتور (اتوماتیک)
```

## نکته‌ی طلایی
کیف پول فقط با ستون balance نیست: race condition و audit ندارد.
Ledger یعنی هر ریال یک ردیف تاریخ دارد.

## فیچرهای قابل ساخت
- فروشگاه کامل، اشتراک دوره‌ای، کیف پول قابل شارژ، گزارش مالی قابل‌اعتماد
