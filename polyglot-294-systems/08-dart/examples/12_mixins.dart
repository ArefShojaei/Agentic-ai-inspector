// درس ۱۲: Mixin و Interface (ضمنی) — دو ستون سیستم‌های واقعی Dart
// اجرا: dart run examples/12_mixins.dart

// ═══ Mixin: قابلیت‌های قابل «ترکیب» — Dart وراثت چندگانه ندارد، mixin دارد ═══
mixin Logger {
  void log(String msg) => print('[LOG] $msg');
}

mixin Timestamped {
  DateTime get createdAt => DateTime.now();
}

mixin Counter {
  int _count = 0;
  int get count => _count;
  void increment() => _count++;
}

// class ... with A, B — ترکیب چند mixin:
class Service with Logger, Timestamped, Counter {
  final String name;
  Service(this.name);
  void run() {
    increment();
    log('$name اجرا شد (بار شماره $count)');
  }
}

// mixin می‌تواند به میزبانِ خود «نیازمندی» تحمیل کند (on):
mixin Sharable on Logger {
  void share(String what) {
    log('همه‌رسانی: $what');
  }
}

class Feed with Logger, Sharable {
  void post(String title) {
    log('انتشار: $title');
    share(title);
  }
}

// ═══ Interface: در Dart هر کلاس، ضمناً یک interface است ═══
// با implements همه‌ی اعضا را دوباره (باید) پیاده می‌کنید:
abstract class Repository {
  String findAll();
  String findById(int id);
}

class MemoryRepo implements Repository {
  @override
  String findAll() => 'همه رکوردها از حافظه';
  @override
  String findById(int id) => 'رکورد $id از حافظه';
}

// implements چندگانه (multi-interface):
class Cache implements Repository, Comparable<Cache> {
  @override
  String findAll() => 'همه از کش';
  @override
  String findById(int id) => 'کش miss → رکورد $id';
  @override
  int compareTo(Cache other) => 0; // برای نمونه
}

void main() {
  var svc = Service('SearchEngine');
  svc.run();
  svc.run();
  svc.run();
  print('سرویس ساخته شد در: ${svc.createdAt}');
  print('');

  Feed().post('آموزش Dart');
  print('');

  // چندریختی interface:
  Repository repo = MemoryRepo();
  print(repo.findAll());
  print(repo.findById(7));

  Repository cached = Cache();
  print(cached.findAll());

  // هر کلاس Dart یک interface ضمنی است:
  var langs = ['Dart', 'Go'];
  print('Iterable؟ ${langs is Iterable<String>}');
  print('List؟ ${langs is List<String>}');
}
