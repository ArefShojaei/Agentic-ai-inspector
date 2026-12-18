// درس ۱۳: Generics — کد تایپ‌امن و قابل استفاده‌ی مجدد
// اجرا: dart run examples/13_generics.dart

// ۱) کلاس generic — T یک «متغیر تایپ» است:
class Box<T> {
  final T value;
  const Box(this.value);
  Box<R> map<R>(R Function(T) f) => Box<R>(f(value));
}

// ۲) کلاس generic با دو تایپ:
class Pair<K, V> {
  final K key;
  final V value;
  const Pair(this.key, this.value);
  @override
  String toString() => '($key → $value)';
}

// ۳) محدود کردن T به یک تایپ خاص (bounded):
class Repository<T extends Identifiable> {
  final Map<int, T> _store = {};
  int _nextId = 1;

  T save(T item) {
    _store[_nextId] = item;
    print('ذخیره شد: ${item.label} با شناسه $_nextId');
    return _store[_nextId++]!;
  }

  T? findById(int id) => _store[id];
  List<T> findAll() => _store.values.toList();

  // متد generic روی متد هم می‌تواند:
  List<R> pluck<R>(R Function(T) f) =>
      _store.values.map(f).toList();
}

mixin Identifiable {
  int get id;
  String get label;
}

class Article with Identifiable {
  @override
  final int id;
  final String title;
  Article(this.id, this.title);
  @override
  String get label => 'Article#$id($title)';
}

// ۴) متد generic ساده:
T firstOf<T>(List<T> xs) => xs.first;

void main() {
  // type safety:
  var box = Box<int>(42);
  print('Box<int>: ${box.value + 1}'); // می‌دانیم int است
  // Box<int> bad = Box<int>('x'); // خطای کامپایل — امنیت generics

  var mapped = box.map((n) => 'عدد $n'); // تبدیل تایپ
  print('mapped: ${mapped.value}');

  var pairs = [Pair('name', 'سارا'), Pair('age', 30)];
  print('pairs: $pairs');

  // Repository typed:
  var articles = Repository<Article>()
    ..save(Article(0, 'آموزش Dart'))
    ..save(Article(0, 'آموزش Flutter'));
  print('همه: ${articles.findAll()}');
  print('pluck تیترها: ${articles.pluck((a) => a.title)}');
  print('پیدا کردن #1: ${articles.findById(1)?.label}');

  // inference — تایپ حدس زده می‌شود:
  var n = firstOf([10, 20, 30]);
  print('firstOf inference: $n (تایپ: ${n.runtimeType})');
  var s = firstOf(['a', 'b']);
  print('firstOf رشته: $s');
}
