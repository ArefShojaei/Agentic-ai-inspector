// Ch01SingleFile.java — اجرای مستقیم فایل تک‌فایلی (Java 11+)
// اجرا بدون تولید .class :  java Ch01SingleFile.java
// (این فایل عمداً چند کلاس دارد تا نمایش دهیم single-file run محدودیتی ندارد)
public class Ch01SingleFile {

    // helper class فقط داخل همین فایل — در حالت single-file مجاز است
    record Point(int x, int y) {
        double distanceToOrigin() {
            return Math.sqrt(x * x + y * y);   // Pythagoras
        }
    }

    public static void main(String[] args) {
        var p = new Point(3, 4);
        System.out.println("نقطه: " + p);                       // toString خودکار record
        System.out.printf("فاصله از مبدأ: %.2f%n", p.distanceToOrigin());

        // jshell را هم امتحان کنید: ابزار REPL تعاملی JDK
        //   $ jshell
        //   jshell> 2 + 3
        //   jshell> Math.max(10, 20)
        //   jshell> /exit
        System.out.println("\nراه اجرا: java Ch01SingleFile.java  (بدون javac!)");
        System.out.println("و REPL: jshell");
    }
}
