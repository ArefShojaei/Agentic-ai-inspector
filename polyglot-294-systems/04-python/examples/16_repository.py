# مثال ۱۶: Repository (#128) — generic با ABC + Soft Delete (#147)
from abc import ABC, abstractmethod

class Repository(ABC):
    @abstractmethod
    def create(self, data: dict) -> dict: ...
    @abstractmethod
    def find(self, id) -> dict | None: ...
    @abstractmethod
    def all(self, **opts) -> dict: ...
    @abstractmethod
    def update(self, id, changes: dict) -> dict | None: ...
    @abstractmethod
    def delete(self, id) -> bool: ...       # soft

class InMemoryRepo(Repository):
    def __init__(self):
        self._items, self._next, self._trashed = {}, 1, set()

    @staticmethod
    def _key(id):
        return int(id) if str(id).isdigit() else id

    def create(self, data):
        item = {"id": self._next, **data, "createdAt": "now"}
        self._items[self._next] = item
        self._next += 1
        return dict(item)

    def find(self, id):
        k = self._key(id)
        if k in self._trashed:
            return None
        return dict(self._items[k]) if k in self._items else None

    def all(self, page=1, per_page=10, filter=None, sort=None):
        items = [dict(v) for k, v in self._items.items() if k not in self._trashed]
        if filter:
            items = [i for i in items if all(i.get(k) == v for k, v in filter.items())]
        if sort:
            items.sort(key=lambda i: i[sort["by"]], reverse=sort["dir"] == "desc")
        total = len(items)
        return {"data": items[(page-1)*per_page:page*per_page], "meta": {"total": total, "page": page}}

    def update(self, id, changes):
        k = self._key(id)
        if k not in self._items or k in self._trashed:
            return None
        self._items[k].update(changes)
        return dict(self._items[k])

    def delete(self, id):
        k = self._key(id)
        if k not in self._items:
            return False
        self._trashed.add(k)
        return True

articles = InMemoryRepo()
for t, v in [("PHP", 320), ("Go", 180), ("Django", 500)]:
    articles.create({"title": t, "views": v, "category": "backend"})

print(articles.all(filter={"category": "backend"}, sort={"by": "views", "dir": "desc"})["data"])
articles.delete(1)
print("soft deleted؟", articles.find(1) is None)
