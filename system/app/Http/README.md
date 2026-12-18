# ماژول Http — کنترلرهای REST نمونه

## چی هست؟
نمونه‌ی «لایه‌ی نازک» HTTP: هیچ منطق کسب‌وکاری این‌جا نیست.

## فایل‌ها
| فایل | نقش |
|---|---|
| `PostApiController.php` | index/show/store + اعتبارسنجی + 401/404 از Exception Handler |
| `NotificationApiController.php` | زنگ اعلان: unread + markRead |

## نکته‌ی طراحی
پاسخ استاندارد: `{success, data, meta}` — و خطا از Handler:
`{success: false, message}` با کد درست (401/403/404/422/429).

## فیچرهای قابل ساخت
- هر REST API؛ همین الگو را برای Product/Order/Comment تکرار کنید
