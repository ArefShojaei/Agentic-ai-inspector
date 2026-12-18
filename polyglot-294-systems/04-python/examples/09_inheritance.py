# درس ۹: وراثت و ABC — interface پایتون (پایه‌ی Repository)
from abc import ABC, abstractmethod

class Repository(ABC):                       # Abstract = interface فایل زمینه
    @abstractmethod
    def find(self, id: int) -> dict | None: ...

    @abstractmethod
    def create(self, data: dict) -> dict: ...

class InMemoryRepo(Repository):
    def __init__(self):
        self.items: dict[int, dict] = {}
        self.next_id = 1

    def create(self, data):
        item = {"id": self.next_id, **data}
        self.items[self.next_id] = item
        self.next_id += 1
        return item

    def find(self, id):
        return self.items.get(id)

repo = InMemoryRepo()
u = repo.create({"name": "سارا"})
print(repo.find(1), repo.find(99))
print(isinstance(repo, Repository))
