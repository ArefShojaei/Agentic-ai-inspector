// درس ۱۷: Stream — دنباله‌ی رویدادها (مثل Event Bus و دیتای زنده)
// اجرا: dart run examples/17_stream.dart
//
// Future = یک مقدار در آینده | Stream = دنباله‌ای از مقدارها در طول زمان.

import 'dart:async';

// ساخت Stream با StreamController — مثل EventEmitter:
Stream<int> counter(int from, int to, {Duration step = const Duration(milliseconds: 50)}) {
  var controller = StreamController<int>();
  var i = from;
  Timer.periodic(step, (t) {
    if (i > to) {
      controller.close();
      t.cancel();
    } else {
      controller.add(i++); // انتشار مقدار بعدی
    }
  });
  return controller.stream;
}

void main() async {
  // ۱) گوش دادن به Stream (subscribe):
  print('── listen روی counter(1,5):');
  var sub = counter(1, 5).listen(
    (n) => print('دریافت شد: $n'),
    onDone: () => print('تمام شد ✅'),
    onError: (e) => print('خطا: $e'),
  );
  await sub.asFuture<void>().catchError((_) {});

  // ۲) استفاده با await for — خواناتر:
  print('── await for روی counter(10,12):');
  await for (var n in counter(10, 12)) {
    print('await for: $n');
  }

  // ۳) متدهای تبدیلی Stream — مثل لیست‌ها:
  print('── map و where:');
  await for (var n in counter(1, 8).where((x) => x.isEven).map((x) => x * 10)) {
    print('تبدیل‌شده: $n');
  }

  // ۴) Stream.fromIterable و Stream.fromFutures:
  print('── fromIterable:');
  await for (var name in Stream.fromIterable(['علی', 'سارا', 'مینا'])) {
    print('کاربر: $name');
  }

  // ۵) اولین مقدار / کل مقادیر:
  var first = await counter(100, 103).first;
  print('first: $first');

  var all = await counter(20, 22).toList();
  print('toList: $all');

  // ۶) cancel کردن اشتراک (مثلاً بعد از ۳ مقدار):
  print('── cancel بعد از ۳ مقدار:');
  late StreamSubscription<int> s2;
  s2 = counter(1, 100).listen((n) {
    print('n=$n');
    if (n == 3) s2.cancel();
  });
  await Future<void>.delayed(const Duration(milliseconds: 200));

  print('درس Stream تمام شد.');
}
