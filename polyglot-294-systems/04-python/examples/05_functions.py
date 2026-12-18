# درس ۵: توابع — پیش‌فرض، *args/**kwargs، lambda
def add(a: int, b: int = 0) -> int:
    return a + b

def paginate(page=1, per_page=10):          # snake_case قرارداد پایتون
    return {"page": page, "per_page": per_page}

def summarize(*args, **kwargs):
    return sum(args), kwargs

square = lambda x: x * x                    # lambda یک‌خطی
print(add(2, 3), add(5), paginate(per_page=25))
print(summarize(1, 2, 3, mode="fast"))
print(square(6))
