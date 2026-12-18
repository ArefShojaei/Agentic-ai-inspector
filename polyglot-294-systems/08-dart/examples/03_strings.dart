// درس ۰۳: رشته‌ها (String) و interpolation
// اجرا: dart run examples/03_strings.dart

void main() {
  var name = 'سارا';
  var lang = "Dart"; // تک‌کوتیشن و دابل‌کوتیشن هر دو معتبرند

  // ۱) Interpolation با $ و ${...} — خواناتر از + :
  print('نام: $name — زبان: $lang');
  print('طول نام: ${name.length}'); // عبارت داخل ${}
  print('سال ${2026 - 25} سالگرد تولد است');

  // ۲) اتصال و تکرار رشته:
  var full = 'Hello' ' ' + 'Dart'; // چسباندن literal ها و +
  print(full);
  print('ab' * 3); // تکرار: ababab

  // ۳) متدهای پرکاربرد:
  var text = '  Dart is Awesome  ';
  print('[${text.trim()}]'); // حذف فاصله‌ها
  print(text.toLowerCase().trim()); // dart is awesome
  print('dart'.toUpperCase()); // DART
  print('a,b,c'.split(',')); // [a, b, c]
  print('abc'.contains('b')); // true
  print('dart'.padLeft(8, '*')); // ****dart
  print('Dart'.replaceAll('D', 'd')); // dart
  print('hello'.substring(1, 4)); // ell

  // ۴) مقایسه و بررسی:
  print('abc'.startsWith('a')); // true
  print('file.dart'.endsWith('.dart')); // true
  print('x'.compareTo('y')); // منفی چون x قبل از y

  // ۵) raw string با r — escape ها کار نمی‌کنند:
  print(r'خط جدید:\n همان‌طور چاپ می‌شود');
  print('بدون r:\nاینجا خط جدید واقعی است');

  // ۶) StringBuffer برای ساخت رشته در حلقه (کارآمد):
  var buf = StringBuffer();
  for (var i = 1; i <= 5; i++) {
    buf.write('گام $i; ');
  }
  print(buf.toString());

  // ۷) بررسی null روی رشته nullable با ?:
  String? maybe;
  print(maybe?.length); // null — بدون کرش
  print(maybe?.isEmpty ?? 'مقدار null است');
}
