// درس ۱۵: Future و async/await — برنامه‌نویسی غیرهمگام در Dart
// اجرا: dart run examples/15_async.dart
//
// Dart تک‌نخی است اما با Event Loop کارهای همزمان را مدیریت می‌کند.
// Future معادل Promise در JS است.

import 'dart:async';

// یک «عملیات زمان‌بر» را شبیه‌سازی می‌کنیم (بدون I/O واقعی):
Future<String> fetchUser(int id) {
  return Future.delayed(const Duration(milliseconds: 100), () {
    if (id <= 0) throw Exception('شناسه نامعتبر');
    return 'user#$id(علی)';
  });
}

// تابع async — با await کد غیرهمگام را مثل کد ساده می‌نویسیم:
Future<String> loadProfile(int id) async {
  var user = await fetchUser(id); // صبر کن (بدون بلاک کردن thread)
  return 'پروفایل $user';
}

void main() async {
  print('شروع...');

  // ۱) سپری‌کردن Future با then/catchError (سبک زنجیره‌ای):
  fetchUser(1).then((u) {
    print('then: $u');
    return fetchUser(2); // زنجیره
  }).then((u) {
    print('then2: $u');
  }).catchError((e) {
    print('خطای زنجیره: $e');
  });

  // ۲) async/await — تمیزتر (همیشه await Future<void>.delayed برای main):
  await Future<void>.delayed(const Duration(milliseconds: 10));
  var profile = await loadProfile(3);
  print('await: $profile');

  // ۳) خطاهای async با try/catch:
  try {
    await fetchUser(-5);
  } catch (e) {
    print('خطا گرفته شد: $e');
  }

  // ۴) چند Future همزمان — Future.wait (موازی، نه پشت‌سرهم!):
  var sw = Stopwatch()..start();
  var results = await Future.wait([
    fetchUser(4),
    fetchUser(5),
    fetchUser(6),
  ]);
  sw.stop();
  print('موازی (سه تا ۱۰۰ میلی‌ثانیه‌ای در ${sw.elapsedMilliseconds}ms): $results');

  // ۵) Future.value و Future.error:
  var ok = await Future.value('فوری حل شد');
  print('Future.value: $ok');

  // ۶) Timeout — گران‌کردن عملیات:
  try {
    await fetchUser(7).timeout(
      const Duration(milliseconds: 5),
      onTimeout: () => throw TimeoutException('طول کشید!'),
    );
  } on TimeoutException {
    print('timeout: عملیات بیش از ۵ms طول کشید');
  }

  print('پایان main — همه کارهای async تمام شد.');
}
