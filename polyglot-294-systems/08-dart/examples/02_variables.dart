// درس ۰۲: متغیرها — var / final / const و انواع داده
// اجرا: dart run examples/02_variables.dart
//
// Dart تایپ‌دار است اما هوشمند: با var نوع را از مقدار حدس می‌زند (type inference).

void main() {
  // ۱) var: متغیر قابل تغییر
  var name = 'علی'; // نوع String استفاده می‌شود
  var age = 25; // int
  var price = 19.99; // double
  var isActive = true; // bool
  name = 'سارا'; // OK — var قابل تغییر است
  print('name=$name age=$age price=$price isActive=$isActive');

  // ۲) تایپ صریح — مثل زبان‌های استاتیک:
  String city = 'تهران';
  int population = 9_000_000; // _ برای خوانایی اعداد بزرگ
  double rate = 12.5;
  print('city=$city population=$population rate=$rate');

  // ۳) final: فقط یک بار مقدار می‌گیرد (در زمان اجرا)
  final now = DateTime.now(); // مقدارش موقع اجرا معلوم می‌شود
  print('final now=$now');

  // ۴) const: ثابت کامپایل‌وقت — سریع‌تر و سخت‌گیرتر
  const pi = 3.14159;
  const maxSize = 100;
  print('pi=$pi maxSize=$maxSize');
  // const pi = 3.14; // خطا: نمی‌شود دوباره مقدار داد

  // ۵) nullable و null — پایه‌ی «null safety» در Dart
  String? nickname; // علامت ? یعنی می‌تواند null باشد
  print('nickname=$nickname'); // null
  nickname = 'ali_dev';
  print('nickname=$nickname');

  // ۶) dynamic: تایپ پویا (فقط وقتی واقعاً لازم است!)
  dynamic anything = 'متن';
  anything = 123; // بدون خطا — ولی ریسکی است
  print('anything=$anything');

  // ۷) num: پدرِ int و double
  num n = 10;
  n = 10.5; // num هر دو را می‌پذیرد
  print('n=$n');

  // تایپ‌های اصلی Dart: int, double, num, String, bool, List, Map, Set, Runes, Symbol
  print('انواع را یاد گرفتیم!');
}
