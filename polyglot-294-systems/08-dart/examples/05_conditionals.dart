// درس ۰۵: شرط‌ها — if / else if / switch و عبارت switch (Dart 3)
// اجرا: dart run examples/05_conditionals.dart

void main() {
  var score = 85;

  // ۱) if / else if / else — کلاسیک:
  if (score >= 90) {
    print('عالی (A)');
  } else if (score >= 80) {
    print('خوب (B)');
  } else {
    print('نیاز به تلاش بیشتر');
  }

  // ۲) شرط با null-check:
  String? token;
  if (token == null) print('کاربر مهمان است');
  token = 'abc';
  if (token != null) print('کاربر لاگین است: $token');

  // ۳) switch کلاسیک روی مقادیر ثابت:
  var role = 'admin';
  switch (role) {
    case 'admin':
      print('دسترسی کامل');
      break; // در Dart (بدون pattern) break لازم است
    case 'editor':
      print('فقط محتوا');
      break;
    default:
      print('کاربر عادی');
  }

  // ۴) عبارت switch (Dart 3+) — بدون break، «مقدار برمی‌گرداند»:
  var code = 404;
  var label = switch (code) {
    200 => 'OK',
    401 => 'احراز هویت لازم است',
    403 => 'دسترسی ندارید',
    404 => 'پیدا نشد',
    _ => 'کد ناشناخته', // _ یعنی default
  };
  print('switch-expression => $label');

  // ۵) if به عنوان عبارت (ternary):
  var hour = 14;
  var greeting = hour < 12 ? 'صبح بخیر' : 'عصر بخیر';
  print(greeting);

  // ۶) even/odd با استفاده از %:
  for (var n in [3, 8, 15]) {
    var kind = n % 2 == 0 ? 'زوج' : 'فرد';
    print('$n $kind است');
  }
}
