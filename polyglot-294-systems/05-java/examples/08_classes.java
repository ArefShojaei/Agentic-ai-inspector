// درس ۸: کلاس و شیء (Class & Object)
// اجرا: java examples/08_classes.java
//
// کلاس = طرح اولیه (blueprint)؛ شیء = نمونه‌ای از آن در حافظه.
// Encapsulation: فیلدها private و دسترسی از طریق getter/setter.

public class Classes {

    // ---- تعریف کلاس داخل همان فایل (غیرpublic تا فایل با Hello اجرا شود) ----
    static class User {
        // فیلدها — معمولاً private برای encapsulation
        private String name;
        private int age;
        private static int counter = 0;        // متعلق به کلاس، نه به نمونه
        public static final String SPECIES = "انسان"; // ثابت کلاسی

        // Constructor — سازنده
        User(String name, int age) {
            this.name = name;                   // this = اشاره به نمونه‌ی جاری
            this.age = age;
            counter++;                          // هر ساخت شیء یک واحد اضافه می‌شود
        }

        // متدهای نمونه (instance)
        String introduce() {
            return "من " + name + " هستم، " + age + " ساله";
        }

        // getter / setter
        public String getName() { return name; }
        public void setAge(int age) {
            if (age < 0) throw new IllegalArgumentException("سن نامعتبر");
            this.age = age;
        }

        // متد static — بدون نمونه صدا زده می‌شود
        static int created() { return counter; }
    }

    // ---- record: کلاس داده‌محور (Java 16+) — درس ۱۳ کامل توضیح می‌دهد ----
    record Point(int x, int y) {
        // متد اضافه روی record
        double distanceToOrigin() { return Math.sqrt(x * x + y * y); }
    }

    public static void main(String[] args) {
        // ساخت شیء با new
        User u1 = new User("علی", 30);
        User u2 = new User("مینا", 25);

        System.out.println(u1.introduce());
        System.out.println(u2.introduce());
        System.out.println("تعداد اشیای ساخته‌شده: " + User.created());   // 2
        System.out.println("ثابت کلاسی: " + User.SPECIES);

        u2.setAge(26);
        System.out.println("مینا اکنون: " + u2.introduce());

        // رشته‌ی نمایش شیء — toString را User بازنویسی نکرده، پس هش چاپ می‌شود:
        System.out.println("toString پیش‌فرض: " + u1);

        // record: equals/hashCode/toString خودکار ساخته می‌شوند
        Point p1 = new Point(3, 4);
        Point p2 = new Point(3, 4);
        System.out.println("p1 = " + p1);                       // Point[x=3, y=4]
        System.out.println("p1.equals(p2): " + p1.equals(p2));  // true — براساس مقدار!
        System.out.println("فاصله از مبدا: " + p1.distanceToOrigin()); // 5.0
    }
}
