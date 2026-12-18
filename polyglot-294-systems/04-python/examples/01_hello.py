# درس ۱: شروع — print و type hints
# اجرا: python3 examples/01_hello.py
print("سلام دنیا!")
name: str = "سارا"          # type hint (اختیاری ولی حرفه‌ای)
age: int = 25
print(f"نام: {name} — سن: {age}")
print(type(age), type(name))
