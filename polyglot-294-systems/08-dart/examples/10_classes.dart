// درس ۱۰: کلاس‌ها و سازنده‌ها — OOP در Dart + سازنده‌های نام‌دار
// اجرا: dart run examples/10_classes.dart

class User {
  // فیلدها (پیش‌فرض public؛ با _ شروع شود = private در کتابخانه)
  final int id;
  String name;
  String email;
  String _password; // private — فقط داخل همین فایل قابل دسترسی

  // ۱) سازنده‌ی اصلی — نام کوتاه‌نویسی: this.x در پارامترها
  User(this.id, this.name, this.email, this._password);

  // ۲) سازنده‌ی نام‌دار (named constructor) — چند راه ساخت یک شیء:
  User.guest()
      : id = 0,
        name = 'مهمان',
        email = '',
        _password = '';

  User.fromMap(Map<String, dynamic> m)
      : id = m['id'] as int,
        name = m['name'] as String,
        email = m['email'] as String,
        _password = m['password'] as String;

  // ۳) getter — مثل فیلد خوانده می‌شود ولی محاسباتی است:
  bool get isGuest => id == 0;

  // ۴) setter — کنترل روی مقداردهی:
  set password(String pw) {
    if (pw.length < 6) throw ArgumentError('رمز حداقل ۶ حرف باشد');
    _password = pw;
  }

  // ۵) متد:
  bool checkPassword(String pw) => _password == pw;

  void greet() => print('سلام، $name (ایمیل: $email)');

  @override
  String toString() => 'User#$id($name)';
}

void main() {
  // سازنده‌ی اصلی:
  var ali = User(1, 'علی', 'ali@dev.io', 'secret123');

  // سازنده‌ی نام‌دار:
  var guest = User.guest();
  var fromData = User.fromMap({
    'id': 2,
    'name': 'سارا',
    'email': 'sara@dev.io',
    'password': 'pass456',
  });

  ali.greet();
  guest.greet();
  print('fromData: $fromData');

  // getter در عمل (بدون پرانتز — مثل property):
  print('guest.isGuest => ${guest.isGuest}');
  print('ali.isGuest => ${ali.isGuest}');

  // setter با کنترل:
  ali.password = 'newpass99'; // OK
  print('رمز جدید درست است: ${ali.checkPassword('newpass99')}');
  try {
    ali.password = '123'; // خیلی کوتاه → خطا
  } on ArgumentError catch (e) {
    print('خطای setter: ${e.message}');
  }

  // فیلد private از بیرون قابل دسترسی نیست:
  // print(ali._password); // ← خطای کامپایل!

  // تغییر فیلد غیر-final:
  ali.name = 'علی‌رضا';
  // ali.id = 5; // خطا — id از نوع final است
  print('بعد از تغییر: $ali');
}
