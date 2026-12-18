// درس ۰۴: عملگرها — حسابی، مقایسه، منطقی، null-aware و cascade
// اجرا: dart run examples/04_operators.dart

void main() {
  // ۱) حسابی:
  var a = 7, b = 3;
  print('a+b=${a + b} a-b=${a - b} a*b=${a * b} a/b=${a / b}'); // / همیشه double می‌دهد: 2.333...
  print('a~/b=${a ~/ b} (تقسیم صحیح)  a%b=${a % b} (باقیمانده)');
  a++; print('a++ => $a');
  a += 10; print('a+=10 => $a');

  // ۲) مقایسه و برابری:
  print('5==5.0: ${5 == 5.0}'); // true — برابریِ «مقدار»
  print('identical(1,1): ${identical(1, 1)}'); // true — عدد صحیح کش می‌شود
  var s1 = 'dart', s2 = 'dart';
  print('s1==s2: ${s1 == s2}  identical: ${identical(s1, s2)}'); // == true

  // ۳) منطقی: ! && ||
  var isAdult = true, hasTicket = false;
  print('ورود مجاز: ${isAdult && hasTicket}');
  print('اخطار: ${isAdult || hasTicket}');

  // ۴) عملگرهای null-aware — ویژگی عالی Dart:
  int? x;
  x ??= 99; // فقط اگر null بود مقدار بده
  print('x ??= 99 => $x');
  int? y = null;
  print('y ?? 0 => ${y ?? 0}'); // اگر null بود مقدار جایگزین
  List<String>? tags;
  print('tags?.length => ${tags?.length}'); // فراخوانی امن روی null
  print('tags ?? [] => ${tags ?? []}');

  // ۵) شرطی سه‌تایی و اگر-اگر (collection if بعدها):
  var age = 20;
  print(age >= 18 ? 'بزرگسال' : 'نوجوان');

  // ۶) عملگر cascade (..) — چند عمل روی یک شیء بدون تکرار نام:
  var list = <int>[]
    ..add(10)
    ..add(20)
    ..add(30)
    ..addAll([40, 50]);
  print('cascade list: $list  (طول: ${list.length})');

  // ۷) عملگر ? : روی type test: is و as
  Object obj = 'من یک رشته‌ام';
  if (obj is String) print('طولش: ${obj.length}'); // بعد از is، خودکار cast می‌شود

  // ۸) spread (...) بعداً در درس collection ها!
  print('عملگرها تمام شد.');
}
