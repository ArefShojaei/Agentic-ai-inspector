// درس ۱: اولین برنامه — چاپ در کنسول
// اجرا: dotnet run -- 1

namespace Examples;

public static class Lesson01
{
    public static void Run()
    {
        Console.WriteLine("سلام دنیا!");                     // چاپ یک رشته
        Console.WriteLine("C#" + " " + "روی" + " " + ".NET 9");  // الحاق (برخلاف JS، چند آرگومانِ WriteLine هرکدام خط جدید می‌گیرند!)
        Console.WriteLine($"نسخه runtime: {Environment.Version}");  // interpolation

        Console.Error.WriteLine("این یک پیام خطای آزمایشی است (stderr)"); // خروجی خطا

        // Console در .NET مدرن به‌صورت thread-safe نیست؛ برای متن‌های ساده کافی است.
        Console.Write("بدون خط جدید");   // خط جدید نمی‌گذارد
        Console.WriteLine(" ← و بعد از این، خط جدید می‌آید");
    }
}
