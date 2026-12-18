// درس ۷: متدها، Overload و Varargs
// اجرا: java examples/07_methods.java
//
// متد = تابعی داخل کلاس. جاوا overload (هم‌نام با پارامتر متفاوت) و
// varargs (تعداد متغیر آرگومان‌ها) را پشتیبانی می‌کند.

public class Methods {

    // متد ساده بدون خروجی
    static void greet() {
        System.out.println("سلام!");
    }

    // متد با پارامتر و خروجی
    static int add(int a, int b) {
        return a + b;
    }

    // Overload: همان نام، پارامتر متفاوت (این‌جا double)
    static double add(double a, double b) {
        return a + b;
    }

    // Overload: تعداد پارامتر متفاوت
    static int add(int a, int b, int c) {
        return a + b + c;
    }

    // Varargs: هر تعداد آرگومان → درون متد یک آرایه است
    static int sumAll(String label, int... numbers) {
        int total = 0;
        for (int n : numbers) total += n;
        System.out.println(label + ": مجموع " + numbers.length + " عدد = " + total);
        return total;
    }

    // پاس‌دادن «به مقدار» — اما برای اشیا، مرجع کپی می‌شود
    static void tryToChange(int x) { x = 999; }                    // تغییری بیرون نمی‌رود
    static void changeFirst(int[] arr) { arr[0] = 999; }           // تغییر از طریق مرجع می‌ماند

    public static void main(String[] args) {
        greet();
        System.out.println("add(2,3) = " + add(2, 3));           // نسخه‌ی int فراخوانی می‌شود
        System.out.println("add(2.5,3.5) = " + add(2.5, 3.5));   // نسخه‌ی double
        System.out.println("add(1,2,3) = " + add(1, 2, 3));      // نسخه‌ی ۳پارامتری

        sumAll("میانگین", 4, 8, 15);
        sumAll("خالی", new int[0]);                              // آرایه‌ی خالی هم مجاز است

        int x = 5;
        tryToChange(x);
        System.out.println("x بعد از tryToChange: " + x);        // هنوز 5
        int[] arr = {1, 2, 3};
        changeFirst(arr);
        System.out.println("arr[0] بعد از changeFirst: " + arr[0]); // 999
    }
}
