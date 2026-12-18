// routing/router.dart — Routing System (#1) — متد + مسیر + پارامتر + wildcard

library;

import 'dart:convert';
import '../http/message.dart';

class Route {
  final String method;
  final String path; // مثل /articles/{id}/comments
  final RegExp pattern;
  final List<String> paramNames;
  final Function(Request, Map<String, String>) handler;

  Route(this.method, this.path, this.handler)
      : pattern = _compile(path),
        paramNames = RegExp(r'\{(\w+)\}')
            .allMatches(path)
            .map((m) => m[1]!)
            .toList();

  /// /articles/{id} → ^/articles/(?<id>[^/]+)$
  static RegExp _compile(String path) {
    var escaped = RegExp.escape(path);
    var withGroups = escaped.replaceAllMapped(
      RegExp(r'\\{(\w+)\\}'),
      (m) => '(?<${m[1]}>[^/]+)',
    );
    return RegExp('^$withGroups\$');
  }
}

class Router {
  final List<Route> _routes = [];

  void get(String p, Function h) => _routes.add(Route('GET', p, h as dynamic));
  void post(String p, Function h) => _routes.add(Route('POST', p, h as dynamic));
  void put(String p, Function h) => _routes.add(Route('PUT', p, h as dynamic));
  void patch(String p, Function h) => _routes.add(Route('PATCH', p, h as dynamic));
  void delete(String p, Function h) => _routes.add(Route('DELETE', p, h as dynamic));

  /// تطبیق (method, path) → record سه‌تایی (status, params, handler|null).
  ({int status, Map<String, String> params, Route? route}) match(String method, String path) {
    var query = <String, String>{};
    var purePath = path;
    if (path.contains('?')) {
      var parts = path.split('?');
      purePath = parts[0];
      for (var kv in (parts[1]).split('&')) {
        if (kv.contains('=')) {
          var p = kv.split('=');
          query[p[0]] = Uri.decodeComponent(p[1]);
        }
      }
    }
    for (var r in _routes) {
      if (r.method != method) continue;
      var m = r.pattern.firstMatch(purePath);
      if (m == null) continue;
      var params = <String, String>{};
      for (var name in r.paramNames) {
        params[name] = Uri.decodeComponent(m.namedGroup(name)!);
      }
      params.addAll(query); // query string هم داخل params می‌آید
      return (status: 200, params: params, route: r);
    }
    return (status: 404, params: {}, route: null);
  }

  int get routeCount => _routes.length;

  /// خروجی کمکی برای مستندات.
  String routesTable() {
    var lines = <String>[];
    for (var r in _routes) {
      lines.add('${r.method.padRight(6)} ${r.path}');
    }
    return lines.join('\n');
  }
}

/// slug (#72): عنوان فارسی → slug قابل استفاده در URL.
String slugify(String title) {
  var fa = {'آ': 'a', 'ا': 'a', 'ب': 'b', 'س': 's', 'د': 'd', 'ی': 'y', 'ن': 'n', 'و': 'v'};
  var sb = StringBuffer();
  for (var ch in title.toLowerCase().runes) {
    var c = String.fromCharCode(ch);
    if (RegExp(r'[a-z0-9\u0600-\u06FF]').hasMatch(c)) {
      sb.write(fa[c] ?? c); // حروف فارسی مشهور به لاتین
    } else {
      sb.write('-'); // هرچیز دیگر → جداکننده
    }
  }
  var slug = sb.toString().replaceAll(RegExp(r'-+'), '-').replaceAll(RegExp(r'^-|-\$'), '');
  return slug;
}

// json helper اشتراکی:
Map<String, dynamic> jsonDecode(String s) => json.decode(s) as Map<String, dynamic>;
String jsonEncode(Object o, {bool pretty = false}) => pretty
    ? const JsonEncoder.withIndent(' ').convert(o)
    : json.encode(o);
