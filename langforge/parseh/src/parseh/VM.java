package parseh;

import java.util.ArrayDeque;
import java.util.ArrayList;
import java.util.Deque;
import java.util.List;

/**
 * ماشین مجازی (VM) زبان پارسه — پشته‌ای، با فریم فراخوانی.
 *
 * این همان نقشی است که JVM برای جاوا بازی می‌کند — البته بسیار ساده‌تر.
 *
 * ساختار اجرا:
 * - پشتهٔ مقدار (operand stack): عبارت‌ها روی آن محاسبه می‌شوند.
 * - فریم (call frame): برای هر فراخوانی تابع، یک فریم با آرایهٔ slot های
 *   محلی + آدرس بازگشت (return address) ساخته می‌شود.
 * - حلقهٔ اجرا: fetch → decode → execute.
 *
 * مدل فراخوانی: آرگومان‌ها روی پشته گذاشته می‌شوند؛ CALL آن‌ها را pop
 * کرده و در فریم جدید ذخیره می‌کند؛ RET مقدار را روی پشته برمی‌گرداند و
 * به فریم قبلی بازمی‌گردد.
 */
public class VM {

    /** خطای زمان اجرا */
    public static class RuntimeErr extends RuntimeException {
        public RuntimeErr(String msg) { super(msg); }
    }

    private final Bytecode.Program prog;
    private int ip = 0;

    private final List<Object> stack = new ArrayList<>();  // پشتهٔ مقدار (null هم مجاز)
    private final Deque<Frame> frames = new ArrayDeque<>();

    /** یک فریم اجرا: slot های محلی + آدرس بازگشت */
    private static class Frame {
        final List<Object> locals = new ArrayList<>();
        final int retIp;
        final int argCount;
        Frame(int retIp, int argCount) { this.retIp = retIp; this.argCount = argCount; }
    }

    public VM(Bytecode.Program prog) {
        this.prog = prog;
    }

    /** اجرای برنامه از نقطه ورود */
    public void run() {
        // فریم پایه (کد اصلی) — بدون بازگشت
        frames.push(new Frame(-1, 0));
        ip = prog.entry;
        execLoop();
    }

    private void execLoop() {
        while (true) {
            int op = (int) prog.code.get(ip);
            switch (op) {
                case Bytecode.HALT -> { return; }

                // ---- بارگذاری ثابت‌ها ----
                case Bytecode.ICONST -> { push(code(ip+1)); ip += 2; }
                case Bytecode.DCONST -> { push(code(ip+1)); ip += 2; }
                case Bytecode.SCONST -> { push(consts((long) code(ip+1))); ip += 2; }
                case Bytecode.NULLC -> { push(null); ip++; }
                case Bytecode.TRUEC -> { push(Boolean.TRUE); ip++; }
                case Bytecode.FALSEC -> { push(Boolean.FALSE); ip++; }

                // ---- متغیرها ----
                case Bytecode.LOAD -> {
                    int slot = (int)(long) code(ip+1);
                    Frame f = frame();
                    if (slot >= f.locals.size())
                        throw new RuntimeErr("متغیر محلی شمارهٔ " + slot + " مقداردهی نشده");
                    push(f.locals.get(slot));
                    ip += 2;
                }
                case Bytecode.STORE -> {
                    int slot = (int)(long) code(ip+1);
                    Frame f = frame();
                    ensureSize(f.locals, slot + 1);
                    f.locals.set(slot, pop());
                    ip += 2;
                }

                // ---- عملیات ----
                case Bytecode.POP -> { pop(); ip++; }
                case Bytecode.ADD -> { opNum("+"); ip++; }
                case Bytecode.SUB -> { opNum("-"); ip++; }
                case Bytecode.MUL -> { opNum("*"); ip++; }
                case Bytecode.DIV -> { opNum("/"); ip++; }
                case Bytecode.IDIV -> { opNum("/"); ip++; }
                case Bytecode.MOD -> { opNum("%"); ip++; }
                case Bytecode.NEG -> { push(negate(pop())); ip++; }
                case Bytecode.EQ  -> { opEq(); ip++; }
                case Bytecode.NEQ -> {
                    Object b = pop(), a = pop();
                    push(!equals(a, b));
                    ip++;
                }
                case Bytecode.LT  -> { opCmp("<"); ip++; }
                case Bytecode.LTE -> { opCmp("<="); ip++; }
                case Bytecode.GT  -> { opCmp(">"); ip++; }
                case Bytecode.GTE -> { opCmp(">="); ip++; }
                case Bytecode.NOT -> { push(!truthy(pop())); ip++; }

                // ---- کنترل جریان ----
                case Bytecode.JMP -> { ip = (int)(long) code(ip+1); }
                case Bytecode.JMP_IF_F -> {
                    Object v = pop();
                    if (!truthy(v)) ip = (int)(long) code(ip+1);
                    else ip += 2;
                }
                case Bytecode.JMP_IF_T -> {
                    Object v = pop();
                    if (truthy(v)) ip = (int)(long) code(ip+1);
                    else ip += 2;
                }

                // ---- فراخوانی/بازگشت ----
                case Bytecode.CALL -> {
                    // عملند CALL پس از کامپایل = آدرس مستقیم تابع (کامپایلر patch کرده است)
                    int addr = (int)(long) code(ip+1);
                    ip += 2;                                   // به CALLARG می‌رسیم
                    // CALLARG را بخوان (تعداد آرگومان‌ها)
                    assert (int) prog.code.get(ip) == Bytecode.CALLARG;
                    int argc = (int)(long) code(ip+1);
                    ip += 2;
                    // فریم جدید: آرگومان‌ها به ترتیب pop و در locals قرار می‌گیرند
                    // (آرگومان‌ها به ترتیب معکوس pop می‌شوند — آخرین آرگومان آخرین pop)
                    Frame newFrame = new Frame(ip, argc);
                    ensureSize(newFrame.locals, argc);
                    for (int i = argc - 1; i >= 0; i--) {
                        newFrame.locals.set(i, pop());
                    }
                    frames.push(newFrame);
                    ip = addr;
                }
                case Bytecode.RET -> {
                    Object retVal = pop();
                    Frame f = frames.pop();
                    if (f.retIp < 0) {
                        // بازگشت از کد اصلی → پایان
                        push(retVal);
                        return;
                    }
                    ip = f.retIp;
                    push(retVal);
                }

                // ---- خروجی ----
                case Bytecode.PRINT -> { System.out.println(str(pop())); ip++; }

                default -> throw new RuntimeErr("آپ‌کد ناشناخته: " + op + " در ip=" + ip);
            }
        }
    }

