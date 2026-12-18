// validation/validator.dart — Data Validation (#134) + Rule + پیام فارسی

library;

import '../core/events.dart';

typedef Rule = String? Function(String field, dynamic value);

class Validator {
  /// قواعد آماده:
  static Rule required() => (f, v) => _blank(v) ? 'فیلد «$f» الزامی است' : null;
  static Rule minLen(int n) => (f, v) => v.toString().length < n ? '«$f» باید حداقل $n کاراکتر باشد' : null;
  static Rule maxLen(int n) => (f, v) => v.toString().length > n ? '«$f» حداکثر $n کاراکتر' : null;
  static Rule isEmail() => (f, v) =>
      !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v.toString()) ? '«$f» فرمت ایمیل معتبر نیست' : null;
  static Rule isInt() => (f, v) => int.tryParse(v.toString()) == null ? '«$f» باید عدد باشد' : null;
  static Rule minInt(int n) => (f, v) =>
      (int.tryParse(v.toString()) ?? n - 1) < n ? '«$f» باید حداقل $n باشد' : null;
  static Rule inList(List<String> xs) => (f, v) =>
      !xs.contains(v.toString()) ? '«$f» فقط یکی از $xs' : null;

  static bool _blank(dynamic v) =>
      v == null || v.toString().trim().isEmpty;

  /// اعتبارسنجی data در برابر rules؛ خطا → ValidationException (422).
  static Map<String, dynamic> validate(
    Map<String, dynamic> data,
    Map<String, List<Rule>> rules, {
    bool throwOnError = true,
  }) {
    var errors = <String, List<String>>{};
    rules.forEach((field, fieldRules) {
      for (var rule in fieldRules) {
        var msg = rule(field, data[field]);
        if (msg != null) errors.putIfAbsent(field, () => []).add(msg);
      }
    });
    if (errors.isNotEmpty && throwOnError) throw ValidationException(errors);
    return data;
  }
}
