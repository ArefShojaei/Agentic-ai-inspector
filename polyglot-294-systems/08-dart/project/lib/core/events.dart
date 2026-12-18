// core/events.dart — Event System (#11) + Dispatcher (#12) + Observer (#13)
// + Logger (#225) و Audit (#67) به‌عنوان شنونده‌ی رویدادها.

library;

import 'dart:io';

class EventBus {
  final Map<String, List<void Function(Map<String, dynamic>)>> _listeners = {};

  void on(String event, void Function(Map<String, dynamic>) listener) =>
      _listeners.putIfAbsent(event, () => []).add(listener);

  void emit(String event, Map<String, dynamic> payload) {
    for (var l in _listeners[event] ?? const <void Function(Map<String, dynamic>)>[]) {
      l(payload);
    }
  }
}

/// لاگر ساده — هم در لاگ اپ و هم در audit استفاده می‌شود.
class Logger {
  final IOSink _out;
  final List<String> _auditTrail = []; // Audit System (#67)
  final List<String> _lines = []; // همه‌ی سطرهای لاگ

  Logger(this._out);

  /// ساخت نسخه‌ی بازتوله‌شده با حفظ تاریخچه‌ی قبلی (برای Tee کردن خروجی).
  void restoreFrom(Logger old) {
    _auditTrail.addAll(old._auditTrail);
    _lines.addAll(old._lines);
  }

  List<String> get lines => List.unmodifiable(_lines);

  void info(String msg) => _emit('INFO ', msg);
  void warn(String msg) => _emit('WARN ', msg);
  void error(String msg) => _emit('ERROR', msg);

  void _emit(String level, String msg) {
    var line = '[${_ts()}] $level  $msg';
    _lines.add(line);
    _out.writeln(line);
  }

  /// ثبت رخداد امنیتی/مدیریتی برای بازبینی (audit log).
  void audit(String action, String actor, String detail) {
    var line = '[$actor] $action — $detail';
    _auditTrail.add('${_ts()} | $line');
    _emit('AUDIT', line);
  }

  List<String> get auditTrail => List.unmodifiable(_auditTrail);

  String _ts() {
    var n = DateTime.now();
    var two = (int x) => x.toString().padLeft(2, '0');
    return '${two(n.hour)}:${two(n.minute)}:${two(n.second)}';
  }
}

/// Exception Handler (#15) — خطاهای اپ به کد HTTP تبدیل می‌شوند.
class HttpException implements Exception {
  final int status;
  final String message;
  final Map<String, List<String>>? errors;
  HttpException(this.status, this.message, [this.errors]);
  @override
  String toString() => '$status $message';
}

class NotFoundException extends HttpException {
  NotFoundException(String what) : super(404, what);
}

class ValidationException extends HttpException {
  ValidationException(Map<String, List<String>> errors)
      : super(422, 'داده ارسالی معتبر نیست', errors);
}

class UnauthorizedException extends HttpException {
  UnauthorizedException([String msg = 'ابتدا وارد شوید']) : super(401, msg);
}

class ForbiddenException extends HttpException {
  ForbiddenException([String msg = 'اجازه‌ی این کار را ندارید']) : super(403, msg);
}

class RateLimitException extends HttpException {
  RateLimitException() : super(429, 'تعداد درخواست‌ها بیش از حد مجاز است');
}
