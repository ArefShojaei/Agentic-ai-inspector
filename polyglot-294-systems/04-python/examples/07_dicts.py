# درس ۷: دیکشنری و set
user = {"id": 1, "name": "سارا", "role": "editor"}
print(user["name"], user.get("email", "ندارد"))
user["email"] = "s@x.co"
for k, v in user.items():
    print(k, "=", v)

# unpack:
d = {**user, "active": True}
print(d["active"])

s = {"a", "b", "a"}                          # set — یکتا
print(s, "a" in s)
