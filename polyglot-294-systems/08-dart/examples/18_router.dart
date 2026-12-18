// درس ۱۸: سیستم Routing (#1) — تطبیق مسیر با RegExp + پارامترها
// اجرا: dart run examples/18_router.dart
//
// Router قلب هر فریم‌ورک است: متد + مسیر را می‌گیرد و هندلر مربوطه را صدا می‌زند.
// مسیرهای پارامتری مثل /articles/{id} را با RegExp تطبیق می‌دهیم.

class Route {
  final String method; // GET, POST, ...
  final String path; // /articles/{id}
  final RegExp pattern; // نسخه‌ی کامپایل‌شده
  final List<String> params; // [id]
  final Function(Map<String, String>) handler;
  Route(this.method, this.path, this.handler)
      : pattern = RegExp(
          '^${RegExp.escape(path).replaceAllMapped(RegExp(r'\\{(\w+)\\}'), (m) => '(?<${m[1]}>[^/]+)')}\$',
        ),
        params = RegExp(r'\{(\w+)\}').allMatches(path).map((m) => m[1]!).toList();
}

class Router {
  final List<Route> _routes = [];

  void get(String path, Function(Map<String, String>) h) => _add('GET', path, h);
  void post(String path, Function(Map<String, String>) h) => _add('POST', path, h);
  void _add(String m, String p, Function(Map<String, String>) h) =>
      _routes.add(Route(m, p, h));

  // پیدا کردن هندلر با متد + مسیر:
  (int, Map<String, String>, Function(Map<String, String>)?) match(String method, String uri) {
    for (var r in _routes) {
      if (r.method != method) continue;
      var m = r.pattern.firstMatch(uri);
      if (m == null) continue;
      var params = <String, String>{};
      for (var p in r.params) {
        params[p] = m.namedGroup(p)!; // استخراج پارامتر با named group
      }
      return (200, params, r.handler);
    }
    return (404, {}, null); // مسیر ناشناخته
  }
}

void main() {
  var router = Router();
  router.get('/articles', (p) => print('لیست همه مقالات'));
  router.get('/articles/{id}', (p) => print('مقاله با شناسه ${p['id']}'));
  router.post('/articles/{id}/comments', (p) => print('دیدگاه برای مقاله ${p['id']}'));
  router.get('/users/{uid}/posts/{pid}', (p) => print('پست ${p['pid']} از کاربر ${p['uid']}'));

  // شبیه‌سازی چند درخواست:
  var requests = [
    ('GET', '/articles'),
    ('GET', '/articles/42'),
    ('POST', '/articles/42/comments'),
    ('GET', '/users/7/posts/15'),
    ('GET', '/unknown'), // باید 404 بدهد
    ('POST', '/articles'), // متد غلط => 404 (method+path جفت تطبیق می‌شوند)
  ];

  for (var (method, uri) in requests) {
    var (status, params, handler) = router.match(method, uri);
    if (handler == null) {
      print('[$method $uri] → 404 پیدا نشد');
    } else {
      print('[$method $uri] → $status (params: $params)');
      handler(params); // اجرای هندلر
    }
  }
}
