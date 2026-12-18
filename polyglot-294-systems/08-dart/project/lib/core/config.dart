// core/config.dart — Configuration (#9) + Environment (#10)
// خواندن تنظیمات و متغیرهای محیطی (شبیه‌سازی‌شده — بدون فایل واقعی).

library;

class Config {
  final Map<String, dynamic> _data;

  Config._(this._data);

  /// ساخت با مقادیر پیش‌فرض + override از env (در دمو: env شبیه‌سازی می‌شود).
  factory Config.load({Map<String, String>? env}) {
    var envMap = env ?? <String, String>{};
    var defaults = <String, dynamic>{
      'app.name': 'MiniFW (Dart)',
      'app.debug': true,
      'app.secret': 'dev-secret',
      'auth.tokenTtl': 3600,
      'ratelimit.max': 40, // بیشینه درخواست در بازه (دمو: آزادانه)
      'ratelimit.windowMs': 10000,
      'queue.maxRetries': 3,
    };
    // env روی config اولویت دارد (APP_ENV → app.env و غیره):
    if (envMap.containsKey('APP_ENV')) defaults['app.env'] = envMap['APP_ENV'];
    if (envMap.containsKey('APP_SECRET')) defaults['app.secret'] = envMap['APP_SECRET'];
    return Config._(defaults);
  }

  dynamic get(String key, [dynamic fallback]) =>
      _data.containsKey(key) ? _data[key] : fallback;

  String str(String key) => get(key).toString();
  int intOf(String key) => get(key) as int;
  bool boolOf(String key) => get(key) as bool;
}
