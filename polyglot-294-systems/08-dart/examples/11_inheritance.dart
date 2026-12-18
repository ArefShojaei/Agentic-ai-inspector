// درس ۱۱: وراثت، abstract class و متدهای abstract
// اجرا: dart run examples/11_inheritance.dart

// کلاس abstract — قابل نمونه‌سازی نیست؛ فقط «قرارداد + پیاده‌سازی مشترک»:
abstract class Shape {
  final String name;
  const Shape(this.name);

  // متد abstract — بدون بدنه؛ فرزندان مجبور به پیاده‌سازی‌اند:
  double area();

  // متد با بدنه — مشترک بین همه فرزندان:
  void describe() => print('$name با مساحت ${area().toStringAsFixed(2)}');
}

class Circle extends Shape {
  final double radius;
  const Circle(this.radius) : super('دایره');
  @override
  double area() => 3.14159 * radius * radius;
}

class Rect extends Shape {
  final double w, h;
  const Rect(this.w, this.h) : super('مستطیل');
  @override
  double area() => w * h;
}

// وراثت چندسطحی + super:
class Square extends Rect {
  Square(double side) : super(side, side);
  @override
  void describe() {
    print('(مربع = مستطیل خاص)');
    super.describe(); // صدا زدن متد والد
  }
}

void main() {
  // Shape s = Shape('x'); // خطا — abstract قابل new نیست

  var shapes = <Shape>[Circle(2), Rect(3, 4), Square(5)];
  for (var s in shapes) {
    s.describe(); // polymorphism — هرکدام area خودش را دارد
  }

  var total = shapes.fold(0.0, (sum, s) => sum + s.area());
  print('جمع مساحت‌ها: ${total.toStringAsFixed(2)}');

  // type checks:
  print('shapes[2] is Rect? ${shapes[2] is Rect}');
  print('shapes[2] is Shape? ${shapes[2] is Shape}');
  print('shapes[2] runtimeType: ${shapes[2].runtimeType}');

  // cast امن:
  var maybeRect = shapes[2];
  if (maybeRect is Rect) {
    print('عرض مربع: ${maybeRect.w}');
  }
}
