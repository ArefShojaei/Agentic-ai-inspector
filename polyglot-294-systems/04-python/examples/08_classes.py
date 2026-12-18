# درس ۸: کلاس‌ها — dataclass، property، staticmethod
from dataclasses import dataclass, field

@dataclass
class Article:
    title: str
    views: int = 0
    tags: list[str] = field(default_factory=list)

    def read(self) -> int:                   # متد — self
        self.views += 1
        return self.views

    @property
    def summary(self) -> str:                # property مثل فیلد خوانده می‌شود
        return f"{self.title} ({self.views})"

    @staticmethod
    def compare(a: "Article", b: "Article") -> int:
        return b.views - a.views

a = Article("Python", tags=["py"])
a.read(); a.read()
print(a.summary, a.tags)
print(Article.compare(a, Article("Go")))
