// Ch10Streams.java — lambda، method reference، lazy، collect/groupingBy/flatMap
// javac Ch10Streams.java && java Ch10Streams
import java.util.Arrays;
import java.util.Comparator;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.stream.Collectors;
import java.util.stream.IntStream;
import java.util.stream.Stream;

public class Ch10Streams {

    record Order(String customer, String item, long amount) {}

    public static void main(String[] args) {
        List<Order> orders = List.of(
                new Order("علی", "کتاب", 120_000),
                new Order("علی", "قلم", 45_000),
                new Order("سارا", "لپ‌تاپ", 48_000_000),
                new Order("سارا", "کیف", 1_200_000),
                new Order("مهدی", "کتاب", 95_000),
                new Order("سارا", "ماوس", 350_000));

        // ── lambda و method reference ──
        Runnable r = () -> System.out.println("Runnable به‌صورت lambda");
        r.run();
        Comparator<Order> byAmount = Comparator.comparingLong(Order::amount); // method ref

        // ── pipeline: filter/map/sorted/limit/collect ──
        List<String> bigBuyers = orders.stream()
                .filter(o -> o.amount() > 100_000)     // intermediate (lazy)
                .map(Order::customer)                   // intermediate
                .distinct()
                .sorted()
                .toList();                              // terminal (این‌جا اجرا می‌شود)
        System.out.println("خریداران بزرگ: " + bigBuyers);

        // ── lazy بودن: peek نشان می‌دهد عناصر «تک‌به‌تک» pipeline را طی می‌کنند ──
        System.out.println("\nlazy evaluation (peek):");
        IntStream.range(1, 6)
                .peek(n -> System.out.println("  source: " + n))
                .filter(n -> n % 2 == 1)
                .peek(n -> System.out.println("    filter گذر: " + n))
                .limit(2)                                // short-circuit!
                .forEach(n -> System.out.println("      خروجی: " + n));
        // توجه: فقط ۳ عنصر از source خوانده شد، نه همه!

        // ── collect و groupingBy ──
        Map<String, List<Order>> byCustomer = orders.stream()
                .collect(Collectors.groupingBy(Order::customer));
        System.out.println("\nگروه بر اساس مشتری: " + byCustomer.keySet());

        Map<String, Long> totals = orders.stream()
                .collect(Collectors.groupingBy(Order::customer,
                        Collectors.summingLong(Order::amount)));
        System.out.println("جمع خرید هر مشتری: " + totals);

        Map<String, Long> countByItem = orders.stream()
                .collect(Collectors.groupingBy(Order::item, Collectors.counting()));
        System.out.println("تعداد سفارش هر کالا: " + countByItem);

        Map<Boolean, List<Order>> partitioned = orders.stream()
                .collect(Collectors.partitioningBy(o -> o.amount() > 1_000_000));
        System.out.println("سفارش‌های >1M: " + partitioned.get(true).size()
                + " , بقیه: " + partitioned.get(false).size());

        // ── flatMap: پهن‌کردن جریان‌های تو در تو ──
        List<String> sentences = List.of("java is fun", "streams are lazy");
        List<String> words = sentences.stream()
                .flatMap(s -> Arrays.stream(s.split(" ")))
                .map(String::toUpperCase)
                .sorted()
                .toList();
        System.out.println("flatMap کلمات: " + words);

        // ── reduce ──
        Optional<Long> totalRevenue = orders.stream()
                .map(Order::amount)
                .reduce(Long::sum);
        System.out.println("درآمد کل: " + totalRevenue.orElse(0L));

        // ── min/max/findFirst/anyMatch ──
        orders.stream().max(byAmount).ifPresent(o ->
                System.out.println("بزرگ‌ترین سفارش: " + o));
        System.out.println("کسی لپ‌تاپ خریده؟ " + orders.stream().anyMatch(o -> o.item().equals("لپ‌تاپ")));

        // ── primitive stream: بدون boxing ──
        IntStream.rangeClosed(1, 100).filter(n -> n % 3 == 0)
                .average().ifPresent(a -> System.out.println("میانگین مضرب‌های 3: " + a));

        // ── mapping در گروه‌بندی (دو سطح collect) ──
        Map<String, String> itemsPerCustomer = orders.stream()
                .collect(Collectors.groupingBy(Order::customer,
                        Collectors.mapping(Order::item, Collectors.joining("، "))));
        System.out.println("اقلام هر مشتری: " + itemsPerCustomer);

        // ── Stream.iterate و generate ──
        Stream.iterate(1, n -> n * 2).limit(8).forEach(n -> System.out.print(n + " "));
        System.out.println("  ← iterate هندسی");

        // ── nested flatMap: جفت‌های دو لیست ──
        List<int[]> pairs = Stream.of(List.of(1, 2), List.of(3, 4))
                .flatMap(a -> Stream.of(List.of(1, 2), List.of(3, 4)).map(b ->
                        new int[]{a.get(0) + b.get(1)}))
                .toList();
        System.out.println("تولید ترکیبی: " + pairs.size() + " جفت");
    }
}
