"""حالت تعاملی (REPL) زبان مهر.

مثل پوسته Python: هر خط را می‌خواند، اجرا می‌کند و نتیجه را نشان می‌دهد.
REPL برای یادگیری زبان فوق‌العاده است: بدون ساخت فایل، مفاهیم را امتحان می‌کنید.

دستورات ویژه:
    :help     راهنما
    :exit     خروج
    :env      نمایش متغیرهای تعریف‌شده
"""

import sys

from .lexer import Lexer
from .parser import Parser
from .interpreter import Interpreter, Environment, to_mehr_string


def repl() -> None:
    print("مهر نسخه 0.1.0 — حالت تعاملی (REPL)")
    print("برای راهنما ':help'، برای خروج ':exit' یا Ctrl+D تایپ کنید.")
    print()

    # محیط مشترک REPL: متغیرها بین خطوط باقی می‌مانند
    env = Environment()
    from .interpreter import BUILTINS
    for name, fn in BUILTINS.items():
        env.define(name, fn)

    while True:
        try:
            line = input("مهر> ")
        except EOFError:
            print("\nخروج.")
            return
        except KeyboardInterrupt:
            print("\n(مجدداً: Ctrl+C برای خروج از REPL نهایی، اینجا فقط خط فعلی لغو شد)")
            continue

        if line.strip() == "":
            continue
        if line.strip() == ":exit":
            return
        if line.strip() == ":help":
            print(_HELP_TEXT)
            continue
        if line.strip() == ":env":
            for name, value in env.vars.items():
                if not name.startswith("_"):
                    if hasattr(value, "params"):  # تابع مهر
                        print(f"  {name} = <تابع مهر: {getattr(value, 'name', '?')}({', '.join(getattr(value, 'params', []))})>")
                    elif callable(value):  # تابع داخلی
                        print(f"  {name} = <تابع داخلی>")
                    else:
                        print(f"  {name} = {to_mehr_string(value)}")
            continue

        # حالت چندخطی: اگر بلاک/عبارت ناتمام بود، ادامه بگیر
        source = line
        while _needs_more(source):
            try:
                more = input("..... ")
            except EOFError:
                print("\n(ورودی چندخطی ناتمام بود؛ اجرا نشد)")
                source = None
                break
            source = source + "\n" + more
        if source is None:
            continue

        try:
            tokens = Lexer(source).tokenize()
            program = Parser(tokens).parse_program()
            interpreter = Interpreter(program, "<repl>")
            # اجرای دستورها در محیط مشترک REPL (متغیرها بین خطوط می‌مانند)
            for stmt in program.statements:
                value = interpreter.execute(stmt, env)
                from .ast_nodes import ExprStmt
                if isinstance(stmt, ExprStmt):
                    # اگر دستور فقط یک عبارت بود، مقدارش را نشان بده
                    print(to_mehr_string(interpreter.evaluate(stmt.expr, env)))
        except Exception as exc:
            print(f"خطا: {exc}")


def _needs_more(source: str) -> bool:
    """اگر پرانتز/آکولاد باز بسته نشده باشد، چندخطی ادامه می‌یابد."""
    depth_paren = source.count("(") - source.count(")")
    depth_brace = source.count("{") - source.count("}")
    depth_bracket = source.count("[") - source.count("]")
    total = depth_paren + depth_brace + depth_bracket
    if total > 0:
        return True
    if total < 0:
        return False
    # اگر آخرین توکن معنادار "{" باشد (شروع بلاک)
    stripped = source.rstrip()
    if stripped.endswith("{"):
        return True
    return False


_HELP_TEXT = """راهنمای مهر:
  var x = 5                 تعریف متغیر
  fun greet(name) { ... }    تعریف تابع
  if (x > 3) { ... } else { ... }
  while (x > 0) { x = x - 1 }
  for (item in [1, 2, 3]) { print(item) }
  print("سلام")             چاپ
  [1, 2, 3]                 لیست
  { "a": 1 }                دیکشنری
  "text".upper()            متدهای رشته
  :env                       نمایش متغیرهای تعریف‌شده
  :help                      همین راهنما
  :exit                      خروج
"""


if __name__ == "__main__":
    repl()
