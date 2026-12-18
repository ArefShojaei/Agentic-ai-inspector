// middleware/pipeline.dart — Middleware System (#5) با الگوی Onion
// + Middleware های آماده: Logger، RateLimiter، Auth (استفاده در Application).

library;

import '../http/message.dart';
import '../core/events.dart';
import '../auth/auth.dart';
import '../core/config.dart';

typedef Next = Response Function();
typedef Middleware = Response Function(Request, Next);

/// زنجیره‌ی قابل‌ترکیب — همان «ترکیب توابع».
class Pipeline {
  final List<Middleware> _mws = [];
  Pipeline add(Middleware mw) {
    _mws.add(mw);
    return this;
  }

  Response run(Request req, Response Function(Request) core) =>
      _run(0, req, core);

  Response _run(int i, Request req, Response Function(Request) core) {
    if (i == _mws.length) return core(req);
    return _mws[i](req, () => _run(i + 1, req, core));
  }
}

/// Logger Middleware — زمان هر درخواست را اندازه می‌گیرد.
Middleware loggingMiddleware(Logger logger) =>
    (req, next) {
      var sw = Stopwatch()..start();
      var res = next();
      sw.stop();
      logger.info('${req.method} ${req.path} → ${res.status} (${sw.elapsedMicroseconds}µs)');
      return res;
    };

/// RateLimiter Middleware — پنجره‌ی ثابت روی IP.
Middleware rateLimitMiddleware(Logger logger, Config config) {
  var limiter = RateLimiter(
    config.intOf('ratelimit.max'),
    config.intOf('ratelimit.windowMs'),
  );
  return (req, next) {
    if (!limiter.allow(req.ip)) {
      logger.warn('rate-limit: ${req.ip} مسدود شد');
      throw RateLimitException();
    }
    return next();
  };
}

/// Auth Middleware — توکن را می‌خواند و user جاری را در request می‌گذارد.
Middleware authMiddleware(AuthService auth, Logger logger, {bool required = true}) =>
    (req, next) {
      var user = auth.userByToken(req.bearerToken);
      if (user == null) {
        if (required) {
          logger.audit('access.denied', req.ip, '${req.method} ${req.path} بدون توکن');
          throw UnauthorizedException();
        }
      }
      return next();
    };

/// Security Headers Middleware (#44) — هدرهای امنیتی روی پاسخ.
Middleware securityHeadersMiddleware() =>
    (req, next) {
      var res = next();
      res.headers['X-Frame-Options'] = 'DENY';
      res.headers['X-Content-Type-Options'] = 'nosniff';
      return res;
    };
