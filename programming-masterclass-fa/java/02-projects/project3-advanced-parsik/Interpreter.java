// Interpreter.java — مفسر درخت‌پیمایی (tree-walking) زبان پارسیک
// هر گره Ast را با pattern matching switch ارزیابی می‌کند (جاوا ۲۱)
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/** هر چیزی که «فراخوانی‌پذیر» است: تابع پارسیک، کلاس، تابع native */
interface ParsikCallable {
    int arity();
    Object call(Interpreter ip, List<Object> args, int line);
    String name();
}

class Interpreter {

    final Environment globals = new Environment();
    private Environment env = globals;          // scope جاری (با block ها عوض می‌شود)

    Interpreter() {
        // ── توابع native: print, len, clock, type, push, keys, str ──
        globals.define("print", new Native("print", 1) {
            Object callNative(List<Object> args) {
                System.out.println(stringify(args.get(0)));   // خروجی فارسی-پسند
                return null;
            }
        });
        globals.define("len", new Native("len", 1) {
            Object callNative(List<Object> args) {
                Object v = args.get(0);
                if (v instanceof String s) return (double) s.length();
                if (v instanceof List<?> l) return (double) l.size();
                if (v instanceof Map<?, ?> m) return (double) m.size();
                throw new ParsikRuntimeError(-1, "len روی " + typeName(v) + " تعریف نشده");
            }
        });
        globals.define("clock", new Native("clock", 0) {
            Object callNative(List<Object> args) { return System.currentTimeMillis() / 1000.0; }
        });
        globals.define("type", new Native("type", 1) {
            Object callNative(List<Object> args) { return typeName(args.get(0)); }
        });
        globals.define("push", new Native("push", 2) {
            @SuppressWarnings("unchecked")
            Object callNative(List<Object> args) {
                if (args.get(0) instanceof List) {
                    List<Object> l = (List<Object>) args.get(0);
                    l.add(args.get(1));
                    return args.get(1);
                }
                throw new ParsikRuntimeError(-1, "push فقط روی آرایه کار می‌کند");
            }
        });
        globals.define("keys", new Native("keys", 1) {
            Object callNative(List<Object> args) {
                if (args.get(0) instanceof Map<?, ?> m) return new ArrayList<>(m.keySet());
                throw new ParsikRuntimeError(-1, "keys فقط روی نگاشت کار می‌کند");
            }
        });
        globals.define("str", new Native("str", 1) {
            Object callNative(List<Object> args) { return stringify(args.get(0)); }
        });
    }

    // ═══════════ اجرای برنامه ═══════════

    void run(List<Ast.Stmt> program) {
        for (Ast.Stmt s : program) execute(s);
    }

    /** اجرای یک دستور — pattern matching روی sealed hierarchy */
    void execute(Ast.Stmt stmt) {
        switch (stmt) {
            case AstStmt.ExprStmt e     -> evaluate(e.expr());
            case AstStmt.VarStmt v      -> {
                Object value = v.init() == null ? null : evaluate(v.init());
                env.define(v.name(), value);
            }
            case AstStmt.Block b        -> executeBlock(b.statements(), new Environment(env));
            case AstStmt.If i           -> {
                if (truthy(evaluate(i.cond()))) execute(i.then());
                else if (i.otherwise() != null) execute(i.otherwise());
            }
            case AstStmt.While w        -> {
                while (truthy(evaluate(w.cond()))) execute(w.body());
            }
            case AstStmt.For f          -> {
                // محیط مخصوص init تا متغیر شمارنده بیرون نشت نکند
                Environment forEnv = new Environment(env);
                Environment prev = this.env;
                this.env = forEnv;
                try {
                    if (f.init() != null) execute(f.init());
                    while (f.cond() == null || truthy(evaluate(f.cond()))) {
                        execute(f.body());
                        if (f.step() != null) evaluate(f.step());
                    }
                } finally { this.env = prev; }
            }
            case AstStmt.ForEach fe     -> {
                for (Object item : iterableOf(evaluate(fe.seq()))) {
                    Environment iterEnv = new Environment(env);
                    iterEnv.define(fe.var(), item);
                    executeBlock(List.of(fe.body()), iterEnv);
                }
            }
            case AstStmt.Fun f          -> env.define(f.name(), new ParsikFunction(f, env));
            case AstStmt.Return r       -> {
                // ReturnSignal تا فریم تابع «بالا» می‌رود — جاوا exception ارزان (بدون stack trace)
                throw new ReturnSignal(r.value() == null ? null : evaluate(r.value()));
            }
            case AstStmt.Class c        -> {
                ParsikClass superclass = null;
                if (c.superclass() != null) {
                    Object sc = env.get(c.superclass(), -1);
                    if (!(sc instanceof ParsikClass))
                        throw new ParsikRuntimeError(-1, "والد باید کلاس باشد: " + c.superclass());
                    superclass = (ParsikClass) sc;
                }
                // برای super: در محیط تعریفِ متدها، والد در دسترس باشد
                Environment classEnv = new Environment(env);
                classEnv.define("کلاس‌والد", superclass);
                ParsikClass klass = new ParsikClass(c.name(), superclass, c.methods(), classEnv);
                env.define(c.name(), klass);
            }
        }
    }

