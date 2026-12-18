// درس ۰۹: متدهای کاربردی List — where / map / forEach / reduce و متدهای دیگر
// اجرا: dart run examples/09_collection_methods.dart

import 'dart:io';

class User {
  final String name;
  final int age;
  final String role;
  const User(this.name, this.age, this.role);
  @override
  String toString() => '$name($age,$role)';
}

void main() {
  var nums = [5, 12, 8, 130, 44, 3];

  // ۱) where — فیلتر (مثل filter در JS):
  var big = nums.where((n) => n > 10).toList();
  print('بزرگ‌تر از 10: $big');

  // ۲) map — تبدیل هر عنصر:
  var doubled = nums.map((n) => n * 2).toList();
  print('دوبرابر: $doubled');

  // ۳) forEach — فقط انجام کاری روی هر عنصر (چیزی برنمی‌گرداند):
  nums.forEach((n) => stdout.write('$n '));
  print('');

  // ۴) reduce — تجمیع به یک مقدار:
  var sum = nums.reduce((acc, n) => acc + n);
  print('جمع: $sum');
  var maxN = nums.reduce((a, b) => a > b ? a : b);
  print('بیشینه: $maxN');

  // ۵) fold — مثل reduce اما با مقدار اولیه و تایپ دلخواه:
  var csv = nums.fold('', (acc, n) => acc == '' ? '$n' : '$acc,$n');
  print('CSV: $csv');

  // ۶) جستجو و بررسی:
  print('firstWhere >40: ${nums.firstWhere((n) => n > 40)}');
  print('indexWhere: ${nums.indexWhere((n) => n == 44)}');
  print('every زوج؟ ${nums.every((n) => n % 2 == 0)}');
  print('any زوج؟ ${nums.any((n) => n % 2 == 0)}');
  print('take(3): ${nums.take(3)}');
  print('skip(3): ${nums.skip(3)}');
  print('takeWhile: ${nums.takeWhile((n) => n < 100).toList()}');

  // ۷) کار روی اشیا واقعی:
  var users = [
    User('علی', 25, 'admin'),
    User('سارا', 30, 'editor'),
    User('مینا', 22, 'reader'),
    User('رضا', 35, 'editor'),
  ];
  var editors = users.where((u) => u.role == 'editor').map((u) => u.name).toList();
  print('ویراستاران: $editors');

  var avgAge = users.fold(0, (s, u) => s + u.age) / users.length;
  print('میانگین سن: $avgAge');

  // ۸) Map حاصل از List (group by دستی):
  var byRole = <String, List<String>>{};
  for (var u in users) {
    byRole.putIfAbsent(u.role, () => []).add(u.name);
  }
  print('گروه‌بندی: $byRole');

  // ۹) زنجیره‌کردن متدها (method chaining) — سبک پروژه‌های واقعی:
  var result = users
      .where((u) => u.age >= 25) // فقط 25+
      .map((u) => '${u.name}(${u.age})') // تبدیل به رشته
      .take(3)
      .toList();
  print('زنجیره: $result');

  // expand — پخش لیستِ لیست‌ها:
  var matrix = [[1, 2], [3, 4], [5]];
  print('expand: ${matrix.expand((row) => row).toList()}');
}
