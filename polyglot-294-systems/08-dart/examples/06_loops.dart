// درس ۰۶: حلقه‌ها — for / for-in / while / do-while
// اجرا: dart run examples/06_loops.dart

void main() {
  // ۱) حلقه کلاسیک C-style:
  for (var i = 1; i <= 5; i++) {
    print('شماره: $i');
  }

  // ۲) for-in روی List:
  var langs = ['Dart', 'Python', 'Go'];
  for (var lang in langs) {
    print('زبان: $lang');
  }

  // ۳) for-in روی Map (هر جفت key/value):
  var users = {'ali': 25, 'sara': 30};
  for (var entry in users.entries) {
    print('${entry.key} => ${entry.value} ساله');
  }

  // ۴) while:
  var n = 3;
  while (n > 0) {
    print('while: $n');
    n--;
  }

  // ۵) do-while — حداقل یک بار اجرا می‌شود:
  var k = 5;
  do {
    print('do-while: $k');
    k--;
  } while (k > 3);

  // ۶) break و continue:
  for (var i = 1; i <= 10; i++) {
    if (i == 8) break; // پایان حلقه
    if (i % 2 == 0) continue; // رد کردن زوج‌ها
    print('فرد: $i');
  }

  // ۷) label برای break از حلقه تو در تو (نادر اما مفید):
  outer:
  for (var i = 1; i <= 3; i++) {
    for (var j = 1; j <= 3; j++) {
      if (i * j > 4) continue outer;
      print('i=$i j=$j ضرب=${i * j}');
    }
  }
}
