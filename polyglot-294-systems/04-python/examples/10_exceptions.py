# درس ۱۰: Exception hierarchy — پایه‌ی Exception Handler (#15)
class AppError(Exception):
    def __init__(self, message: str, status: int = 500):
        super().__init__(message)
        self.status = status

class ValidationError(AppError):
    def __init__(self, errors: dict):
        super().__init__("اعتبارسنجی ناموفق", 422)
        self.errors = errors

def find_article(id: int) -> dict:
    if id <= 0:
        raise ValidationError({"id": ["باید مثبت باشد"]})
    if id > 100:
        raise AppError("مقاله یافت نشد", 404)
    return {"id": id, "title": "..."}

for i in (5, 0, 150):
    try:
        print(find_article(i))
    except AppError as e:
        print("خطا:", e.status, e)
    finally:
        pass                                 # همیشه اجرا می‌شود
