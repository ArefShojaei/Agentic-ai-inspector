"""مفسر (Interpreter) زبان مهر — اجراکننده درخت نحوی (Tree-walking).

هر گره AST یک متد visit_XXX دارد؛ مفسر درخت را به‌صورت عمقی پیمایش و اجرا می‌کند.

مفاهیم کلیدی:
- Environment (محیط): هر بلاک/تابع یک محیط با ارجاع به پدر دارد (زنجیره محیط).
- ReturnSignal / BreakSignal / ContinueSignal: پرتاب (raise) برای پیاده‌سازی return/break/continue.
- Closure: تابع مهر، محیط تعریف خود را همراه خود نگه می‌دارد.
- truthiness: مقدارهای falsy عبارت‌اند از: null, false, 0, "" و لیست خالی.
"""

from typing import Any, Optional, Dict, List

from .ast_nodes import (
    Program, Block, VarDecl, Assign, ExprStmt, Print, If, While, For,
    FunDef, Return, Break, Continue, Literal, Variable, ListLiteral,
    DictLiteral, Index, BinaryOp, UnaryOp, Call, MethodCall,
)


class MehrError(Exception):
    """خطای زمان اجرا (Runtime error) زبان مهر."""


class ReturnSignal(Exception):
    def __init__(self, value: Any):
        self.value = value


class BreakSignal(Exception):
    pass


class ContinueSignal(Exception):
    pass


class Environment:
    """محیط (scope) برای نگهداری متغیرها؛ زنجیره‌ای به محیط پدر."""

    def __init__(self, parent: Optional["Environment"] = None):
        self.parent = parent
        self.vars: Dict[str, Any] = {}

    def define(self, name: str, value: Any) -> None:
        self.vars[name] = value

    def get(self, name: str, line: int) -> Any:
        env = self
        while env is not None:
            if name in env.vars:
                return env.vars[name]
            env = env.parent
        raise MehrError(f"متغیر '{name}' تعریف نشده است (خط {line})")

    def assign(self, name: str, value: Any, line: int) -> None:
        env = self
        while env is not None:
            if name in env.vars:
                env.vars[name] = value
                return
            env = env.parent
        raise MehrError(f"متغیر '{name}' برای مقداردهی مجدد تعریف نشده است (خط {line})")


class MehrFunction:
    """یک تابع تعریف‌شده در مهر (با closure)."""

    def __init__(self, name: str, params: List[str], body: Block, closure: Environment):
        self.name = name
        self.params = params
        self.body = body
        self.closure = closure

    def call(self, args: List[Any], line: int) -> Any:
        if len(args) != len(self.params):
            raise MehrError(
                f"تابع '{self.name}' {len(self.params)} آرگومان می‌خواهد ولی {len(args)} تا داده شده (خط {line})"
            )
        env = Environment(self.closure)
        for pname, arg in zip(self.params, args):
            env.define(pname, arg)
        try:
            Interpreter.execute_block(self.body, env)
        except ReturnSignal as sig:
            return sig.value
        return None


def to_mehr_string(value: Any) -> str:
    """نمایش رشته‌ای مقادیر مهر — مثل واقعی‌ها."""
    if value is None:
        return "null"
    if value is True:
        return "true"
    if value is False:
        return "false"
    if isinstance(value, float):
        # 2.0 → "2.0"  ولی 2.5 → "2.5"
        if value == int(value):
            return f"{int(value)}.0"
        return str(value)
    if isinstance(value, str):
        return value
    if isinstance(value, list):
        return "[" + ", ".join(to_mehr_string(v) for v in value) + "]"
    if isinstance(value, dict):
        return "{" + ", ".join(
            f"{to_mehr_string(k)}: {to_mehr_string(v)}" for k, v in value.items()
        ) + "}"
    return str(value)


def truthy(value: Any) -> bool:
    if value is None or value is False:
        return False
    if isinstance(value, (int, float)) and value == 0:
        return False
    if isinstance(value, str) and value == "":
        return False
    if isinstance(value, list) and not value:
        return False
    return True


# ---- کتابخانه استاندارد (توابع داخلی / builtins) ----

def _bi_len(args: List[Any], line: int) -> int:
    if len(args) != 1:
        raise MehrError(f"len باید یک آرگومان بگیرد (خط {line})")
    v = args[0]
    if isinstance(v, (str, list, dict)):
        return len(v)
    raise MehrError(f"len روی {type(v).__name__} تعریف نشده (خط {line})")


