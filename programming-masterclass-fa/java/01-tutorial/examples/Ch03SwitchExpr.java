// Ch03SwitchExpr.java — switch expression مدرن (Java 14+) + pattern matching (21)
// javac Ch03SwitchExpr.java && java Ch03SwitchExpr
public class Ch03SwitchExpr {

    public static void main(String[] args) {
        // ── switch به‌عنوان expression: مقدار برمی‌گرداند، بدون fall-through ──
        for (int day = 1; day <= 8; day++) {
            String نوع = switch (day) {
                case 6, 7 -> "آخر هفته";               // چند label در یک case
                case 1, 2, 3, 4, 5 -> "روز کاری";
                default -> "نامعتبر";
            };
            System.out.printf("روز %d → %s (قیمت: %,d)%n", day, نوع, price(نوع));
        }

        // ── yield وقتی بدنه‌ی case چندخطی است ──
        int score = 17;
        String grade = switch (score / 10) {
            case 9, 10 -> "عالی";
            case 8 -> "خوب";
            case 7 -> {
                int نزدیک = 10 - score % 10;   // محاسبه‌ی چندخطی
                yield "متوسط" + (نزدیک <= 3 ? " (نزدیک خوب)" : "");
            }
            default -> "نیازمند تلاش";
        };
        System.out.println("نمره " + score + " → " + grade);

        // ── pattern matching برای switch (Java 21) — قدرت واقعی ──
        Object[] values = {42, "سلام", 3.14, null, 7};
        for (Object v : values) {
            System.out.println("  " + describe(v));
        }

        // ── enum + switch بدون default (exhaustive) ──
        for (Season s : Season.values()) {
            System.out.println(s + " → " + switch (s) {
                case SPRING -> "شکوفه‌ها";
                case SUMMER  -> "گرما";
                case FALL    -> "برگ‌های زرد";
                case WINTER  -> "برف";
                // default لازم نیست: کامپایلر همه‌ی enum را پوشش داده می‌داند
            });
        }
    }

    static int price(String نوع) {
        return switch (نوع) {
            case "آخر هفته" -> 200_000;
            case "روز کاری" -> 100_000;
            default -> 0;
        };
    }

    // ── pattern matching: type pattern + when (guard) ──
    static String describe(Object o) {
        return switch (o) {
            case null              -> "null است";
            case Integer i when i > 0 -> "عدد مثبت: " + i;
            case Integer i         -> "عدد غیر مثبت: " + i;
            case String s          -> "رشته‌ی «" + s + "» با طول " + s.length();
            case Double d          -> "عدد اعشاری: " + d;
            default                -> "نوع دیگر: " + o.getClass().getSimpleName();
        };
    }

    enum Season { SPRING, SUMMER, FALL, WINTER }
}
