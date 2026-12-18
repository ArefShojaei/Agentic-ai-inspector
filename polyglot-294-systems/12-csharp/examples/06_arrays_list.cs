// درس ۶: آرایه‌ها و List<T>
// اجرا: dotnet run -- 6

namespace Examples;

public static class Lesson06
{
    public static void Run()
    {
        // آرایه: طول ثابت، هم‌نوع
        int[] numbers = { 10, 20, 30, 40 };
        string[] days = new string[3];      // آرایه‌ی خالی با طول ۳ (پر از null)
        days[0] = "شنبه"; days[1] = "یکشنبه"; days[2] = "دوشنبه";

        Console.WriteLine($"numbers[1] = {numbers[1]}, طول = {numbers.Length}");
        Array.Reverse(numbers);
        Console.WriteLine($"وارونه: [{string.Join(", ", numbers)}]");
        Array.Sort(numbers);
        Console.WriteLine($"مرتب:   [{string.Join(", ", numbers)}]");

        // آرایه‌ی دوبعدی
        int[,] grid = { { 1, 2 }, { 3, 4 } };
        Console.WriteLine($"grid[1,0] = {grid[1, 0]}");

        // List<T>: طول پویا — پرکاربردترین کالکشن
        var fruits = new List<string> { "سیب", "موز" };
        fruits.Add("پرتقال");
        fruits.AddRange(new[] { "کیوی", "انار" });
        fruits.Remove("موز");
        Console.WriteLine($"لیست ({fruits.Count} مورد): {string.Join("، ", fruits)}");
        Console.WriteLine($"شامل «کیوی»؟ {fruits.Contains("کیوی")}, ایندکس: {fruits.IndexOf("کیوی")}");

        fruits.Insert(0, "لیمو");            // درج در ابتدا
        Console.WriteLine($"بعد از Insert: {fruits[0]}");
        var slice = fruits.GetRange(1, 2);   // دو مورد از ایندکس ۱
        Console.WriteLine($"برش: {string.Join("، ", slice)}");

        foreach (var (f, i) in fruits.Select((item, idx) => (item, idx)))
            Console.WriteLine($"  [{i}] {f}");

        // Stack و Queue — نمونه‌ی دیگر کالکشن‌ها
        var stack = new Stack<string>();
        stack.Push("الف"); stack.Push("ب");
        Console.WriteLine($"Stack pop: {stack.Pop()} (آخرین، اول_Out)");

        var queue = new Queue<string>();
        queue.Enqueue("الف"); queue.Enqueue("ب");
        Console.WriteLine($"Queue dequeue: {queue.Dequeue()} (اولین، اول_Out)");
    }
}
