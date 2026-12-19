"""گره‌های درخت نحوی (AST) زبان مهر.

هر گره یک سازه زبانی است؛ مفسر این درخت را پیمایش می‌کند و اجرا می‌کند.
از dataclass استفاده می‌کنیم تا کد خوانا و کوتاه بماند.
"""

from dataclasses import dataclass, field
from typing import List, Optional, Any


class Node:
    """پایه همه گره‌ها."""
    line: int = 0


# ---------- عبارت‌ها (Expressions) ----------

@dataclass
class Literal(Node):
    value: Any  # int / float / str / bool / None
    line: int = 0


@dataclass
class Variable(Node):
    name: str
    line: int = 0


@dataclass
class ListLiteral(Node):
    items: List["Node"]
    line: int = 0


@dataclass
class DictLiteral(Node):
    keys: List["Node"]
    values: List["Node"]
    line: int = 0


@dataclass
class Index(Node):
    target: Node
    index: Node
    line: int = 0


@dataclass
class BinaryOp(Node):
    op: str
    left: Node
    right: Node
    line: int = 0


@dataclass
class UnaryOp(Node):
    op: str
    operand: Node
    line: int = 0


@dataclass
class Call(Node):
    callee: Node
    args: List[Node]
    line: int = 0


@dataclass
class MethodCall(Node):
    receiver: Node
    method: str
    args: List[Node]
    line: int = 0


# ---------- دستورات (Statements) ----------

@dataclass
class VarDecl(Node):
    name: str
    expr: Node
    line: int = 0


@dataclass
class Assign(Node):
    target: Node  # Variable یا Index
    expr: Node
    line: int = 0


@dataclass
class ExprStmt(Node):
    expr: Node
    line: int = 0


@dataclass
class Print(Node):
    expr: Node
    line: int = 0


@dataclass
class Block(Node):
    statements: List[Node]
    line: int = 0


@dataclass
class If(Node):
    condition: Node
    then_branch: Node
    else_branch: Optional[Node]
    line: int = 0


@dataclass
class While(Node):
    condition: Node
    body: Node
    line: int = 0


@dataclass
class For(Node):
    var_name: str
    iterable_expr: Node
    body: Node
    line: int = 0


@dataclass
class FunDef(Node):
    name: str
    params: List[str]
    body: Block
    line: int = 0


@dataclass
class Return(Node):
    expr: Optional[Node]
    line: int = 0


@dataclass
class Break(Node):
    line: int = 0


@dataclass
class Continue(Node):
    line: int = 0


@dataclass
class Program(Node):
    statements: List[Node]
    line: int = 0