    /** اجرای بلوک با محیط جدید (scoping) */
    void executeBlock(List<Ast.Stmt> stmts, Environment blockEnv) {
        Environment prev = this.env;
        this.env = blockEnv;
        try {
            for (Ast.Stmt s : stmts) execute(s);
        } finally {
            this.env = prev;      // حتی هنگام exception محیط قبلی برگردد
        }
    }

    // ═══════════ ارزیابی عبارت‌ها ═══════════

    Object evaluate(Ast.Expr expr) {
        return switch (expr) {
            case AstExpr.Literal l    -> l.value();
            case AstExpr.Grouping g   -> evaluate(g.inner());
            case AstExpr.Variable v   -> env.get(v.name(), v.line());
            case AstExpr.Assign a     -> {
                Object value = evaluate(a.value());
                env.assign(a.name(), value, a.line());
                yield value;                            // انتساب مقدار برمی‌گرداند: x = y = 1
            }
            case AstExpr.Unary u      -> {
                Object right = evaluate(u.right());
                if (u.op().equals("-")) {
                    if (right instanceof Double d) yield -d;
                    throw new ParsikRuntimeError(u.line(), "عملوند «-» باید عدد باشد: " + stringify(right));
                }
                yield !truthy(right);                   // ! و not
            }
            case AstExpr.Logical lg   -> {
                Object left = evaluate(lg.left());
                // short-circuit: && اگر چپ غلط بود، راست اجرا نمی‌شود
                if (lg.op().equals("&&") || lg.op().equals("and")) {
                    if (!truthy(left)) yield left;
                    else yield evaluate(lg.right());
                } else {                                // || / or
                    if (truthy(left)) yield left;
                    else yield evaluate(lg.right());
                }
            }
            case AstExpr.Binary b     -> binary(b);
            case AstExpr.ArrayLit a   -> {
                List<Object> items = new ArrayList<>();
                for (Ast.Expr e : a.items()) items.add(evaluate(e));
                yield items;
            }
            case AstExpr.MapLit m     -> {
                Map<Object, Object> map = new LinkedHashMap<>();   // ترتیب حفظ می‌شود
                for (int i = 0; i < m.keys().size(); i++)
                    map.put(m.keys().get(i), evaluate(m.values().get(i)));
                yield map;
            }
            case AstExpr.AnonFun af   -> new ParsikFunction(
                    new AstStmt.Fun("<بی‌نام>", af.params(), af.body()), env);
            case AstExpr.Call c       -> {
                Object callee = evaluate(c.callee());
                if (!(callee instanceof ParsikCallable fn))
                    throw new ParsikRuntimeError(c.line(), "این مقدار فراخوانی‌پذیر نیست: " + stringify(callee));
                if (c.args().size() != fn.arity())
                    throw new ParsikRuntimeError(c.line(),
                            "%s انتظار %d آرگومان داشت اما %d آمد".formatted(fn.name(), fn.arity(), c.args().size()));
                List<Object> args = new ArrayList<>();
                for (Ast.Expr a : c.args()) args.add(evaluate(a));
                yield fn.call(this, args, c.line());
            }
            case AstExpr.Get g        -> getField(evaluate(g.object()), g.name(), g.line());
            case AstExpr.Set s        -> {
                Object value = evaluate(s.value());
                setField(evaluate(s.object()), s.name(), value, s.line());
                yield value;
            }
            case AstExpr.IndexGet ig  -> indexGet(evaluate(ig.object()), evaluate(ig.index()), ig.line());
            case AstExpr.IndexSet is  -> {
                Object value = evaluate(is.value());
                indexSet(evaluate(is.object()), evaluate(is.index()), value, is.line());
                yield value;
            }
            case AstExpr.This t       -> env.get("this", t.line());
            case AstExpr.Super s      -> {
                ParsikClass superclass = (ParsikClass) env.get("کلاس‌والد", s.line());
                ParsikInstance instance = (ParsikInstance) env.get("this", s.line());
                var found = superclass.findMethod(s.method());
                if (found == null)
                    throw new ParsikRuntimeError(s.line(), "متد والد پیدا نشد: " + s.method());
                yield found.bind(instance);
            }
        };
    }

