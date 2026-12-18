// درس ۱۶: Records و Pattern Matching — ویژگی‌های Dart 3
// اجرا: dart run examples/16_patterns.dart
//
// Records: چند مقدار را در یک «رکورد» بسته‌بندی می‌کنیم (بدون کلاس).
// Pattern matching: تجزیه‌ی ساختارها با switch مدرن.

// تابعی که Record برمی‌گرداند — چند خروجی بدون کلاس:
(int, String) parseStatus(int code) {
  switch (code) {
    case 200:
      return (200, 'OK');
    case 404:
      return (404, 'پیدا نشد');
    default:
      return (code, 'نامشخص');
  }
}

// Record با فیلد نام‌دار — خوانایی بیشتر:
({int min, int max}) ageRange(String role) => switch (role) {
      'admin' => (min: 25, max: 60),
      'editor' => (min: 22, max: 55),
      _ => (min: 18, max: 99),
    };

void main() {
  // ═══ Records ═══
  var point = (3, 5); // رکورد موقعیتی (positional)
  print('point: $point');
  print('اولی: ${point.$1} دومی: ${point.$2}');

  var user = (name: 'سارا', age: 30, active: true); // رکورد نام‌دار
  print('user: $user');
  print('${user.name} — ${user.age} ساله');

  // مقایسه‌ی ساختاری (structural equality) — رایگان!
  print('(1,2)==(1,2): ${(1, 2) == (1, 2)}'); // true

  // destructuring رکورد نام‌دار — با نام فیلدها:
  var (code, text) = parseStatus(404);
  print('تجزیه: code=$code text=$text');

  var (min: minAge, max: maxAge) = ageRange('admin'); // الگوی نام‌دار
  print('بازه ادمین: $minAge..$maxAge');

  // ═══ Pattern Matching (Dart 3) ═══
  // switch کامل با pattern ها — مثل تطبیق در زبان‌های functional:
  Object command = ('login', 'ali', true);

  var result = switch (command) {
    ('health',) => 'بررسی سلامت',
    ('login', var user, var ok) when ok == true => 'خوش آمدی $user',
    ('login', var user, _) => 'ناموفق: $user',
    ('article', int id) => 'مقاله#$id',
    (String s,) => 'فرمان رشته‌ای: $s',
    _ => 'فرمان ناشناخته',
  };
  print('pattern switch: $result');

  // pattern روی List:
  var nums = [1, 2, 3, 4];
  switch (nums) {
    case [1, 2, ...var rest]:
      print('دو اول ثابت، بقیه: $rest');
    default:
      print('نامطبوع');
  }

  // pattern روی Map + شرط when:
  var httpError = {'status': 403, 'path': '/admin'};
  switch (httpError) {
    case {'status': 401}:
      print('نیاز به لاگین');
    case {'status': 403 || 404 || 422, 'path': var p}:
      print('خطای ۴xx روی $p');
    default:
      print('سایر');
  }

  // if-case pattern:
  if (command case ('login', var u, true)) {
    print('if-case: لاگین موفق $u');
  }

  // pattern در for loop با destructure:
  var pairs = {('علی', 25), ('سارا', 30)};
  for (var (n, a) in pairs) {
    print('حلقه: $n => $a');
  }
}