def _bi_abs(args: List[Any], line: int) -> Any:
    if len(args) != 1 or not isinstance(args[0], (int, float)):
        raise MehrError(f"abs باید یک عدد بگیرد (خط {line})")
    return abs(args[0])


def _bi_min(args: List[Any], line: int) -> Any:
    if not args:
        raise MehrError("min حداقل یک آرگومان می‌خواهد (خط {line})")
    return min(args)


def _bi_max(args: List[Any], line: int) -> Any:
    if not args:
        raise MehrError("max حداقل یک آرگومان می‌خواهد (خط {line})")
    return max(args)


def _bi_sqrt(args: List[Any], line: int) -> float:
    import math
    if len(args) != 1 or not isinstance(args[0], (int, float)):
        raise MehrError("sqrt باید یک عدد بگیرد (خط {line})")
    if args[0] < 0:
        raise MehrError("sqrt عدد منفی ندارد (خط {line})")
    return math.sqrt(args[0])


def _bi_pow(args: List[Any], line: int) -> Any:
    if len(args) != 2 or not all(isinstance(a, (int, float)) for a in args):
        raise MehrError("pow باید دو عدد بگیرد (خط {line})")
    result = args[0] ** args[1]
    return result


def _bi_int(args: List[Any], line: int) -> Any:
    if len(args) != 1:
        raise MehrError("int باید یک آرگومان بگیرد (خط {line})")
    v = args[0]
    if isinstance(v, (int, float)):
        return int(v)
    if isinstance(v, str):
        try:
            return int(v)
        except ValueError:
            raise MehrError(f"رشته {v!r} به عدد صحیح تبدیل نشد (خط {line})")
    raise MehrError(f"int روی {type(v).__name__} تعریف نشده (خط {line})")


def _bi_float(args: List[Any], line: int) -> float:
    if len(args) != 1:
        raise MehrError("float باید یک آرگومان بگیرد (خط {line})")
    v = args[0]
    if isinstance(v, (int, float)):
        return float(v)
    if isinstance(v, str):
        try:
            return float(v)
        except ValueError:
            raise MehrError(f"رشته {v!r} به عدد اعشاری تبدیل نشد (خط {line})")
    raise MehrError(f"float روی {type(v).__name__} تعریف نشده (خط {line})")


def _bi_str(args: List[Any], line: int) -> str:
    if len(args) != 1:
        raise MehrError("str باید یک آرگومان بگیرد (خط {line})")
    return to_mehr_string(args[0])


def _bi_range(args: List[Any], line: int) -> List[int]:
    if not args or not all(isinstance(a, int) for a in args):
        raise MehrError("range آرگومان‌های صحیح می‌خواهد (خط {line})")
    if len(args) == 1:
        return list(range(args[0]))
    if len(args) == 2:
        return list(range(args[0], args[1]))
    if len(args) == 3:
        return list(range(args[0], args[1], args[2]))
    raise MehrError("range حداکثر سه آرگومان می‌گیرد (خط {line})")


def _bi_push(args: List[Any], line: int) -> list:
    if len(args) != 2 or not isinstance(args[0], list):
        raise MehrError("push باید (list, value) بگیرد (خط {line})")
    args[0].append(args[1])
    return args[0]


def _bi_pop(args: List[Any], line: int) -> Any:
    if len(args) != 1 or not isinstance(args[0], list):
        raise MehrError("pop باید یک لیست بگیرد (خط {line})")
    if not args[0]:
        raise MehrError("pop روی لیست خالی (خط {line})")
    return args[0].pop()


def _bi_keys(args: List[Any], line: int) -> List[Any]:
    if len(args) != 1 or not isinstance(args[0], dict):
        raise MehrError("keys باید یک دیکشنری بگیرد (خط {line})")
    return list(args[0].keys())


def _bi_values(args: List[Any], line: int) -> List[Any]:
    if len(args) != 1 or not isinstance(args[0], dict):
        raise MehrError("values باید یک دیکشنری بگیرد (خط {line})")
    return list(args[0].values())


BUILTINS = {
    "len": _bi_len, "abs": _bi_abs, "min": _bi_min, "max": _bi_max,
    "sqrt": _bi_sqrt, "pow": _bi_pow, "int": _bi_int, "float": _bi_float,
    "str": _bi_str, "range": _bi_range, "push": _bi_push, "pop": _bi_pop,
    "keys": _bi_keys, "values": _bi_values,
}