    /** عملگرهای دوجانبه — با چک نوع دقیق */
    private Object binary(AstExpr.Binary b) {
        Object l = evaluate(b.left());
        Object r = evaluate(b.right());
        switch (b.op()) {
            case "+":   // عدد + عدد؛ رشته + هرچیزی = الحاق؛ آرایه + آرایه = چسباندن
                if (l instanceof Double a && r instanceof Double c) return a + c;
                if (l instanceof String || r instanceof String) return stringify(l) + stringify(r);
                if (l instanceof List<?> la && r instanceof List<?> rb) {
                    List<Object> out = new ArrayList<>(la);
                    out.addAll(rb);
                    return out;
                }
                throw new ParsikRuntimeError(b.line(),
                        "«+» روی " + typeName(l) + " و " + typeName(r) + " تعریف نشده");
            case "-": requireNumbers(l, r, b); return (Double) l - (Double) r;
            case "*": requireNumbers(l, r, b); return (Double) l * (Double) r;
            case "/":
                requireNumbers(l, r, b);
                if ((Double) r == 0.0) throw new ParsikRuntimeError(b.line(), "تقسیم بر صفر!");
                return (Double) l / (Double) r;
            case "%":
                requireNumbers(l, r, b);
                if ((Double) r == 0.0) throw new ParsikRuntimeError(b.line(), "باقیمانده بر صفر!");
                return (Double) l % (Double) r;
            case "==": return equals(l, r);
            case "!=": return !equals(l, r);
            case "<":  requireNumbers(l, r, b); return (Double) l <  (Double) r;
            case "<=": requireNumbers(l, r, b); return (Double) l <= (Double) r;
            case ">":  requireNumbers(l, r, b); return (Double) l >  (Double) r;
            case ">=": requireNumbers(l, r, b); return (Double) l >= (Double) r;
            default:
                throw new ParsikRuntimeError(b.line(), "عملگر ناشناخته: " + b.op());
        }
    }

    private void requireNumbers(Object l, Object r, AstExpr.Binary b) {
        if (!(l instanceof Double) || !(r instanceof Double))
            throw new ParsikRuntimeError(b.line(),
                    "عملگر «" + b.op() + "» روی " + typeName(l) + " و " + typeName(r) + " تعریف نشده");
    }

    // ─── دسترسی اندیس/ویژگی ───

    private Object indexGet(Object obj, Object idx, int line) {
        if (obj instanceof List<?> list) {
            requireIntIndex(idx, line);
            int i = (int) (double) (Double) idx;
            if (i < 0) i += list.size();                    // اندیس منفی از انتها
            if (i < 0 || i >= list.size())
                throw new ParsikRuntimeError(line, "اندیس خارج از محدوده: " + i + " (طول: " + list.size() + ")");
            return list.get(i);
        }
        if (obj instanceof Map<?, ?> map) {
            if (!map.containsKey(idx)) return null;         // مثل جاوا-اسکریپت: کلید ناشناخته = nil
            return map.get(idx);
        }
        if (obj instanceof String s && idx instanceof Double d) {
            int i = d.intValue();
            if (i < 0) i += s.length();
            if (i < 0 || i >= s.length())
                throw new ParsikRuntimeError(line, "اندیس رشته خارج از محدوده");
            return String.valueOf(s.charAt(i));
        }
        throw new ParsikRuntimeError(line, "اندیس‌گیری روی " + typeName(obj) + " تعریف نشده");
    }

