// Ch04Methods.java — overload، varargs، pass-by-value، recursion
// javac Ch04Methods.java && java Ch04Methods
public class Ch04Methods {

    public static void main(String[] args) {
        // ── overloading: انتخاب در compile-time بر اساس نوع declared ──
        System.out.println(greet("علی"));
        System.out.println(greet("علی", "مهندس"));

        // نکته‌ی overload: انتخاب دقیق‌ترین signature
        System.out.println(greet(5));        // int → overload Integer نیست، overload می‌شود به int

        // ── varargs: صفر تا چند آرگومان ──
        System.out.println("sum()        = " + sum());
        System.out.println("sum(1,2,3)   = " + sum(1, 2, 3));
        System.out.println("sum(آرایه)   = " + sum(new int[]{4, 5, 6}));

        // ── pass-by-value: حتی برای شیءها آدرس «کپی» می‌شود ──
        StringBuilder sb = new StringBuilder("متن");
        mutate(sb);      // تغییر «محتوای» شیء → دیده می‌شود
        System.out.println("پس از mutate: " + sb);
        reassign(sb);    // reassign کپیِ آدرس → بی‌اثر روی caller
        System.out.println("پس از reassign: " + sb);

        // ── recursion: فیبوناچی + شمارش معکوس ──
        for (int i = 1; i <= 10; i++) System.out.print(fib(i) + " ");
        System.out.println();
        countdown(3);

        // عمق recursion محدود است: هر فراخوانی یک stack frame می‌گیرد
        try {
            boom(0);
        } catch (StackOverflowError e) {
            System.out.println("StackOverflowError! عمق recursion بیش از حد رفت.");
        }
    }

    // ── overload ها ──
    static String greet(String name) { return "سلام " + name; }
    static String greet(String name, String title) { return "سلام " + title + " " + name; }
    static String greet(int count) { return "سلام به " + count + " نفر"; }

    // ── varargs ──
    static int sum(int... numbers) {   // داخل بدنه: int[] numbers
        int total = 0;
        for (int x : numbers) total += x;
        return total;
    }

    // ── pass-by-value ──
    static void mutate(StringBuilder b) { b.append("!"); }              // اثر دارد
    static void reassign(StringBuilder b) { b = new StringBuilder("جدید"); } // بی‌اثر

    // ── recursion ──
    static long fib(int n) {
        return n < 2 ? n : fib(n - 1) + fib(n - 2);
    }
    static void countdown(int n) {
        if (n == 0) { System.out.println("شلیک!"); return; }
        System.out.print(n + "...");
        countdown(n - 1);
    }
    static void boom(int depth) { boom(depth + 1); }  // بی‌پایان — overflow
}
