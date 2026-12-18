// ---------------- Repository System (#128) + Soft Delete (#147) + Pagination (#138) ----------------
// مخزن درون‌حافظه‌ای Generic — بدون دیتابیس، با حذف نرم و صفحه‌بندی

package minifw;

import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.concurrent.atomic.AtomicLong;
import java.util.function.UnaryOperator;
import java.util.stream.Collectors;
import java.util.stream.Stream;

public class Repository<E extends Repository.Model<E>> {
    /** قرارداد مدل‌های مخزن — self-type برای withId/restored */
    public interface Model<E extends Model<E>> {
        long id();
        E withId(long newId);
        boolean isSoftDeleted();
        E restored();
    }

    private final Map<Long, E> rows = new LinkedHashMap<>();
    private final AtomicLong seq = new AtomicLong(0);
    private final UnaryOperator<E> softDeleter;

    public Repository(UnaryOperator<E> softDeleter) { this.softDeleter = softDeleter; }

    public E save(E e, long forcedId, boolean overwrite) {
        E withId;
        long key;
        if (overwrite) {
            withId = e;
            key = asModel(e).id();                 // حفظ id موجود
        } else {
            long id = forcedId > 0 ? forcedId : seq.incrementAndGet();
            withId = asModel(e).withId(id);
            key = id;
        }
        rows.put(key, withId);
        return withId;
    }

    @SuppressWarnings("unchecked")
    private Model<E> asModel(E e) { return (Model<E>) e; }

    /** فقط رکوردهای حذف‌نشده */
    public Optional<E> find(long id) {
        return Optional.ofNullable(rows.get(id))
                       .filter(e -> !asModel(e).isSoftDeleted());
    }

    public List<E> all() {
        return liveStream().collect(Collectors.toList());
    }

    /** جستجو/فیلتر (#141) با Predicate + مرتب‌سازی (#142) */
    public List<E> where(java.util.function.Predicate<E> filter,
                         java.util.Comparator<E> order) {
        Stream<E> s = liveStream();
        if (filter != null) s = s.filter(filter);
        if (order != null) s = s.sorted(order);
        return s.collect(Collectors.toList());
    }

    /** Pagination (#138): صفحه‌ی n با اندازه‌ی size */
    public record Page<E>(List<E> items, long total, int page, int size, int pages) {
        public boolean hasNext() { return page < pages; }
        public boolean hasPrev() { return page > 1; }
    }

    public Page<E> paginate(int page, int size,
                            java.util.function.Predicate<E> filter,
                            java.util.Comparator<E> order) {
        List<E> filtered = where(filter, order);
        long total = filtered.size();
        int pages = (int) Math.ceil(total / (double) size);
        int from = (page - 1) * size;
        List<E> items = from >= filtered.size()
            ? List.of()
            : filtered.subList(from, Math.min(from + size, filtered.size()));
        return new Page<>(items, total, page, size, Math.max(pages, 1));
    }

    /** Soft Delete (#147): علامت‌گذاری به‌جای حذف */
    public boolean softDelete(long id) {
        E e = rows.get(id);
        if (e == null || asModel(e).isSoftDeleted()) return false;
        rows.put(id, softDeleter.apply(e));
        return true;
    }

    /** Restore (#145): بازگردانی رکورد حذف‌شده */
    public boolean restore(long id) {
        E e = rows.get(id);
        if (e == null || !asModel(e).isSoftDeleted()) return false;
        rows.put(id, asModel(e).restored());
        return true;
    }

    /** حذف قطعی (پاک‌سازی رکوردهای نرم‌حذف‌شده) */
    public int purge() {
        int before = rows.size();
        rows.values().removeIf(this::isDeleted);
        return before - rows.size();
    }

    private boolean isDeleted(E e) { return asModel(e).isSoftDeleted(); }

    private Stream<E> liveStream() {
        return rows.values().stream().filter(e -> !isDeleted(e));
    }

    public long count() { return liveStream().count(); }
}