    @SuppressWarnings("unchecked")
    private void indexSet(Object obj, Object idx, Object value, int line) {
        if (obj instanceof List) {
            List<Object> list = (List<Object>) obj;
            requireIntIndex(idx, line);
            int i = (int) (double) (Double) idx;
            if (i < 0) i += list.size();
            if (i < 0 || i > list.size())
                throw new ParsikRuntimeError(line, "اندیس نوشتن خارج از محدوده: " + i);
            if (i == list.size()) list.add(value);          // اجازه‌ی append آخر لیست
            else list.set(i, value);
            return;
        }
        if (obj instanceof Map) {
            ((Map<Object, Object>) obj).put(idx, value);
            return;
        }
        throw new ParsikRuntimeError(line, "اندیس-نویسی روی " + typeName(obj) + " تعریف نشده");
    }

    private void requireIntIndex(Object idx, int line) {
        if (!(idx instanceof Double d) || d != Math.floor(d))
            throw new ParsikRuntimeError(line, "اندیس آرایه باید عدد صحیح باشد: " + stringify(idx));
    }

    private Object getField(Object obj, String name, int line) {
        if (obj instanceof ParsikInstance inst) {
            if (inst.hasField(name)) return inst.getField(name);
            var found = inst.klass.findMethod(name);
            if (found != null) return found.bind(inst);
            throw new ParsikRuntimeError(line, "ویژگی ناشناخته: «" + name + "» روی " + inst.klass.name);
        }
        throw new ParsikRuntimeError(line, "دسترسی به «." + name + "» روی " + typeName(obj) + " ممکن نیست");
    }

    private void setField(Object obj, String name, Object value, int line) {
        if (obj instanceof ParsikInstance inst) {
            inst.setField(name, value);
            return;
        }
        throw new ParsikRuntimeError(line, "نوشتن «." + name + "» روی " + typeName(obj) + " ممکن نیست");
    }

    // ─── کمکی‌های عمومی ───

    static boolean truthy(Object v) {
        if (v == null) return false;
        if (v instanceof Boolean b) return b;
        return true;                                        // هرچیز دیگر: true
    }

    static boolean equals(Object a, Object b) {
        if (a == null && b == null) return true;
        if (a == null) return false;
        return a.equals(b);
    }

    /** نمایش متنی زیبا: عدد صحیح بدون .0 */
    static String stringify(Object v) {
        if (v == null) return "nil";
        if (v instanceof Double d) {
            if (d == Math.floor(d) && !d.isInfinite() && Math.abs(d) < 1e15)
                return String.valueOf((long) (double) d);
            return d.toString();
        }
        if (v instanceof String s) return s;
        if (v instanceof List<?> l) {
            StringBuilder sb = new StringBuilder("[");
            for (int i = 0; i < l.size(); i++) {
                if (i > 0) sb.append(", ");
                sb.append(quoteIfString(l.get(i)));
            }
            return sb.append(']').toString();
        }
        if (v instanceof Map<?, ?> m) {
            StringBuilder sb = new StringBuilder("{");
            boolean first = true;
            for (var e : m.entrySet()) {
                if (!first) sb.append(", ");
                first = false;
                sb.append(e.getKey()).append(": ").append(quoteIfString(e.getValue()));
            }
            return sb.append('}').toString();
        }
        if (v instanceof ParsikCallable c) return "<fun " + c.name() + ">";
        if (v instanceof ParsikInstance i) return i.klass.name + " نمونه";
        return String.valueOf(v);
    }

    private static String quoteIfString(Object v) {
        return v instanceof String s ? "\"" + s + "\"" : stringify(v);
    }

    static String typeName(Object v) {
        if (v == null) return "nil";
        if (v instanceof Double) return "عدد";
        if (v instanceof String) return "رشته";
        if (v instanceof Boolean) return "boolean";
        if (v instanceof List) return "آرایه";
        if (v instanceof Map) return "نگاشت";
        if (v instanceof ParsikClass) return "کلاس";
        if (v instanceof ParsikCallable) return "تابع";
        return v.getClass().getSimpleName();
    }

    /** foreach روی: آرایه (عناصر) / نگاشت (زوج‌ها) / رشته (حروف) */
    private List<Object> iterableOf(Object seq) {
        if (seq instanceof List<?> l) return new ArrayList<>(l);
        if (seq instanceof Map<?, ?> m) {
            List<Object> pairs = new ArrayList<>();
            for (var e : m.entrySet()) pairs.add(List.of(e.getKey(), e.getValue()));
            return pairs;
        }
        if (seq instanceof String s) {
            List<Object> chars = new ArrayList<>();
            for (int i = 0; i < s.length(); i++) chars.add(String.valueOf(s.charAt(i)));
            return chars;
        }
        throw new ParsikRuntimeError(-1, "foreach روی " + typeName(seq) + " ممکن نیست");
    }

