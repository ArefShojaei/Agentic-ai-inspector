// core/application.dart — Application Kernel (#14 Lifecycle) + Exception Handler (#15)
// + Service Provider (#18): همه‌ی سرویس‌ها را در Container ثبت می‌کند و
// چرخه‌ی کامل request → middleware → controller → response را اجرا می‌کند.

library;

import 'dart:io';

import 'container.dart';
import 'config.dart';
import 'events.dart';
import 'queue.dart';
import 'repository.dart';
import '../http/message.dart';
import '../routing/router.dart';
import '../middleware/pipeline.dart';
import '../validation/validator.dart';
import '../auth/auth.dart';
import '../cms/models.dart';

class Application {
  final Container container = Container();
  final Router router = Router();
  late final Pipeline pipeline;
  Logger logger = Logger(_devNull); // در bootstrap به stdout بازمی‌گردد
  Config config = Config.load();

  /// خروجی دورریز تا قبل از bootstrap.
  static final IOSink _devNull = _DevNull();

  /// Bootstrap: ساخت سرویس‌ها + ثبت در Container + مسیرها و رویدادها.
  Application() {
    logger = Logger(stdout)..restoreFrom(logger);
    config = Config.load(env: {'APP_ENV': 'demo', 'APP_SECRET': 'demo-secret'});
    container.instance<Config>(config);
    container.instance<Logger>(logger);

    var bus = EventBus();
    container.instance<EventBus>(bus);

    var queue = Queue(logger, config);
    container.instance<Queue>(queue);

    var auth = AuthService();
    container.instance<AuthService>(auth);

    // Repository ها — لایه داده (#128):
    container.instance<ArticleRepository>(ArticleRepository());
    container.instance<CategoryRepository>(CategoryRepository());
    container.instance<CommentRepository>(CommentRepository());

    // Pipeline — Middleware System (#5):
    pipeline = Pipeline()
        .add(securityHeadersMiddleware())
        .add(loggingMiddleware(logger))
        .add(rateLimitMiddleware(logger, config));

    _registerEvents();
    _registerQueueHandlers();
  }

  /// Observer ها (Event System #11-13): ثبت شنونده‌ها.
  void _registerEvents() {
    var bus = container.resolve<EventBus>();
    bus.on('user.registered', (p) {
      logger.audit('user.registered', 'system', 'کاربر ${p['name']} با نقش ${p['role']} ثبت شد');
      container.resolve<Queue>().push('email.welcome', {'name': p['name']});
    });
    bus.on('article.published', (p) {
      logger.audit('article.published', 'user#${p['authorId']}', 'مقاله «${p['title']}»');
      container.resolve<Queue>().push('notify.followers', {'article': p['title']});
    });
    bus.on('article.deleted', (p) {
      logger.audit('article.deleted', 'user#${p['userId']}', 'مقاله #${p['id']} (soft delete)');
    });
    bus.on('comment.moderated', (p) {
      logger.audit('comment.moderated', 'user#${p['moderatorId']}',
          'دیدگاه #${p['id']} → ${p['status']}');
    });
  }

  /// Job handler ها (Queue #169/170):
  void _registerQueueHandlers() {
    Job.handlers['email.welcome'] = (p) {
      logger.info('job: ایمیل خوش‌آمد به ${p['name']} ارسال شد ✉️');
      return true;
    };
    Job.handlers['notify.followers'] = (p) {
      logger.info('job: اعلان انتشار «${p['article']}» برای دنبال‌کنندگان');
      return true;
    };
    Job.handlers['flaky.service'] = (p) {
      // شبیه‌سازی سرویس ناپایدار برای نمایش Retry (#174):
      var n = p['attempt'] as int? ?? 0;
      p['attempt'] = n + 1;
      if (n < 2) return false; // دو بار اول شکست → سومی موفق
      logger.info('job: flaky.service بعد از $n تلاش موفق شد');
      return true;
    };
  }

  /// ثبت یک middleware اضافه (مثلاً auth برای مسیرهای خاص).
  Application use(Middleware mw) {
    pipeline.add(mw);
    return this;
  }

  /// هندل یک درخواست — کل Lifecycle در یک متد (#14):
  Response handle(Request req) {
    try {
      // ۱) تطبیق مسیر:
      var match = router.match(req.method, req.path);
      if (match.route == null) {
        return Response.json({'error': 'مسیر «${req.path}» پیدا نشد'}, 404);
      }
      // ۲) Middleware Pipeline → Controller:
      return pipeline.run(req, (r) => match.route!.handler(r, match.params));
    } on HttpException catch (e) {
      // ۳) Exception Handler (#15) → خطای ساختاریافته:
      var body = <String, dynamic>{'error': e.message};
      if (e.errors != null) body['errors'] = e.errors;
      logger.error('HTTP ${e.status}: ${e.message}');
      return Response(e.status, body);
    } catch (e) {
      logger.error('خطای داخلی: $e');
      return Response(500, {'error': 'خطای داخلی سرور'});
    }
  }

  /// helper برای دسترسی به سرویس‌ها در controller ها:
  T make<T>() => container.resolve<T>();

  /// اتصال دوباره‌ی Logger به خروجی دلخواه ( Tee: stdout + فایل).
  void loggerRebind(IOSink sink) {
    var reb = Logger(sink)..restoreFrom(logger);
    container.instance<Logger>(reb);
    logger = reb;
  }

  /// سطرهای لاگ برای چاپ انتهای دمو.
  List<String> loggerLogLines() => logger.lines.toList();

  /// audit برای چاپ انتها.
  List<String> loggerAuditTrail() => logger.auditTrail;
}

/// Sink دورریز — قبل از bootstrap، لاگ‌ها جایی نروند.
class _DevNull implements IOSink {
  @override
  void write([Object? obj]) {}
  @override
  void writeln([Object? obj = '']) {}
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
