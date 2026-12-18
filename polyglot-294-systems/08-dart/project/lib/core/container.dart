// core/container.dart — Service Container (#7) + Dependency Injection (#8)
// جعبه‌ی سرویس‌ها: Map<Type, factory> + singleton ها.

library;

class Container {
  final Map<Type, Object Function()> _factories = {};
  final Map<Type, Object> _singletons = {};
  final Set<Type> _singletonTypes = {};

  /// ثبت کارخانه‌ی سرویس — singleton یعنی فقط یک نمونه ساخته شود.
  void bind<T>(T Function() factory, {bool singleton = false}) {
    _factories[T] = factory as Object Function();
    if (singleton) _singletonTypes.add(T);
  }

  /// ثبت مستقیم یک نمونه (instance binding).
  void instance<T>(T value) {
    _factories[T] = () => value as Object;
    _singletons[T] = value as Object;
    _singletonTypes.add(T);
  }

  /// حل وابستگی — بازگشتی (سرویس‌ها می‌توانند resolve کنند).
  T resolve<T>() {
    if (_singletonTypes.contains(T) && _singletons.containsKey(T)) {
      return _singletons[T] as T;
    }
    var factory = _factories[T];
    if (factory == null) {
      throw StateError('سرویس ${T.toString()} در Container ثبت نشده است');
    }
    var obj = factory() as T;
    if (_singletonTypes.contains(T)) _singletons[T] = obj as Object;
    return obj;
  }

  bool has<T>() => _factories.containsKey(T);
}