    // ═══════════ کلاس‌های زمان اجرا ═══════════

    /** تابع native پارسیک (پیاده‌سازی در جاوا) */
    abstract static class Native implements ParsikCallable {
        private final String name;
        private final int arity;
        Native(String name, int arity) { this.name = name; this.arity = arity; }
        public int arity() { return arity; }
        public String name() { return name; }
        public Object call(Interpreter ip, List<Object> args, int line) { return callNative(args); }
        abstract Object callNative(List<Object> args);
    }

    /** تابع تعریف‌شده در پارسیک — closure: محیطِ «تعریف» را به همراه دارد */
    static class ParsikFunction implements ParsikCallable {
        final AstStmt.Fun decl;
        final Environment closure;      // ← قلب closure ها

        ParsikFunction(AstStmt.Fun decl, Environment closure) {
            this.decl = decl;
            this.closure = closure;
        }

        public int arity() { return decl.params().size(); }
        public String name() { return decl.name(); }

        /**
         * مقیدسازی به یک نمونه (this) — برای متدها.
         * parentClass = کلاسی که متد روی آن پیدا شد (برای super).
         */
        ParsikFunction bind(ParsikInstance instance, ParsikClass parentClass) {
            Environment bound = new Environment(closure);
            bound.define("this", instance);
            bound.define("کلاس‌والد", parentClass);
            return new ParsikFunction(decl, bound);
        }

        public Object call(Interpreter ip, List<Object> args, int line) {
            // محیط فراخوانی = فرزندِ محیط «تعریف» (نه فراخوانی!) → lexical scoping
            Environment callEnv = new Environment(closure);
            for (int i = 0; i < decl.params().size(); i++)
                callEnv.define(decl.params().get(i), args.get(i));
            try {
                ip.executeBlock(decl.body().statements(), callEnv);
            } catch (ReturnSignal ret) {
                return ret.value;
            }
            return null;
        }
    }

    /** نتیجه‌ی جست‌وجوی متد: خود متد + کلاسی که آن را تعریف کرده (برای super) */
    record FoundMethod(AstStmt.Fun function, ParsikClass definedOn) {
        ParsikFunction bind(ParsikInstance inst) {
            return new ParsikFunction(function, definedOn.methodEnv).bind(inst, definedOn.superclass);
        }
    }

    /** کلاس پارسیک */
    static class ParsikClass implements ParsikCallable {
        final String name;
        final ParsikClass superclass;
        final Map<String, AstStmt.Fun> methods = new LinkedHashMap<>();
        /** محیط تعریف متدها — برای super در دسترس است */
        final Environment methodEnv;

        ParsikClass(String name, ParsikClass superclass,
                    List<AstStmt.Fun> methodList, Environment methodEnv) {
            this.name = name;
            this.superclass = superclass;
            this.methodEnv = methodEnv;
            for (AstStmt.Fun m : methodList) methods.put(m.name(), m);
        }

        /** پیداکردن متد در خودم و به بالا در زنجیره‌ی وراثت */
        FoundMethod findMethod(String name) {
            if (methods.containsKey(name)) return new FoundMethod(methods.get(name), this);
            if (superclass != null) return superclass.findMethod(name);
            return null;
        }

        public int arity() {
            FoundMethod init = findMethod("init");
            return init == null ? 0 : init.function().params().size();
        }

        public String name() { return name; }

        /** فراخوانی کلاس = ساخت نمونه: ClassName(args) */
        public Object call(Interpreter ip, List<Object> args, int line) {
            ParsikInstance instance = new ParsikInstance(this);
            FoundMethod init = findMethod("init");
            if (init != null) init.bind(instance).call(ip, args, line);
            return instance;
        }
    }

    /** نمونه‌ی کلاس: فیلدها + اشاره به کلاس */
    static class ParsikInstance {
        final ParsikClass klass;
        private final Map<String, Object> fields = new LinkedHashMap<>();

        ParsikInstance(ParsikClass klass) { this.klass = klass; }

        boolean hasField(String name) { return fields.containsKey(name); }
        Object getField(String name) { return fields.get(name); }
        void setField(String name, Object value) { fields.put(name, value); }
    }
}
