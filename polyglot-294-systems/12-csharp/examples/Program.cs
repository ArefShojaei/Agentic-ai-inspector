// نقطه‌ی ورود examples — اجرای یک درس با شماره:
//   dotnet run -- 3          (فقط درس ۳)
//   dotnet run -- all        (همه درس‌ها پشت‌سرهم)
//   dotnet run               (فهرست درس‌ها)
using System;
using System.Collections.Generic;

namespace Examples;

public static class Program
{
    private static readonly Dictionary<int, Delegate> Lessons = new()
    {
        [1]  = () => Lesson01.Run(),
        [2]  = () => Lesson02.Run(),
        [3]  = () => Lesson03.Run(),
        [4]  = () => Lesson04.Run(),
        [5]  = () => Lesson05.Run(),
        [6]  = () => Lesson06.Run(),
        [7]  = () => Lesson07.Run(),
        [8]  = () => Lesson08.Run(),
        [9]  = () => Lesson09.Run(),
        [10] = () => Lesson10.Run(),
        [11] = () => Lesson11.Run(),
        [12] = () => Lesson12.Run(),
        [13] = () => Lesson13.Run(),
        [14] = () => Lesson14.Run(),
        [15] = () => Lesson15.Run(),
        [16] = () => Lesson16.Run(),
        [17] = () => Lesson17.Run(),
        [18] = () => Lesson18.Run(),
        [19] = () => Lesson19.Run(),
        [20] = () => Lesson20.Run(),
        [21] = () => Lesson21.Run(),
        [22] = () => Lesson22.Run(),
    };

    // async Task Main: اجازه‌ی await در نقطه‌ی ورود (برای درس ۱۸)
    public static async Task<int> Main(string[] args)
    {
        Console.OutputEncoding = System.Text.Encoding.UTF8;
        if (args.Length == 0)
        {
            Console.WriteLine("استفاده: dotnet run -- <شماره درس 1..22> | all");
            Console.WriteLine("درس‌های موجود: " + string.Join(", ", Lessons.Keys));
            return 0;
        }
        if (args[0] == "all")
        {
            foreach (var kv in Lessons)
            {
                Console.WriteLine($"\n═════════════ درس {kv.Key} ═════════════");
                await RunLessonAsync(kv.Value);
            }
            return 0;
        }
        if (!int.TryParse(args[0], out int n) || !Lessons.TryGetValue(n, out var lesson))
        {
            Console.WriteLine($"درس '{args[0]}' پیدا نشد. شماره‌ای بین 1 تا 22 بدهید.");
            return 1;
        }
        await RunLessonAsync(lesson);
        return 0;
    }

    private static async Task RunLessonAsync(Delegate lesson)
    {
        switch (lesson)
        {
            case Func<Task> asyncLesson:
                await asyncLesson();
                break;
            case Action syncLesson:
                syncLesson();
                break;
        }
    }
}
