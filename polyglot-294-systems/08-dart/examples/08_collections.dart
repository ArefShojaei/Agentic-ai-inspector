// درس ۰۸: List و Map و Set — ساختارهای داده‌ی کلیدی + spread و collection-if
// اجرا: dart run examples/08_collections.dart

void main() {
  // ═══ List (معادل آرایه) ═══
  var langs = <String>['Dart', 'Go', 'Rust']; // <String> تایپ لیست
  langs.add('Java');
  langs.addAll(['C#', 'Lua']);
  print('langs: $langs');
  print('اولین: ${langs.first} | آخرین: ${langs.last} | طول: ${langs.length}');
  print('شامل Dart؟ ${langs.contains('Dart')}');
  print('اندیس Go: ${langs.indexOf('Go')}');

  langs.insert(1, 'Python'); // درج در وسط
  langs.remove('Java');
  langs.removeAt(0);
  print('بعد از تغییر: $langs');

  var nums = [3, 1, 4, 1, 5, 9, 2, 6];
  nums.sort();
  print('sorted: $nums');
  print('reversed: ${nums.reversed.toList()}');
  print('زیرلیست [1..3]: ${nums.sublist(1, 4)}');
  print('جمع: ${nums.fold(0, (sum, x) => sum + x)}');

  // ═══ Map (key/value) ═══
  var ages = <String, int>{'علی': 25};
  ages['سارا'] = 30; // افزودن/ویرایش
  ages['مینا'] = 28;
  print('ages: $ages');
  print('کلیدها: ${ages.keys.toList()}');
  print('مقدارها: ${ages.values.toList()}');
  print('حضور سارا: ${ages.containsKey('سارا')}');
  ages.remove('مینا');
  print('بعد از remove: $ages');

  // update یک مقدار بر اساس خودش:
  ages['علی'] = ages['علی']! + 1;
  print('تولد علی! => ${ages['علی']}');

  // پیمایش Map:
  ages.forEach((name, age) => print('$name: $age'));

  // ═══ Set (بدون تکرار) ═══
  var tags = <String>{'dart', 'flutter'};
  tags.add('dart'); // تکراری — اضافه نمی‌شود
  tags.addAll(['web', 'dart']);
  print('tags: $tags (طول: ${tags.length})');

  // اشتراک و اجتماع:
  var a = {1, 2, 3}, b = {3, 4, 5};
  print('اجتماع: ${a.union(b)}');
  print('اشتراک: ${a.intersection(b)}');
  print('تفاضل: ${a.difference(b)}');

  // ═══ ویژگی‌های خوشمزه‌ی Dart: spread و collection-if/for ═══
  var base = [1, 2];
  var extended = [0, ...base, 3, ...?null]; // ... گسترش، ...? امن در برابر null
  print('spread: $extended');

  var valid = true;
  var config = ['debug', if (valid) 'production'];
  print('collection-if: $config');

  var squares = [for (var i = 1; i <= 5; i++) i * i];
  print('collection-for: $squares');
}
