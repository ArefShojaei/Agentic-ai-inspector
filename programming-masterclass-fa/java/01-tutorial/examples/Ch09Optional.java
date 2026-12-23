// Ch09Optional.java — چرا null بد است و Optional چگونه استفاده می‌شود
// javac Ch09Optional.java && java Ch09Optional
import java.util.List;
import java.util.Optional;
import java.util.OptionalInt;
import java.util.function.Supplier;

public class Ch09Optional {

    record User(String name, String email, boolean active) {}

    // ── طراحی API: Optional در «خروجی» یعنی صادقانه «ممکن است نباشد» ──
    static final List<User> DB = List.of(
            new User("علی", "ali@example.com", true),
            new User("سارا", null, false));          // ایمیل ندارد!

    static Optional<User> findByName(String name) {
        return DB.stream().filter(u -> u.name().equals(name)).findFirst();
    }

    public static void main(String[] args) {
        // ── مشکل null: «به یاد داشتن» جای خالی ──
        User u = DB.stream().filter(x -> x.name().equals("سارا")).findFirst().orElse(null);
        // System.out.println(u.email().length());   // NPE! email null است
        System.out.println("null قدیمی → باید یادمان باشد چک کنیم: " + (u != null ? "بله" : "نه"));

        // ── ساخت Optional ──
        Optional<String> present  = Optional.of("مقدار");       // null → NPE فوری
        Optional<String> maybe    = Optional.ofNullable(null);  // سازگار با null
        Optional<String> empty    = Optional.empty();

        System.out.println("present.isPresent(): " + present.isPresent());
        System.out.println("maybe.isEmpty(): " + maybe.isEmpty());

        // ── map: زنجیره‌ی امن (اگر خالی بود، map اجرا نمی‌شود) ──
        String domain = findByName("علی")
                .map(User::email)          // Optional<String>
                .map(e -> e.substring(e.indexOf('@') + 1))
                .orElse("بدون دامنه");
        System.out.println("domain علی: " + domain);

        // برای «سارا» ایمیل null است → map «خالی» پاس می‌دهد → orElse
        System.out.println("domain سارا: " + findByName("سارا").map(User::email)
                .map(e -> e.substring(e.indexOf('@') + 1)).orElse("بدون دامنه"));

        // ── filter / ifPresent ──
        findByName("علی").filter(User::active)
                .ifPresent(x -> System.out.println("کاربر فعال: " + x.name()));

        // ── orElseThrow: وقتی «نبودن» باگ است ──
        try {
            User found = findByName("ناشناس")
                    .orElseThrow(() -> new IllegalStateException("کاربر یافت نشد"));
        } catch (IllegalStateException e) {
            System.out.println("orElseThrow: " + e.getMessage());
        }

        // ── or / orElseGet: مقدار جایگزین یا Optional جایگزین ──
        Supplier<String> fallback = () -> "guest-" + System.nanoTime() % 1000;
        System.out.println("orElseGet: " + findByName("غایب").map(User::name).orElseGet(fallback));
        System.out.println("or(): " + findByName("غایب").or(() -> findByName("علی")).map(User::name));

        // ── دو Optional مستقل: با کمکی zip (JDK چنین متدی ندارد) ──
        Optional<String> host = findByName("علی").map(x -> "example.com");
        Optional<String> full = zip(findByName("علی").map(User::email), host)
                .map(p -> p.first() + " → " + p.second());
        System.out.println("email کامل: " + full.orElse("—"));

        // ── primitive variant: بدون boxing ──
        OptionalInt count = DB.stream().filter(User::active).mapToInt(x -> 1)
                .reduce(Integer::sum);
        System.out.println("کاربران فعال: " + count.orElse(0));

        // ── چیزهای ممنوعه ──
        // Optional.get() بدون isPresent → NoSuchElementException شیرین‌جانه
        // Optional به‌عنوان فیلد/پارامتر → سربار + ابهام
        System.out.println("\nقانون: Optional فقط نوع خروجی متد؛ نه فیلد، نه پارامتر.");
    }

    // کمکی zip — Optional چنین متدی در JDK ندارد (آموزشی)
    record Pair<A, B>(A first, B second) {}
    static <A, B> Optional<Pair<A, B>> zip(Optional<A> a, Optional<B> b) {
        return a.flatMap(x -> b.map(y -> new Pair<>(x, y)));
    }
}
