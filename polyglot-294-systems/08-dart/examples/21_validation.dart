// درس ۲۱: Validation (#134) — اعتبارسنجی داده با Rule های قابل‌ترکیب
// اجرا: dart run examples/21_validation.dart

class ValidationException implements Exception {
  final Map<String, List<String>> errors;
  ValidationException(this.errors);
  @override
  String toString() => '422 خطای اعتبارسنجی: $errors';
}

// تایپ Rule: تابعی که مقدار را می‌گیرد و پیام خطا یا null برمی‌گرداند:
typedef Rule = String? Function(dynamic value);

class Validator {
  // ساخت Rule با کمکی:
  static Rule required() => (v) => (v == null || v.toString().trim().isEmpty) ? 'این فیلد الزامی است' : null;
  static Rule minLen(int n) => (v) => v.toString().length < n ? 'حداقل $n کاراکتر' : null;
  static Rule maxLen(int n) => (v) => v.toString().length > n ? 'حداکثر $n کاراکتر' : null;
  static Rule email() => (v) => !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v.toString()) ? 'فرمت ایمیل نامعتبر است' : null;
  static Rule num() => (v) => int.tryParse(v.toString()) == null ? 'باید عدد باشد' : null;
  static Rule minNum(int n) => (v) => (int.tryParse(v.toString()) ?? n - 1) < n ? 'حداقل $n' : null;
  static Rule inList(List<String> allowed) => (v) => !allowed.contains(v.toString()) ? 'فقط یکی از $allowed' : null;

  // اعتبارسنجی یک Map از داده‌ها با مجموعه‌قواعد هر فیلد:
  static Map<String, List<String>> validate(
    Map<String, dynamic> data,
    Map<String, List<Rule>> rules,
  ) {
    var errors = <String, List<String>>{};
    rules.forEach((field, fieldRules) {
      for (var rule in fieldRules) {
        var msg = rule(data[field]);
        if (msg != null) {
          errors.putIfAbsent(field, () => []).add(msg);
        }
      }
    });
    return errors; // خالی یعنی معتبر
  }

  // نسخه‌ی exception-دار:
  static void validateOrThrow(Map<String, dynamic> data, Map<String, List<Rule>> rules) {
    var errors = validate(data, rules);
    if (errors.isNotEmpty) throw ValidationException(errors);
  }
}

void main() {
  // قواعد ثبت‌نام:
  var registerRules = {
    'name': [Validator.required(), Validator.minLen(3), Validator.maxLen(50)],
    'email': [Validator.required(), Validator.email()],
    'age': [Validator.num(), Validator.minNum(13)],
    'role': [Validator.inList(['reader', 'editor', 'admin'])],
  };

  // ۱) داده‌ی معتبر:
  var good = {
    'name': 'علی رضایی',
    'email': 'ali@site.dev',
    'age': '25',
    'role': 'reader',
  };
  var errors = Validator.validate(good, registerRules);
  print('معتبر؟ ${errors.isEmpty}'); // true

  // ۲) داده‌ی نامعتبر — چند خطا با هم:
  var bad = {'name': 'ع', 'email': 'نه-ایمیل', 'age': 'نوچه', 'role': 'superadmin'};
  errors = Validator.validate(bad, registerRules);
  errors.forEach((field, msgs) => print('  $field: $msgs'));

  // ۳) با exception (همان الگوی 422 در API):
  try {
    Validator.validateOrThrow({'name': '', 'email': 'x'}, registerRules);
  } on ValidationException catch (e) {
    print('$e');
  }

  // ۴) قاعده سفارشی (custom rule) — فقط یک تابع بنویسید:
  Rule strongPassword = (v) {
    var s = v.toString();
    if (s.length < 8) return 'رمز حداقل ۸ کاراکتر';
    if (!RegExp(r'[A-Z]').hasMatch(s)) return 'حداقل یک حرف بزرگ';
    if (!RegExp(r'\d').hasMatch(s)) return 'حداقل یک رقم';
    return null;
  };
  print('رمز ضعیف: ${strongPassword('abc')}');
  print('رمز قوی: ${strongPassword('Abc12345')}');
}
