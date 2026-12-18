// درس ۲۰: Middleware (#5) — ترکیب توابع به‌صورت زنجیره (Onion)
// اجرا: dart run examples/20_middleware.dart
//
// Middleware تابعی است که «قبل و بعد» از هندلر اصلی اجرا می‌شود.
// الگوی Onion: هر لایه درخواست را می‌گیرد، کاری می‌کند، به لایه‌ی بعد
// می‌دهد و پاسخ را در راه برگشت دوباره پردازش می‌کند.

class Request {
  final String method;
  final String path;
  final Map<String, String> headers;
  Request(this.method, this.path, {Map<String, String>? headers})
      : headers = headers ?? {};
  @override
  String toString() => '$method $path';
}

class Response {
  int status = 200;
  Map<String, String> headers = {};
  String body = '';
  @override
  String toString() => '$status {$body}';
}

// امضای middleware — «تابعِ تابع‌برگردان»:
typedef Middleware = Response Function(Request, Response Function(Request));

// Middleware پایه: اجرای مستقیم هندلر:
Response handler(Request req) {
  var res = Response()
    ..body = 'پاسخ اصلی برای ${req.path}';
  return res;
}

// اجرای زنجیره — تابع آزاد (بازگشتی):
Response _run(List<Middleware> mws, Request req, int i) {
  if (i == mws.length) return handler(req); // هسته‌ی زنجیره
  return mws[i](req, (r) => _run(mws, r, i + 1));
}

void main() {
  // ═══ چند middleware نمونه ═══

  Middleware logger = (req, next) {
    var sw = Stopwatch()..start();
    var res = next(req); // ادامه‌ی زنجیره
    sw.stop();
    print('  [logger] ${req.method} ${req.path} → ${res.status} (${sw.elapsedMicroseconds}µs)');
    return res; // پاسخ را «برمی‌گردانیم» به لایه‌ی قبلی
  };

  Middleware auth = (req, next) {
    var token = req.headers['authorization'];
    if (token == null) {
      var res = Response()
        ..status = 401
        ..body = 'ابتدا وارد شوید';
      print('  [auth] مسدود شد: توکن ندارد');
      return res; // زنجیره قطع می‌شود!
    }
    print('  [auth] توکن معتبر ✓');
    return next(req);
  };

  Middleware rateLimiter = (req, next) {
    // شبیه‌سازی: بیش از ۳ درخواست = محدود (429):
    var hits = <String>[]; // در نسخه‌ی واقعی با IP شمارش می‌شود
    if (req.headers['x-fake-over-limit'] == 'yes' && hits.length >= 0) {
      // اینجا فقط نمایش الگوست؛ پروژه‌ی اصلی محدودیت واقعی دارد
    }
    print('  [rate] درخواست ثبت شد');
    return next(req);
  };

  // ═══ ترکیب (composition): compose(mwList) یک middleware واحد می‌سازد ═══
  Response Function(Request) compose(List<Middleware> mws) =>
      (req) => _run(mws, req, 0);

  var pipeline = compose([logger, rateLimiter, auth]);

  print('── درخواست با توکن:');
  var ok = pipeline(Request('GET', '/articles', headers: {'authorization': 'Bearer xyz'}));
  print('=> $ok\n');

  print('── درخواست بدون توکن:');
  var denied = pipeline(Request('GET', '/articles'));
  print('=> $denied\n');

  print('── زنجیره با middleware اضافه‌شده (header- امنیتی):');
  Middleware securityHeaders = (req, next) {
    var res = next(req);
    res.headers['X-Frame-Options'] = 'DENY';
    print('  [security] هدر امنیتی اضافه شد');
    return res;
  };
  var full = compose([logger, securityHeaders, auth]);
  var secured = full(Request('GET', '/articles', headers: {'authorization': 't'}));
  print('=> $secured (هدرها: ${secured.headers})');
}
