// درس ۲۳: Repository (#128) + Event Bus (#11-13) — لایه داده و رویدادها
// اجرا: dart run examples/23_repository_events.dart

import 'dart:math';

// ═══ لایه Model ═══
class Article {
  int? id;
  final String title;
  bool deleted = false; // Soft Delete (#147): حذف منطقی
  Article(this.title, [this.id]);
  @override
  String toString() => 'Article#$id($title${deleted ? '، حذف‌شده' : ''})';
}

// ═══ Repository: لایه داده پشت interface — سرویس‌ها به دیتابیس وصل نیستند ═══
abstract class ArticleRepository {
  Article save(Article a);
  List<Article> findAll(); // فقط غیرحذف‌شده‌ها
  Article? findById(int id);
  void softDelete(int id);
}

// پیاده‌سازی درون‌حافظه‌ای (در پروژه واقعی: DatabaseRepository):
class MemoryArticleRepository implements ArticleRepository {
  final Map<int, Article> _rows = {};
  int _nextId = 1;

  @override
  Article save(Article a) {
    a.id ??= _nextId++;
    _rows[a.id!] = a;
    return a;
  }

  @override
  List<Article> findAll() => _rows.values.where((a) => !a.deleted).toList();

  @override
  Article? findById(int id) {
    var a = _rows[id];
    return (a == null || a.deleted) ? null : a;
  }

  @override
  void softDelete(int id) {
    _rows[id]?.deleted = true; // رکورد می‌ماند ولی «حذف‌شده» است
  }
}

// ═══ Event Bus: انتشار رویداد بدون اتصال مستقیم فرستنده/گیرنده ═══
class EventBus {
  final Map<String, List<void Function(dynamic)>> _listeners = {};

  void on(String event, void Function(dynamic) listener) =>
      _listeners.putIfAbsent(event, () => []).add(listener);

  void emit(String event, [dynamic payload]) {
    print('  ⚡event: $event');
    for (var l in _listeners[event] ?? const []) {
      l(payload); // همه‌ی شنونده‌ها
    }
  }
}

// ═══ Service: منطق اصلی — Repository + Event را ترکیب می‌کند ═══
class ArticleService {
  final ArticleRepository repo; // تزریق از بیرون (DI)
  final EventBus bus;
  ArticleService(this.repo, this.bus);

  Article publish(String title) {
    var a = repo.save(Article(title));
    bus.emit('article.published', a); // جانبی‌ها را خودم انجام نمی‌دهم!
    return a;
  }

  void remove(int id) {
    repo.softDelete(id);
    bus.emit('article.deleted', id);
  }
}

void main() {
  var bus = EventBus();
  var repo = MemoryArticleRepository();
  var service = ArticleService(repo, bus);

  // شنونده‌ها (observer ها) — loose coupling:
  bus.on('article.published', (a) => print('  [اطلاع‌رسانی] مقاله «${(a as Article).title}» منتشر شد'));
  bus.on('article.published', (a) => print('  [کش] invalidate شد'));
  bus.on('article.deleted', (id) => print('  [audit] مقاله $id حذف منطقی شد'));

  print('── انتشار مقاله‌ها:');
  service.publish('آموزش Dart از صفر');
  service.publish('Dart برای بک‌اند');
  service.publish('Records و Pattern ها');
  print('');

  print('── لیست (قبل از حذف): ${repo.findAll()}');
  print('');

  print('── حذف منطقی مقاله ۲:');
  service.remove(2);
  print('لیست بعد از حذف: ${repo.findAll()}');
  print('findById(2) => ${repo.findById(2)}'); // null — انگار وجود ندارد
  print('');

  // فایده Repository: سرویس بدون تغییر کار می‌کند با هر پیاده‌سازی:
  print('── تعویض پیاده‌سازی (با شبکه/فایل) بدون تغییر سرویس — الگوی Repository ✓');
  print('Seed تصادفی برای اثبات عدم وابستگی: ${Random().nextInt(10)}');
}
