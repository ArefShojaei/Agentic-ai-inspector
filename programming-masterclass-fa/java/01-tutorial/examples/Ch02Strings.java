// Ch02Strings.java — immutability، string pool، StringBuilder، text block
// javac Ch02Strings.java && java Ch02Strings
public class Ch02Strings {

    public static void main(String[] args) {
        // ── String pool: literal ها یک‌بار ساخته و به اشتراک گذاشته می‌شوند ──
        String a = "java";
        String b = "java";
        String c = new String("java");        // شیء جدید — خارج از pool
        System.out.println("a == b : " + (a == b));          // true — همان شیء
        System.out.println("a == c : " + (a == c));          // false — شیء جدید
        System.out.println("a.equals(c) : " + a.equals(c));  // true — محتوا
        System.out.println("c.intern() == a : " + (c.intern() == a));

        // ── immutability: هر «تغییر» شیء جدید می‌سازد ──
        String base = "Java";
        String upper = base.toUpperCase();    // base دست‌نخورده می‌ماند
        System.out.println("base = " + base + " , upper = " + upper
                + "  (base == upper؟ " + (base == upper) + " — شیء جدید، مگر یکی باشد)");
        // فارسی هم immutable است: concat شیء تازه می‌سازد
        String fa = "پارسیک" + "!";
        System.out.println("concat فارسی: " + fa + "  (hash: " + System.identityHashCode(fa) + ")");

        // ── concat در حلقه = ضایعات شیء؛ StringBuilder بزنید ──
        StringBuilder sb = new StringBuilder();
        for (int i = 1; i <= 5; i++) {
            sb.append("گام ").append(i).append("؛ ");   // append زنجیره‌ای
        }
        System.out.println("StringBuilder: " + sb);

        // ── text block (Java 15+): رشته‌ی چندخطی تمیز ──
        String json = """
                {
                  "name": "علی",
                  "languages": ["fa", "en"]
                }
                """;
        System.out.println("Text block:\n" + json);

        // ── متدهای پرکاربرد مدرن ──
        String messy = "  سلام دنیا  ";
        System.out.println("strip: «" + messy.strip() + "»");       // یونیکد-آگاه
        System.out.println("repeat: " + "میس".repeat(3));
        System.out.println("isBlank: " + "   ".isBlank());
        System.out.println("lines: " + "a\nb\nc".lines().count());
        System.out.println("formatted: " + "من %s هستم، %d ساله".formatted("رضا", 30));

        // ── برش و جستجو ──
        String path = "/home/z/projects/parsik.parsik";
        System.out.println("substring: " + path.substring(12));
        System.out.println("lastIndexOf('.'): " + path.substring(path.lastIndexOf('.') + 1));
        System.out.println("contains: " + path.contains("parsik"));

        // ── split و join ──
        String[] parts = "علی,سارا,مهدی".split(",");
        System.out.println("join: " + String.join(" و ", parts));

        // ── مقایسه یونیکد-آگاه برای متن فارسی ──
        System.out.println("equalsIgnoreCase: " + "Java".equalsIgnoreCase("JAVA"));
    }
}
