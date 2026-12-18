// درس ۱۹: Container و DI (#7, #8) — Map<Type, Object Function()>
// اجرا: dart run examples/19_container.dart
//
// Service Container «جعبه‌ی سرویس‌ها» است: به‌جای ساخت دستی وابستگی‌ها،
// از Container می‌گیریم. این همان Dependency Injection است که پروژه‌های
// بزرگ را قابل‌تست می‌کند.

// سرویس‌های نمونه:
class Logger {
  void info(String m) => print('  [log] $m');
}

class Database {
  final Logger logger;
  Database(this.logger); // وابستگی: Logger
  void query(String sql) {
    logger.info('اجرای کوئری: $sql'); // سرویس تزریق‌شده را استفاده می‌کنیم
  }
}

class UserRepository {
  final Database db;
  final Logger logger;
  UserRepository(this.db, this.logger);
  void all() {
    logger.info('واکشی کاربران');
    db.query('SELECT * FROM users');
  }
}

// ═══ Container: Map<Type, factory function> ═══
class Container {
  final Map<Type, Object Function()> _factories = {}; // سرویس‌های معمولی
  final Map<Type, Object> _singletons = {}; // نمونه‌های ذخیره‌شده
  final Set<Type> _singletonTypes = {};

  // ثبت کارخانه (هر بار نمونه‌ی جدید):
  void bind<T>(T Function() factory, {bool singleton = false}) {
    _factories[T] = factory as Object Function(); // cast به تایپ ذخیره‌ی Map
    if (singleton) _singletonTypes.add(T);
  }

  // رزولو با تایپ — بازگشتی وابستگی‌ها را هم حل می‌کند:
  T resolve<T>() {
    // singleton قبلاً ساخته شده؟
    if (_singletonTypes.contains(T) && _singletons.containsKey(T)) {
      return _singletons[T] as T;
    }
    var factory = _factories[T];
    if (factory == null) throw StateError('سرویس ${T.toString()} ثبت نشده!');
    var instance = factory() as T;
    if (_singletonTypes.contains(T)) _singletons[T] = instance as Object;
    return instance;
  }

  bool has<T>() => _factories.containsKey(T);
}

void main() {
  var c = Container();

  // ثبت وابستگی‌ها (ترتیب مهم نیست چون resolve بازگشتی است):
  c.bind<Logger>(() => Logger(), singleton: true); // Logger فقط یک بار ساخته می‌شود
  c.bind<Database>(() => Database(c.resolve<Logger>()));
  c.bind<UserRepository>(() => UserRepository(c.resolve<Database>(), c.resolve<Logger>()));

  print('Logger ثبت شده؟ ${c.has<Logger>()}');
  print('Auth ثبت شده؟ ${c.has<Comparable>()}');

  // رزولو و استفاده:
  var repo = c.resolve<UserRepository>();
  repo.all();

  // تست singleton: هر دو resolve باید «یک» نمونه باشند:
  var l1 = c.resolve<Logger>();
  var l2 = c.resolve<Logger>();
  print('Logger singleton است؟ ${identical(l1, l2)}'); // true

  var d1 = c.resolve<Database>();
  var d2 = c.resolve<Database>();
  print('Database هر بار جدید است؟ ${!identical(d1, d2)}'); // true

  // تایپ‌امنیتی: resolve<T> تایپ اشتباه نمی‌دهد:
  try {
    c.resolve<String>(); // ثبت نشده
  } on StateError catch (e) {
    print('خطای container: ${e.message}');
  }
}
