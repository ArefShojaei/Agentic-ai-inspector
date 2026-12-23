// Ch06Memory.cs — فصل ۶: مدل حافظه — stack/heap، نسل‌های GC، LOH، حالت‌های GC

using System;
using System.Collections.Generic;
using System.Runtime.CompilerServices;

namespace Examples;

public static class Ch06Memory
{
    public static void Run()
    {
        Console.WriteLine("══(Stack) و (Heap): چه چیزی کجا می‌رود؟══\n");

        int local = 42;                  // value type محلی → stack frame متد
        object boxed = local;            // boxing → کپیِ مقدار داخل شیءِ heap
        Console.WriteLine($"boxing: local={local} — همان int حالا شیءِ heap است (GetType={boxed.GetType().Name})");

        var arr = new int[100_000];      // > 85,000 bytes → مستقیم LOH
        var small = new int[100];        // SOH — نسل ۰
        Console.WriteLine($"آرایهٔ ۱۰۰هزارتایی: {arr.Length * sizeof(int):N0} bytes → Large Object Heap (LOH)");
        Console.WriteLine($"آرایهٔ ۱۰۰تایی:   {small.Length * sizeof(int):N0} bytes → gen 0 (SOH)");

        // ══ نسل‌های GC ══
        var gcInfo = GC.GetGCMemoryInfo();
        Console.WriteLine($"\nGeneration info:");
        Console.WriteLine($"  تعداد GC های انجام‌شده (همه): {GC.CollectionCount(0) + GC.CollectionCount(1) + GC.CollectionCount(2)}");
        Console.WriteLine($"  Gen0: {GC.CollectionCount(0)}, Gen1: {GC.CollectionCount(1)}, Gen2: {GC.CollectionCount(2)}");
        Console.WriteLine($"  GC Pause Durations (میلی‌ثانیه‌های توقف): {gcInfo.PauseDurations[0].TotalMilliseconds:F1} ms");

        // ══ حالت GC ══
        // Workstation: concurrency با UI — پیش‌فرض برنامه‌های interactive
        // Server: یک heap و یک thread GC به ازای هر core — بهترین throughput سرور
        Console.WriteLine($"\nIsServerGC: {System.Runtime.GCSettings.IsServerGC}");
        Console.WriteLine("«Server GC در csproj/ runtimeconfig فعال می‌شود: <ServerGarbageCollection>true</...>»");

        // ══ forcing collection — فقط برای آموزش؛ در production هرگز ══
        var before = GC.GetTotalMemory(false);
        var junk = new List<byte[]>();
        for (int i = 0; i < 1000; i++) junk.Add(new byte[1_000]);    // ~1MB garbage
        var during = GC.GetTotalMemory(false);
        junk = null!;   // رها کردن مرجع‌ها — root ها قطع می‌شوند
        GC.Collect(generation: 0, mode: GCCollectionMode.Default);   // فقط نسل ۰
        var afterGen0 = GC.GetTotalMemory(false);
        GC.Collect();   // همهٔ نسل‌ها
        var afterAll = GC.GetTotalMemory(false);

        Console.WriteLine($"\nآزمایش allocation/GC:");
        Console.WriteLine($"  قبل از garbage : {before:N0} bytes");
        Console.WriteLine($"  بعد از ساخت    : {during:N0} bytes (+{(during - before):N0})");
        Console.WriteLine($"  بعد از Gen0 GC : {afterGen0:N0} bytes");
        Console.WriteLine($"  بعد از full GC : {afterAll:N0} bytes");

        // ══ ephemeral vs survival: شیء زنده از gen0 به gen1 «ارتقا» می‌یابد ══
        Console.WriteLine("""

        چرخهٔ حیات اشیاء:
          gen 0 (خیلی ارزان) ── survive ──► gen 1 ── survive ──► gen 2 (خیلی گران)
          ephemeral = gen0+gen1 ؛ شیءِ بلندعمر در gen2 می‌ماند تا پایان برنامه
          finalizable objects: یک بار اضافه surviving می‌کنند (فصل Dispose را ببینید)
        """);

        // ═ـ WeakReference — مرجع غیرمتعهد که GC را نمی‌بندد ══
        var wref = new WeakReference(new object());
        GC.Collect();
        Console.WriteLine($"\nWeakReference بعد از GC: {(wref.IsAlive ? "زنده" : "جمع‌آوری شد")} — GC آزاد بود که بگیردش");

        Console.WriteLine($"\nMemory pressure: {GetTotalAllocated():N0} bytes کل allocate شده توسط این thread");
    }

    [MethodImpl(MethodImplOptions.NoInlining)]
    static long GetTotalAllocated() => GC.GetAllocatedBytesForCurrentThread();
}
