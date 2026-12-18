// درس ۶: آرایه‌ها (Arrays) و متدهای کاربردی آن‌ها
// اجرا: java examples/06_arrays.java
//
// آرایه در جاوا طول ثابت دارد و همه‌ی المان‌هایش هم‌نوع هستند.

import java.util.Arrays;

public class ArraysLesson {

    public static void main(String[] args) {
        // ---- تعریف و مقداردهی ----
        int[] nums = new int[5];              // آرایه‌ی ۵تایی — پیش‌فرض int = 0
        nums[0] = 10;
        nums[1] = 20;
        System.out.println("nums = " + Arrays.toString(nums)); // [10, 20, 0, 0, 0]
        System.out.println("طول: " + nums.length);             // length یک فیلد است نه متد!

        String[] langs = {"Java", "Go", "Python"};            // مقداردهی اولیه کوتاه
        System.out.println("langs = " + Arrays.toString(langs));

        // ---- دسترسی و تغییر ----
        String first = langs[0];
        langs[2] = "Rust";
        System.out.println("اولین: " + first + " , آخرین: " + langs[langs.length - 1]);

        // ---- آرایه‌ی دوبعدی (ماتریس) ----
        int[][] grid = {
            {1, 2, 3},
            {4, 5, 6}
        };
        System.out.println("grid[1][2] = " + grid[1][2]);     // 6
        System.out.println("deepToString: " + Arrays.deepToString(grid));

        // ---- مرتب‌سازی و جستجو ----
        int[] scores = {42, 17, 99, 8, 63};
        Arrays.sort(scores);
        System.out.println("مرتب: " + Arrays.toString(scores));
        int idx = Arrays.binarySearch(scores, 42);
        System.out.println("جای 42 در آرایه‌ی مرتب: " + idx);

        // ---- پر کردن و کپی ----
        int[] filled = new int[4];
        Arrays.fill(filled, 7);
        System.out.println("fill(7): " + Arrays.toString(filled));
        int[] copy = Arrays.copyOfRange(scores, 1, 4);        // [از, تا)
        System.out.println("کپی ۱..۳: " + Arrays.toString(copy));

        // ---- تبدیل آرایه به Stream و برعکس ----
        int sum = Arrays.stream(scores).sum();
        int max = Arrays.stream(scores).max().orElseThrow();
        System.out.println("مجموع=" + sum + " بیشینه=" + max);

        String[] doubled = Arrays.stream(langs)
                                 .map(s -> s.toUpperCase())
                                 .toArray(String[]::new);     // مرجع سازنده
        System.out.println("بزرگ‌شده: " + Arrays.toString(doubled));
    }
}
