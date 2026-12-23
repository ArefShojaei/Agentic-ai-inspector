// Ch01Hello.cs — فصل ۱: تحلیل کامل Hello World و top-level statements
// نکتهٔ کلیدی: از C# 9 به بعد، برنامه‌های ساده بدون کلاس Program و متد Main
// با «top-level statements» نوشته می‌شوند؛ کامپایلر خودش کلاس Program و
// متد Main را پشت صحنه تولید می‌کند (entry point synthesis).

using System;
using System.Reflection;

namespace Examples;

public static class Ch01Hello
{
    public static void Run()
    {
        // ــ کوچک‌ترین برنامهٔ ممکن در C# 12 ــ
        // در فایل Program.cs همین یک خط کافی است:
        //   Console.WriteLine("سلام دنیا");
        // کامپایلر آن را به static void Main(string[] args) تبدیل می‌کند.

        Console.WriteLine("سلام دنیا! (Hello from C# 12 / .NET 8)");

        // دسترسی به args آرگومان‌های خط فرمان از طریق Environment یا
        // متغیر محلی args در top-level program.
        Console.WriteLine($"ورودی فعلی: {string.Join(' ', Environment.GetCommandLineArgs()[1..])}");

        // تحلیل مسیر اجرا: کد C# → کامپایل به IL → JIT در زمان اجرا → machine code
        Console.WriteLine($"\nRuntime:        {Environment.Version}");        // نسخهٔ CLR
        Console.WriteLine($"CLR version:    {typeof(object).Assembly.GetName().Version}");
        Console.WriteLine($"Process is 64-bit: {Environment.Is64BitProcess}");

        // Assembly جاری: مفهوم «unit of deployment» در دات‌نت
        var asm = Assembly.GetExecutingAssembly();
        Console.WriteLine($"\nAssembly: {asm.GetName().Name}");
        Console.WriteLine($"Build time config: Debug/Release در زمان build مشخص می‌شود");

        // reflection ساده برای دیدن متدهای این کلاس — پایهٔ فصل ۱۲ و پروژهٔ ۳
        Console.WriteLine("\nمتدهای این کلاس (via reflection):");
        foreach (var m in asm.GetType("Examples.Ch01Hello")!.GetMethods(BindingFlags.Public | BindingFlags.Static | BindingFlags.DeclaredOnly))
            Console.WriteLine($"  - {m.Name}({string.Join(", ", m.GetParameters().Select(p => p.ParameterType.Name))})");

        // ــ چند سبک نوشتن entry point در تاریخ C# ــ
        // C# 1: کلاس Program + static void Main (اجباری)
        // C# 6: static using + expression-bodied members
        // C# 9: top-level statements (پیش‌فرض dotnet new console)
        // C# 10: global usings + ImplicitUsings در csproj
        Console.WriteLine("\n«هر فایل .cs که top-level statements دارد فقط یکی در کل پروژه مجاز است»");
    }
}