class Interpreter:
    """مفسر مهر — هر گره AST را با متد visit_XXX اجرا می‌کند."""

    def __init__(self, program: Program, filename: str = "<script>"):
        self.program = program
        self.filename = filename
        self.globals = Environment()

    def run(self) -> None:
        for stmt in self.program.statements:
            self.execute(stmt, self.globals)

    def execute(self, node, env: Environment) -> Any:
        method = getattr(self, f"visit_{type(node).__name__}", None)
        if method is None:
            raise MehrError(f"گره ناشناخته: {type(node).__name__}")
        return method(node, env)

    @staticmethod
    def execute_block(block: Block, env: Environment) -> None:
        """اجرای بلاک در محیط داده‌شده — برای فراخوانی توابع از بیرون."""
        interpreter = _INTERPRETER_REF[0]
        if interpreter is None:
            # محض احتیاط: مفسر موقت (نباید رخ دهد)
            interpreter = Interpreter(Program([]))
            _INTERPRETER_REF[0] = interpreter
        for stmt in block.statements:
            interpreter.execute(stmt, env)

    # ----- دستورات -----

    def visit_Program(self, node: Program, env: Environment) -> None:
        for stmt in node.statements:
            self.execute(stmt, env)

    def visit_Block(self, node: Block, env: Environment) -> None:
        # بلاک‌های دستوری محیط جدید نمی‌سازند (ادغام محیط با محیط تابع)؛
        # برای سادگی مدل آموزشی، متغیرها به محیط جاری می‌روند.
        for stmt in node.statements:
            self.execute(stmt, env)

    def visit_VarDecl(self, node: VarDecl, env: Environment) -> None:
        value = self.evaluate(node.expr, env)
        env.define(node.name, value)

    def visit_Assign(self, node: Assign, env: Environment) -> None:
        value = self.evaluate(node.expr, env)
        if isinstance(node.target, Variable):
            env.assign(node.target.name, value, node.line)
        elif isinstance(node.target, Index):
            container = self.evaluate(node.target.target, env)
            index = self.evaluate(node.target.index, env)
            self._assign_index(container, index, value, node.line)
        else:
            raise MehrError("هدف تخصیص نامعتبر")

    @staticmethod
    def _assign_index(container: Any, index: Any, value: Any, line: int) -> None:
        if isinstance(container, list):
            if not isinstance(index, int):
                raise MehrError(f"اندیس لیست باید عدد صحیح باشد (خط {line})")
            if -len(container) <= index < len(container):
                container[index] = value
                return
            if index == len(container):
                container.append(value)  # اجازه افزودن در انتها
                return
            raise MehrError(f"اندیس {index} خارج از محدوده لیست است (خط {line})")
        if isinstance(container, dict):
            container[index] = value
            return
        raise MehrError(f"اندیس‌گذاری روی {type(container).__name__} تعریف نشده (خط {line})")

    def visit_ExprStmt(self, node: ExprStmt, env: Environment) -> None:
        self.evaluate(node.expr, env)

    def visit_Print(self, node: Print, env: Environment) -> None:
        value = self.evaluate(node.expr, env)
        print(to_mehr_string(value))

    def visit_If(self, node: If, env: Environment) -> None:
        if truthy(self.evaluate(node.condition, env)):
            self.execute(node.then_branch, env)
        elif node.else_branch is not None:
            self.execute(node.else_branch, env)

    def visit_While(self, node: While, env: Environment) -> None:
        while truthy(self.evaluate(node.condition, env)):
            try:
                self.execute(node.body, env)
            except BreakSignal:
                break
            except ContinueSignal:
                continue

    def visit_For(self, node: For, env: Environment) -> None:
        iterable = self.evaluate(node.iterable_expr, env)
        if isinstance(iterable, list):
            items = iterable
        elif isinstance(iterable, str):
            items = list(iterable)
        else:
            raise MehrError(
                f"for روی {type(iterable).__name__} تعریف نشده — باید لیست یا رشته باشد (خط {node.line})"
            )
        for item in items:
            env.define(node.var_name, item)
            try:
                self.execute(node.body, env)
            except BreakSignal:
                break
            except ContinueSignal:
                continue

    def visit_FunDef(self, node: FunDef, env: Environment) -> None:
        function = MehrFunction(node.name, node.params, node.body, env)
        env.define(node.name, function)

    def visit_Return(self, node: Return, env: Environment) -> None:
        value = self.evaluate(node.expr, env) if node.expr is not None else None
        raise ReturnSignal(value)

    def visit_Break(self, node: Break, env: Environment) -> None:
        raise BreakSignal()

    def visit_Continue(self, node: Continue, env: Environment) -> None:
        raise ContinueSignal()

    # ----- عبارت‌ها -----

    def evaluate(self, node, env: Environment) -> Any:
        method = getattr(self, f"visit_{type(node).__name__}", None)
        if method is None:
            raise MehrError(f"گره ناشناخته: {type(node).__name__}")
        return method(node, env)

    def visit_Literal(self, node: Literal, env: Environment) -> Any:
        return node.value

    def visit_Variable(self, node: Variable, env: Environment) -> Any:
        return env.get(node.name, node.line)

    def visit_ListLiteral(self, node: ListLiteral, env: Environment) -> list:
        return [self.evaluate(item, env) for item in node.items]

    def visit_DictLiteral(self, node: DictLiteral, env: Environment) -> dict:
        result = {}
        for k_node, v_node in zip(node.keys, node.values):
            key = self.evaluate(k_node, env)
            if isinstance(key, (list, dict)):
                raise MehrError(f"کلید دیکشنری باید قابل هش باشد (خط {node.line})")
            result[key] = self.evaluate(v_node, env)
        return result

    def visit_Index(self, node: Index, env: Environment) -> Any:
        container = self.evaluate(node.target, env)
        index = self.evaluate(node.index, env)
        return self._get_index(container, index, node.line)

    @staticmethod
    def _get_index(container: Any, index: Any, line: int) -> Any:
        if isinstance(container, list):
            if not isinstance(index, int):
                raise MehrError(f"اندیس لیست باید عدد صحیح باشد (خط {line})")
            if -len(container) <= index < len(container):
                return container[index]
            raise MehrError(f"اندیس {index} خارج از محدوده لیست است (خط {line})")
        if isinstance(container, str):
            if not isinstance(index, int):
                raise MehrError(f"اندیس رشته باید عدد صحیح باشد (خط {line})")
            if -len(container) <= index < len(container):
                return container[index]
            raise MehrError(f"اندیس {index} خارج از محدوده رشته است (خط {line})")
        if isinstance(container, dict):
            if index in container:
                return container[index]
            return None  # مثل null در زبان‌های مدرن
        raise MehrError(f"اندیس‌گذاری روی {type(container).__name__} تعریف نشده (خط {line})")

    def visit_BinaryOp(self, node: BinaryOp, env: Environment) -> Any:
        left = self.evaluate(node.left, env)
        right = self.evaluate(node.right, env)
        return self._binary(node.op, left, right, node.line)

    @staticmethod
    def _binary(op: str, left: Any, right: Any, line: int) -> Any:
        # عملگرهای منطقی && و || با short-circuit در parser پیاده نشده‌اند؛
        # اینجا نرمال اجرا می‌شوند (ارزیابی کامل) — برای آموزش کافی است.
        if op == "&&":
            return truthy(left) and truthy(right)
        if op == "||":
            return truthy(left) or truthy(right)
        if op == "==":
            return left == right
        if op == "!=":
            return left != right
        if op == "+":
            if isinstance(left, str) and isinstance(right, str):
                return left + right
            if isinstance(left, (int, float)) and isinstance(right, (int, float)):
                return left + right
            if isinstance(left, list) and isinstance(right, list):
                return left + right
            raise MehrError(f"عملگر + بین {type(left).__name__} و {type(right).__name__} تعریف نشده (خط {line})")
        if op in ("-", "*", "/", "%", "<", "<=", ">", ">="):
            if not (isinstance(left, (int, float)) and isinstance(right, (int, float))):
                if op == "-" and isinstance(left, list) and isinstance(right, list):
                    raise MehrError(f"عملگر - روی لیست‌ها تعریف نشده (خط {line})")
                raise MehrError(
                    f"عملگر {op} بین {type(left).__name__} و {type(right).__name__} تعریف نشده (خط {line})"
                )
            if op == "-":
                return left - right
            if op == "*":
                return left * right
            if op == "/":
                if right == 0:
                    raise MehrError(f"تقسیم بر صفر (خط {line})")
                return left / right
            if op == "%":
                if right == 0:
                    raise MehrError(f"باقیمانده بر صفر (خط {line})")
                return left % right
            if op == "<":
                return left < right
            if op == "<=":
                return left <= right
            if op == ">":
                return left > right
            if op == ">=":
                return left >= right
        raise MehrError(f"عملگر ناشناخته: {op} (خط {line})")

    def visit_UnaryOp(self, node: UnaryOp, env: Environment) -> Any:
        value = self.evaluate(node.operand, env)
        if node.op == "-":
            if not isinstance(value, (int, float)):
                raise MehrError(f"منفی یک‌دانه فقط روی عدد (خط {node.line})")
            return -value
        if node.op == "!":
            return not truthy(value)
        raise MehrError(f"عملگر یک‌دانه ناشناخته: {node.op} (خط {node.line})")

    def visit_Call(self, node: Call, env: Environment) -> Any:
        callee = self.evaluate(node.callee, env)
        args = [self.evaluate(a, env) for a in node.args]
        return self._call_function(callee, args, node.line)

    @staticmethod
    def _call_function(callee: Any, args: List[Any], line: int) -> Any:
        if isinstance(callee, MehrFunction):
            return callee.call(args, line)
        if callable(callee):  # builtins
            return callee(args, line)
        raise MehrError(f"فراخوانی روی {type(callee).__name__} تعریف نشده (خط {line})")

    def visit_MethodCall(self, node: MethodCall, env: Environment) -> Any:
        receiver = self.evaluate(node.receiver, env)
        args = [self.evaluate(a, env) for a in node.args]
        return self._call_method(receiver, node.method, args, node.line)

    @staticmethod
    def _call_method(receiver: Any, method: str, args: List[Any], line: int) -> Any:
        if isinstance(receiver, str):
            if method == "upper":
                return receiver.upper()
            if method == "lower":
                return receiver.lower()
            if method == "len":
                return len(receiver)
            if method == "contains" and len(args) == 1:
                return args[0] in receiver
            if method == "split" and len(args) == 1:
                return receiver.split(args[0])
            if method == "trim":
                return receiver.strip()
            if method == "reverse":
                return receiver[::-1]
            if method == "starts" and len(args) == 1:
                return receiver.startswith(args[0])
            if method == "ends" and len(args) == 1:
                return receiver.endswith(args[0])
        if isinstance(receiver, list):
            if method == "len":
                return len(receiver)
            if method == "push" and len(args) == 1:
                receiver.append(args[0])
                return receiver
            if method == "pop":
                if not receiver:
                    raise MehrError("pop روی لیست خالی (خط %d)" % line)
                return receiver.pop()
            if method == "reverse":
                receiver.reverse()
                return receiver
            if method == "contains" and len(args) == 1:
                return args[0] in receiver
            if method == "slice" and len(args) == 2:
                a, b = args
                if not (isinstance(a, int) and isinstance(b, int)):
                    raise MehrError("slice دو عدد صحیح می‌خواهد (خط %d)" % line)
                return receiver[a:b]
        if isinstance(receiver, dict):
            if method == "len":
                return len(receiver)
            if method == "keys":
                return list(receiver.keys())
            if method == "values":
                return list(receiver.values())
        raise MehrError(
            f"متد '{method}' روی {type(receiver).__name__} تعریف نشده (خط {line})"
        )


# مرجع جهانی برای execute_block (فراخوانی تابع از روش استاتیک)
_INTERPRETER_REF = [None]


def _init() -> Interpreter:
    interp = Interpreter(Program([]), "<init>")
    _INTERPRETER_REF[0] = interp
    return interp


def run(source: str, filename: str = "<script>") -> None:
    from .lexer import Lexer
    from .parser import Parser
    tokens = Lexer(source).tokenize()
    program = Parser(tokens).parse_program()
    interpreter = Interpreter(program, filename)
    _INTERPRETER_REF[0] = interpreter
    interpreter.run()


# نصب builtins در محیط سراسری هنگام ساخت Interpreter
_orig_init = Interpreter.__init__

def _patched_init(self: Interpreter, program: Program, filename: str = "<script>") -> None:
    _orig_init(self, program, filename)
    for name, fn in BUILTINS.items():
        self.globals.define(name, fn)

Interpreter.__init__ = _patched_init
