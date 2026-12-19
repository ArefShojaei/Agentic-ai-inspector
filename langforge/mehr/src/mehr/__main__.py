"""نقطه ورود زبان مهر — اجرای اسکریپت یا REPL.

استفاده:
    python -m mehr script.mehr
    python -m mehr            # حالت تعاملی
"""

import sys

from .lexer import Lexer
from .parser import Parser
from .interpreter import Interpreter


def run(source: str, filename: str = "<script>") -> None:
    """اجرای کامل یک اسکریپت مهر (lexer → parser → interpreter)."""
    tokens = Lexer(source).tokenize()
    program = Parser(tokens).parse_program()
    Interpreter(program, filename).run()


def main() -> None:
    args = sys.argv[1:]
    if not args:
        from .repl import repl
        repl()
        return
    path = args[0]
    try:
        with open(path, encoding="utf-8") as f:
            source = f.read()
    except OSError as exc:
        print(f"مهر: نمی‌توانم فایل را باز کنم: {exc}")
        sys.exit(1)
    try:
        run(source, path)
    except SystemExit:
        raise
    except Exception as exc:  # MehrError یا خطاهای میزبان
        print(f"خطا در اجرای {path}: {exc}")
        sys.exit(1)


if __name__ == "__main__":
    main()
