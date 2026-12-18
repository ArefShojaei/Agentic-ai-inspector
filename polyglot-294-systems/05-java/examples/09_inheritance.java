// درس ۹: وراثت، abstract و super
// اجرا: java examples/09_inheritance.java
//
// extends = وراثت؛ abstract class = کلاس ناقص که باید کامل شود؛
// super = ارجاع به کلاس والد.

public class Inheritance {

    // ---- کلاس پایه ----
    static class Animal {
        protected String name;                     // protected: در فرزندان دیده می‌شود

        Animal(String name) { this.name = name; }

        String speak() { return name + " صدایی می‌کند"; }

        // متد final: فرزندان اجازه‌ی بازنویسی ندارند
        final String describe() { return "حیوان: " + name; }
    }

    // ---- وراثت ----
    static class Dog extends Animal {
        Dog(String name) { super(name); }          // super() سازنده‌ی والد را صدا می‌زند

        @Override                                   // بازنویسی متد والد (Overriding)
        String speak() { return name + " هاپ هاپ می‌کند"; }

        String fetch() { return name + " توپ را می‌آورد"; }
    }

    static class Cat extends Animal {
        Cat(String name) { super(name); }
        @Override String speak() { return name + " میومیو می‌کند"; }
    }

    // ---- کلاس abstract: نمی‌شود از آن new گرفت ----
    static abstract class Shape {
        abstract double area();                    // بدون بدنه — فرزند باید بنویسد
        String info() { return "مساحت = " + area(); }   // متد معمولی هم می‌تواند داشته باشد
    }

    static class Circle extends Shape {
        private final double r;
        Circle(double r) { this.r = r; }
        @Override double area() { return Math.PI * r * r; }
    }

    static class Rectangle extends Shape {
        private final double w, h;
        Rectangle(double w, double h) { this.w = w; this.h = h; }
        @Override double area() { return w * h; }
    }

    public static void main(String[] args) {
        Dog dog = new Dog("رکس");
        Cat cat = new Cat("پیشی");
        System.out.println(dog.speak() + " | " + dog.fetch() + " | " + dog.describe());
        System.out.println(cat.speak());

        // Polymorphism: مرجع از نوع والد، شیء از نوع فرزند
        Animal[] zoo = { dog, cat };
        for (Animal a : zoo) System.out.println("  " + a.speak());  // متدِ واقعیِ شیء اجرا می‌شود

        Shape[] shapes = { new Circle(2), new Rectangle(3, 4) };
        for (Shape s : shapes) System.out.println("  " + s.info());

        // instanceof برای تشخیص نوع واقعی
        System.out.println("dog instanceof Animal? " + (dog instanceof Animal)); // true
    }
}