    // ---------- عملیات عددی ----------

    private void opNum(String op) {
        Object b = pop();
        Object a = pop();
        // رشته + هرچیز = تلفیق رشته‌ای (اگر یکی رشته باشد)
        if ("+".equals(op) && (a instanceof String || b instanceof String)) {
            if (a instanceof String || b instanceof String) {
                push(str(a) + str(b));
                return;
            }
        }
        if (a instanceof Long al && b instanceof Long bl) {
            push(switch (op) {
                case "+" -> al + bl;
                case "-" -> al - bl;
                case "*" -> al * bl;
                case "/" -> (bl == 0) ? throwDiv0() : al / bl;
                case "%" -> (bl == 0) ? throwDiv0() : al % bl;
                default -> throw new RuntimeErr("عملگر ناشناخته " + op);
            });
            return;
        }
        // double یا ترکیبی
        double ad = toD(a), bd = toD(b);
        push(switch (op) {
            case "+" -> ad + bd;
            case "-" -> ad - bd;
            case "*" -> ad * bd;
            case "/" -> (bd == 0) ? throwDiv0() : ad / bd;
            case "%" -> (bd == 0) ? throwDiv0() : ad % bd;
            default -> throw new RuntimeErr("عملگر ناشناخته " + op);
        });
    }

    private Object throwDiv0() { throw new RuntimeErr("تقسیم بر صفر"); }

    private Object negate(Object v) {
        if (v instanceof Long l) return -l;
        if (v instanceof Double d) return -d;
        throw new RuntimeErr("منفی یک‌دانه فقط روی عدد");
    }

    private void opEq() {
        Object b = pop(), a = pop();
        push(equals(a, b));
    }

    private boolean equals(Object a, Object b) {
        if (a == null && b == null) return true;
        if (a == null || b == null) return false;
        // مقایسهٔ Long/Double عددی
        if (a instanceof Number && b instanceof Number) {
            return toD(a) == toD(b);
        }
        return a.equals(b);
    }

    private void reverse() {
        Object v = pop();
        if (v instanceof Boolean b) push(!b);
        else push(!truthy(v));
    }

    private void opCmp(String op) {
        Object b = pop(), a = pop();
        if (!(a instanceof Number) || !(b instanceof Number))
            throw new RuntimeErr("مقایسه فقط روی عدد");
        double ad = toD(a), bd = toD(b);
        push(switch (op) {
            case "<" -> ad < bd;
            case "<=" -> ad <= bd;
            case ">" -> ad > bd;
            case ">=" -> ad >= bd;
            default -> throw new RuntimeErr("عملگر مقایسه ناشناخته " + op);
        });
    }

    // ---------- کمکی‌ها ----------

    private Object code(int i) { return prog.code.get(i); }
    private String consts(long idx) { return (String) prog.consts.get((int) idx); }
    private Frame frame() { return frames.peek(); }

    private void push(Object v) { stack.add(v); }
    private Object pop() {
        if (stack.isEmpty()) throw new RuntimeErr("پشته خالی");
        return stack.remove(stack.size() - 1);
    }

    private void ensureSize(List<Object> list, int size) {
        while (list.size() < size) list.add(null);
    }

    private static double toD(Object v) {
        if (v instanceof Long l) return l;
        if (v instanceof Double d) return d;
        if (v instanceof Boolean b) return b ? 1 : 0;
        throw new RuntimeErr("عدد لازم است");
    }

    private boolean truthy(Object v) {
        if (v == null) return false;
        if (v instanceof Boolean b) return b;
        if (v instanceof Long l) return l != 0;
        if (v instanceof Double d) return d != 0;
        if (v instanceof String s) return !s.isEmpty();
        return true;
    }

    private String str(Object v) {
        if (v == null) return "null";
        if (v instanceof Boolean b) return b ? "true" : "false";
        if (v instanceof Double d) {
            if (d == Math.floor(d) && !d.isInfinite() && Math.abs(d) < 1e15) {
                long l = d.longValue();
                return l + ".0";                             // 2.0 → "2.0"
            }
            return d.toString();
        }
        if (v instanceof Long l) return l.toString();
        return v.toString();
    }
}
