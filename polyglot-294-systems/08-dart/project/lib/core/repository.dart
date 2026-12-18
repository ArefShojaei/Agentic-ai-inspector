// core/repository.dart — Repository Pattern (#128) + Soft Delete (#147)
// + Pagination (#138) + Filtering (#141) + Sorting (#142)
// لایه‌ی داده‌ی درون‌حافظه‌ای — سرویس‌ها به «دیتابیس» وصل نیستند.

library;

/// موجودیت پایه — هر مدل این را پیاده می‌کند.
abstract class Entity {
  int? id;
  bool deleted = false; // Soft Delete
  final DateTime createdAt = DateTime.now();
  DateTime? updatedAt;
  DateTime? deletedAt;

  Map<String, dynamic> toMap();
}

class Page<T> {
  final List<T> items;
  final int page;
  final int perPage;
  final int total;
  Page(this.items, this.page, this.perPage, this.total);

  Map<String, dynamic> meta() => {
        'current_page': page,
        'per_page': perPage,
        'total': total,
        'last_page': (total / perPage).ceil(),
      };
}

/// قرارداد Repository — هر منبعی همین را پیاده می‌کند.
abstract class Repository<T extends Entity> {
  final Map<int, T> _rows = {};
  int _nextId = 1;

  T save(T entity) {
    entity.id ??= _nextId++;
    if (_rows.containsKey(entity.id)) {
      entity.updatedAt = DateTime.now();
    }
    _rows[entity.id!] = entity;
    return entity;
  }

  /// فقط رکوردهای حذف‌نشده.
  List<T> all({bool includeDeleted = false}) => _rows.values
      .where((e) => includeDeleted || !e.deleted)
      .toList();

  T? find(int? id) {
    if (id == null) return null;
    var e = _rows[id];
    return (e == null || e.deleted) ? null : e;
  }

  /// حذف منطقی — رکورد می‌ماند ولی «حذف‌شده» است.
  void softDelete(int id) {
    var e = _rows[id];
    if (e != null && !e.deleted) {
      e.deleted = true;
      e.deletedAt = DateTime.now();
    }
  }

  void restore(int id) {
    var e = _rows[id];
    if (e != null && e.deleted) {
      e.deleted = false;
      e.deletedAt = null;
    }
  }

  /// فیلتر + مرتب‌سازی + صفحه‌بندی — سه قابلیت پایه‌ی لیست API.
  Page<T> paginate({
    int page = 1,
    int perPage = 10,
    bool Function(T)? where,
    int Function(T, T)? sortBy,
  }) {
    var items = all();
    if (where != null) items = items.where(where).toList();
    if (sortBy != null) items.sort(sortBy);
    var total = items.length;
    var start = (page - 1) * perPage;
    var chunk = start >= total
        ? <T>[]
        : items.skip(start).take(perPage).toList();
    return Page(chunk, page, perPage, total);
  }
}
