// Ch05SealedEnum.java — sealed hierarchy (17+) و enum با فیلد/متد/بدنه‌ی مخصوص
// javac Ch05SealedEnum.java && java Ch05SealedEnum
public class Ch05SealedEnum {

    // ── sealed: سلسله‌مراتب بسته؛ فقط این سه مورد اجازه‌ی implement دارند ──
    sealed interface Shape permits Circle, Square, Triangle {}
    record Circle(double r)          implements Shape {}
    record Square(double a)          implements Shape {}
    record Triangle(double b, double h) implements Shape {}

    // ── enum: کلاس نهایی با instance های ثابت ──
    enum Planet {
        MERCURY(3.30e23, 2.44e6),
        EARTH  (5.97e24, 6.37e6),
        MARS   (6.42e23, 3.39e6);           // ثابت‌ها اول می‌آیند، سپس ; و اعضا

        private final double mass, radius;  // enum می‌تواند state داشته باشد
        Planet(double mass, double radius) {
            this.mass = mass; this.radius = radius;
        }
        public double surfaceGravity() {    // و رفتار
            return 6.67e-11 * mass / (radius * radius);
        }
    }

    // ── enum با بدنه‌ی مخصوص هر ثابت (constant-specific body) ──
    enum Operation {
        ADD { double apply(double a, double b) { return a + b; } },
        MUL { double apply(double a, double b) { return a * b; } };

        abstract double apply(double a, double b);
    }

    public static void main(String[] args) {
        // ── sealed + record + pattern matching: سه‌گانه‌ی مدرن جاوا ──
        Shape[] shapes = { new Circle(2), new Square(3), new Triangle(4, 5) };
        for (Shape s : shapes) {
            // بدون default! کامپایلر می‌داند هر سه زیرمجموعه پوشش داده شده‌اند
            System.out.printf("%-10s مساحت = %.2f%n", s.getClass().getSimpleName(), area(s));
        }

        // ── enum در عمل ──
        double weightOnMars = 70 * Planet.MARS.surfaceGravity() / Planet.EARTH.surfaceGravity();
        System.out.printf("وزن 70kg روی مریخ: %.1f (نیروی نسبی)%n", weightOnMars);

        for (Planet p : Planet.values()) {     // values(): همه‌ی ثابت‌ها
            System.out.printf("  %-7s g=%.2f m/s²%n", p, p.surfaceGravity());
        }
        System.out.println("valueOf(\"MARS\") = " + Planet.valueOf("MARS"));
        System.out.println("ordinal(EARTH) = " + Planet.EARTH.ordinal());

        // enum switch — همیشه exhaustive
        System.out.println("ADD(3,4) = " + Operation.ADD.apply(3, 4));
        System.out.println("MUL(3,4) = " + Operation.MUL.apply(3, 4));

        // EnumMap/EnumSet: بهینه برای enum (آرایه داخلی به‌جای hash)
        var byOp = new java.util.EnumMap<Operation, String>(Operation.class);
        byOp.put(Operation.ADD, "جمع");
        byOp.put(Operation.MUL, "ضرب");
        System.out.println("EnumMap: " + byOp);
    }

    // متد area روی sealed — کامپایلر exhaustiveness را تضمین می‌کند؛
    // اگر روزی Shape جدیدی اضافه شود، همین switch خطای کامپایل می‌دهد (ایمن!)
    static double area(Shape s) {
        return switch (s) {
            case Circle c    -> Math.PI * c.r() * c.r();
            case Square q    -> q.a() * q.a();
            case Triangle t  -> 0.5 * t.b() * t.h();
        };
    }
}
