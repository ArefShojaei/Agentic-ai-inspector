<?php
// درس ۸: وراثت، interface، abstract، trait — پایه‌ی Repository
// اجرا: php examples/08_inheritance.php

// ---------- interface = قرارداد خالص ----------
interface Repository
{
    public function find(int $id): ?array;
    public function create(array $data): array;
    public function all(): array;
}

// ---------- abstract = قرارداد + پیاده‌سازی مشترک ----------
abstract class BaseRepository implements Repository
{
    /** @var array<int, array> */
    protected array $items = [];
    protected int $nextId = 1;

    abstract protected function validate(array $data): array;   // هر زیرکلاس خودش

    public function create(array $data): array
    {
        $data = $this->validate($data);
        $item = array_merge($data, [
            "id" => $this->nextId++,
            "createdAt" => date("c"),
        ]);
        $this->items[$item["id"]] = $item;
        return $item;
    }

    public function find(int $id): ?array
    {
        return $this->items[$id] ?? null;
    }

    public function all(): array
    {
        return array_values($this->items);
    }
}

// ---------- trait — استفاده‌ی افقی از کد ----------
trait Cacheable
{
    protected array $cache = [];
    protected function cached(string $key, callable $loader): mixed
    {
        if (!isset($this->cache[$key])) {
            $this->cache[$key] = $loader();
        }
        return $this->cache[$key];
    }
}

class ArticleRepository extends BaseRepository
{
    use Cacheable;

    protected function validate(array $data): array
    {
        if (strlen(($data["title"] ?? "")) < 3) {
            throw new InvalidArgumentException("عنوان خیلی کوتاه است");
        }
        return ["title" => $data["title"], "content" => $data["content"] ?? ""];
    }

    public function findCached(int $id): mixed
    {
        return $this->cached("article.$id", fn () => $this->find($id));
    }
}

$repo = new ArticleRepository();
$repo->create(["title" => "یادگیری PHP"]);
$repo->create(["title" => "یادگیری Go"]);
print_r($repo->findCached(1));
echo "دفعات: ", count($repo->all()), "\n";

// instanceof با interface هم کار می‌کند:
var_dump($repo instanceof Repository, $repo instanceof BaseRepository);

// static props و late static binding:
class Counter
{
    public static int $count = 0;
    public function __construct() { static::$count++; }
    public static function reset(): void { static::$count = 0; }
}
new Counter(); new Counter();
echo Counter::$count, "\n";
Counter::reset();
echo Counter::$count, "\n";
