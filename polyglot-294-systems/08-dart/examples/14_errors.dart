// درس ۱۴: مدیریت خطا — Exception، Error، throw و finally
// اجرا: dart run examples/14_errors.dart

// Exception سفارشی — بهترین راه برای خطاهای دامنه‌ی برنامه:
class ValidationException implements Exception {
  final String field;
  final String message;
  ValidationException(this.field, this.message);
  @override
  String toString() => 'خطای اعتبارسنجی [$field]: $message';
}

class NotFoundException implements Exception {
  final String what;
  NotFoundException(this.what);
  @override
  String toString() => 'پیدا نشد: $what';
}

// تابعی که خطای معنادار پرتاب می‌کند:
int parseAge(String input) {
  var age = int.tryParse(input); // tryParse به‌جای try/catch
  if (age == null) throw ValidationException('age', 'باید عدد باشد');
  if (age < 0 || age > 120) throw ValidationException('age', 'باید بین ۰ تا ۱۲۰ باشد');
  return age;
}

String findUser(int id) {
  var users = {1: 'علی', 2: 'سارا'};
  if (!users.containsKey(id)) throw NotFoundException('user#$id');
  return users[id]!;
}

void main() {
  // ۱) try/on/catch — on برای نوع خاص، catch برای هر Exception:
  try {
    print('سن: ${parseAge('30')}');
    print('سن: ${parseAge('abc')}'); // خطا
  } on ValidationException catch (e) {
    print('گرفته شد → $e');
  }

  // ۲) چند نوع خطا با on جدا جدا:
  try {
    print(findUser(2));
    print(findUser(99)); // خطا
  } on NotFoundException catch (e) {
    print('خطا: $e');
  }

  // ۳) catch عمومی + stack trace:
  try {
    throw StateError('وضعیت غیرمجاز!');
  } catch (e, st) {
    print('catch عمومی: $e');
    // print(st); // ردپای کامل (اینجا چاپ نمی‌کنیم تا خروجی کوتاه بماند)
  }

  // ۴) finally — همیشه اجرا می‌شود (پاک‌سازی منابع):
  try {
    print('داخل try');
  } finally {
    print('finally همیشه اجرا می‌شود');
  }

  // ۵) rethrow — گرفتن و دوباره پرتاب (برای middleware/error-handler):
  try {
    try {
      throw ValidationException('email', 'فرمت نامعتبر');
    } catch (e) {
      print('لاگ اولیه: $e');
      rethrow; // بالا برود
    }
  } catch (e) {
    print('گیرنده نهایی: $e');
  }

  // ۶) فرق Exception و Error:
  // Exception → شرایط قابل بازیابی (خطای کاربر، شبکه، ...)
  // Error → باگ برنامه‌نویس (RangeError, StateError, ...) — نباید catch شود!

  try {
    var list = [1, 2];
    print(list[10]); // RangeError
  } on RangeError {
    print('خطای بازه — دسترسی خارج از لیست');
  }

  // ۷) الگوی Result بدون exception (سبک Rust — اختیاری اما پرکاربرد):
  String safeDivide(int a, int b) =>
      b == 0 ? 'خطا: تقسیم بر صفر' : 'نتیجه: ${a / b}';
  print(safeDivide(10, 2));
  print(safeDivide(10, 0));

  print('مدیریت خطا تمام شد.');
}
