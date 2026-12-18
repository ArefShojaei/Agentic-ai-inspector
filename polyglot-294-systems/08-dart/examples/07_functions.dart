// درس ۰۷: توابع — پارامترهای نام‌دار، اختیاری، مقدار پیش‌فرض و arrow
// اجرا: dart run examples/07_functions.dart

// ۱) تابع معمولی با تایپ‌های صریح:
int add(int a, int b) {
  return a + b;
}

// ۲) Arrow function با => برای بدنه‌ی یک‌خطی (کوتاه و خوانا):
int mul(int a, int b) => a * b;

// ۳) پارامترهای نام‌دار { } — بهترین ویژگی Dart برای خوانایی API:
// را می‌توان به هر ترتیبی صدا زد و اختیاری‌اند مگر با required.
String greet({String name = 'مهمان', String? title}) {
  var t = title == null ? '' : '$title ';
  return 'سلام $t$name!';
}

// ۴) پارامترهای اختیاری موقعیتی [ ] — ترتیب مهم، تعداد آزاد:
String makeUser(String name, [int age = 18, String city = 'تهران']) {
  return 'نام: $name | سن: $age | شهر: $city';
}

// ۵) توابعی که تابع می‌پذیرند/برمی‌گردانند (first-class functions):
List<int> operate(List<int> nums, int Function(int) f) {
  var out = <int>[];
  for (var n in nums) {
    out.add(f(n));
  }
  return out;
}

void main() {
  print(add(2, 3)); // 5
  print(mul(4, 5)); // 20

  // named parameters — به هر ترتیب:
  print(greet(name: 'علی', title: 'جناب'));
  print(greet(name: 'سارا'));
  print(greet()); // همه پیش‌فرض: سلام مهمان!

  // positional optional:
  print(makeUser('رضا'));
  print(makeUser('مینا', 28));
  print(makeUser('حسین', 40, 'شیراز'));

  // ۶) تابع به عنوان مقدار (function as value):
  int square(int x) => x * x;
  var result = operate([1, 2, 3], square);
  print('square: $result');

  // ۷) تابع بی‌نام (lambda / anonymous):
  var nums = [5, 3, 8];
  nums.sort((a, b) => b.compareTo(a)); // مرتب‌سازی نزولی
  print('sorted: $nums');

  // ۸) local function — تابع داخل تابع:
  String htmlTag(String tag, String inner) {
    String esc(String s) => s.replaceAll('<', '['); // تابع داخلی
    return '<$tag>${esc(inner)}</$tag>';
  }
  print(htmlTag('b', 'متن <تست>'));

  // ۹) مقدار بازگشتی nullable:
  int? findFirstEven(List<int> xs) {
    for (var x in xs) {
      if (x % 2 == 0) return x;
    }
    return null; // نبود => null
  }
  print('اولین زوج: ${findFirstEven([3, 7, 8])}');
  print('اولین زوج (ندارد): ${findFirstEven([1, 3, 5])}');
}
