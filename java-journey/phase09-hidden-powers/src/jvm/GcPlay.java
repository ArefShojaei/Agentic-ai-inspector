package jvm;

import java.lang.ref.WeakReference;
import java.util.ArrayList;

public class GcPlay {
    public static void main(String[] args) throws Exception {
        // WeakReference: once no strong reference remains, GC clears it - the base of caches!
        var strong = new byte[1024];
        var weak = new WeakReference<>(strong);
        strong = null;
        System.gc();
        System.out.println("after GC: " + weak.get());  // null!

        // memory pressure: watch the used heap grow
        var junk = new ArrayList<byte[]>();
        for (int i = 0; i < 10_000; i++) {
            junk.add(new byte[10_000]);
            if (i % 1000 == 0) {
                Runtime rt = Runtime.getRuntime();
                System.out.printf("used: %d MB%n", (rt.totalMemory() - rt.freeMemory()) / 1_000_000);
            }
        }
    }
}
