// http/message.dart — Request (#3) + Response (#4) + Rate Limiter (#39)

library;

import 'dart:convert';

class Request {
  final String method;
  final String path;
  final Map<String, String> headers;
  final Map<String, dynamic> body;

  Request(this.method, this.path, {Map<String, String>? headers, Map<String, dynamic>? body})
      : headers = headers ?? const {},
        body = body ?? const {};

  /// شبیه‌سازی IP برای rate limit (از هدر یا مقدار پیش‌فرض):
  String get ip => headers['x-forwarded-for'] ?? headers['x-client-ip'] ?? '127.0.0.1';

  /// توکن از هدر Authorization.
  String? get bearerToken {
    var h = headers['authorization'];
    if (h == null || !h.startsWith('Bearer ')) return null;
    var t = h.substring(7).trim();
    return t.isEmpty ? null : t;
  }
}

class Response {
  final int status;
  final Map<String, dynamic> body;
  final Map<String, String> headers = {'Content-Type': 'application/json; charset=utf-8'};

  Response([this.status = 200, this.body = const {}]);

  static Response json([Map<String, dynamic> body = const {}, int status = 200]) =>
      Response(status, body);

  String get pretty => const JsonEncoder.withIndent(' ').convert(body);
}

/// Rate Limiter (#39) — پنجره‌ی زمانی روی IP.
/// [max] صفر یا منفی یعنی بدون محدودیت.
class RateLimiter {
  final int max;
  final int windowMs;
  final Map<String, List<int>> _hits = {};

  RateLimiter(this.max, this.windowMs);

  bool allow(String key) {
    if (max <= 0) return true; // غیرفعال
    var now = DateTime.now().millisecondsSinceEpoch;
    var hits = (_hits[key] ??= []).where((t) => now - t < windowMs).toList();
    _hits[key] = hits;
    if (hits.length >= max) return false;
    hits.add(now);
    return true;
  }
}
