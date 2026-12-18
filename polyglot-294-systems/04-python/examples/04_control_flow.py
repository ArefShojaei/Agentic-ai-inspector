# درس ۴: if/elif/else، for، while، match
age = 20
if age >= 18:
    print("بزرگسال")
else:
    print("نوجوان")

for i in range(5):
    print(i, end=" ")
print()
for k, v in {"a": 1, "b": 2}.items():
    print(k, v)

role = "admin"
match role:                                # Python 3.10+
    case "admin": print("همه مجوزها")
    case "editor": print("مقاله‌ها")
    case _: print("فقط خواندن")
