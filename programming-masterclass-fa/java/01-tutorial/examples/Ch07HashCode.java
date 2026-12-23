// Ch07HashCode.java — قرارداد equals/hashCode و داخلی‌های HashMap
// javac Ch07HashCode.java && java Ch07HashCode
import java.util.HashMap;
import java.util.HashSet;
import java.util.Objects;
import java.util.Set;

public class Ch07HashCode {

    // ── نسخه‌ی «بد»: hashCode را override نکرده → در HashSet گم می‌شود ──
    static class BadKey {
        final int id;
        BadKey(int id) { this.id = id; }
        @Override public boolean equals(Object o) {
            return o instanceof BadKey k && k.id == id;
        }
        // hashCode وجود ندارد! (Object.hashCode = آدرس حافظه)
    }

    // ── نسخه‌ی «خوب»: قرارداد کامل رعایت شده ──
    static final class GoodKey {
        final int id;
        GoodKey(int id) { this.id = id; }
        @Override public boolean equals(Object o) {
            if (this == o) return true;                       // reflexive سریع‌راه
            if (!(o instanceof GoodKey)) return false;        // نوع + null
            return ((GoodKey) o).id == id;
        }
        @Override public int hashCode() { return Objects.hash(id); }
    }

    public static void main(String[] args) {
        // ── نشان دادن فاجعه‌ی نقض قرارداد ──
        Set<BadKey> badSet = new HashSet<>();
        badSet.add(new BadKey(7));
        System.out.println("BadKey: contains(برابر منطقی) = " + badSet.contains(new BadKey(7)));
        // false! چون hashCode متفاوت → bucket متفاوت → هرگز پیدا نمی‌شود

        Set<GoodKey> goodSet = new HashSet<>();
        goodSet.add(new GoodKey(7));
        System.out.println("GoodKey: contains(برابر منطقی) = " + goodSet.contains(new GoodKey(7)));
        // true — equals/hashCode سازگار

        // ── چرا hashCode باید «پایدار» باشد؟ mutation قاتل! ──
        // اگر فیلدِ داخل hashCode بعد از درج در Set تغییر کند، شیء «گم» می‌شود:
        Set<int[]> tricky = new HashSet<>();
        int[] arr = {1, 2, 3};
        tricky.add(arr);
        arr[0] = 99;                 // hashCode آرایه بر اساس محتوا (identity hash نه)
        // برای آرایه‌ها hashCode identity است، اما برای String محتوایی — قیاس را ببینید:
        HashMap<String, Integer> m = new HashMap<>();
        m.put("کلید", 1);
        System.out.println("lookup: " + m.get("کلید"));   // همیشه کار می‌کند (immutable)

        // ── bucket و collision: چند کلید بد عمدی ──
        class Collide {
            @Override public int hashCode() { return 42; }  // همه در یک bucket!
            @Override public boolean equals(Object o) { return this == o; }
        }
        HashSet<Collide> bucket = new HashSet<>();
        for (int i = 0; i < 12; i++) bucket.add(new Collide());
        System.out.println("۱۲ شیء با hashCode یکسان در یک bucket: " + bucket.size() + " entry");
        System.out.println("→ JDK وقتی bucket طولانی شود آن را به red-black tree تبدیل می‌کند (treeify)");

        // ── ظرفیت اولیه و resize ──
        // اگر ۱۰هزار entry می‌گذاریم، از اول ظرفیت بدهیم تا rehash های مکرر رخ ندهد:
        HashMap<String, Integer> big = new HashMap<>(16_384);  // ~10000/0.75 → بالای آستانه
        for (int i = 0; i < 10_000; i++) big.put("k" + i, i);
        int ts = tableSize(big);
        System.out.println("size: " + big.size() + " , table.length ≈ "
                + (ts < 0 ? "نامشخص (field داخلی قابل‌دسترسی نیست — فقط آموزشی)" : ts));

        // ── راه مدرن: record همه‌ی این دردسر را حذف می‌کند ──
        record RecKey(int id) {}
        Set<RecKey> recSet = new HashSet<>();
        recSet.add(new RecKey(7));
        System.out.println("record lookup: " + recSet.contains(new RecKey(7)));
    }

    static int tableSize(HashMap<?, ?> m) {
        try {
            var f = HashMap.class.getDeclaredField("table");
            f.setAccessible(true);
            Object[] t = (Object[]) f.get(m);
            return t == null ? 0 : t.length;
        } catch (Exception e) {
            return -1;   // روی JDK های جدید ممکن است accessible نباشد — صرفاً آموزشی
        }
    }
}
