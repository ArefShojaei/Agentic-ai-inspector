package parseh;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 * کامپایلر زبان پارسه: AST → بایت‌کد.
 *
 * چگونه کار می‌کند:
 * 1) AST را با instanceof پیمایش می‌کنیم.
 * 2) برای هر گره، دستورهای بایت‌کد «به ترتیب اجرا» تولید می‌شود:
 *    - برای عبارت‌ها: کد به‌گونه‌ای که نتیجه روی پشته بماند.
 *    - پرش‌ها (JMP/JMP_IF_*) ابتدا با آدرس موقت (-1) نوشته می‌شوند و بعد از
 *      مشخص‌شدن مقصد، «patch» می‌شوند (backpatching) — دقیقاً کاری که
 *      کامپایلرهای واقعی می‌کنند.
 * 3) متغیرها به ایندکس محلی (slot) در فریم تابع تبدیل می‌شوند؛ نام‌ها فقط
 *    در زمان کامپایل معنادارند — در بایت‌کد همه‌چیز عددی است.
 * 4) فراخوانی تابع: آرگومان‌ها روی پشته → CALL (idx نام در ثابت‌ها، argc)؛
 *    VM خودش نام را به آدرس حل می‌کند.
 *
 * طراحی دو-گذری (two-pass): اول همهٔ توابع به آدرس‌شان می‌رسند، سپس
 * فراخوانی‌ها patch می‌شوند — تا فراخوانی «قبل از تعریف» هم کار کند.
 */
public class Compiler {

    /** خطای کامپایل */
    public static class CompileException extends RuntimeException {
        public CompileException(String msg) { super(msg); }
    }

    private final Bytecode.Program prog = new Bytecode.Program();
    private int ip = 0;                                   // جای فعلی کد

    // محیط متغیرها: نام → slot (ایندکس محلی)
    private final Map<String, Integer> slots = new HashMap<>();
    private int slotCount = 0;

    // جدول توابع: نام → آدرس شروع در کد
    private final Map<String, Integer> funcAddr = new HashMap<>();
    // فراخوانی‌های معلق: [ip Of CALL opcode, name const idx]
    private final List<int[]> pendingCalls = new ArrayList<>();

    public Bytecode.Program compileProgram(Ast.Program program) {
        // گذر ۱: دستورهای سطح بالا (به‌جز تعریف توابع) — این کد از entry اجرا می‌شود
        for (Ast.Stmt stmt : program.stmts()) {
            if (stmt instanceof Ast.FunDef) continue;      // توابع بعداً
            compileStmt(stmt);
        }
        emit(Bytecode.HALT);                                  // پایان کد اصلی

        // گذر ۲: بدنهٔ توابع — بعد از HALT تا اجرای اصلی به آن‌ها نفتیزد
        for (Ast.Stmt stmt : program.stmts()) {
            if (stmt instanceof Ast.FunDef def) compileFunDef(def);
        }

        // ۳) ثبت توابع در جدول برنامه و patch فراخوانی‌های معلق
        prog.functions.putAll(funcAddr);
        for (int[] site : pendingCalls) {
            int callIp = site[0];
            int nameIdx = site[1];
            String name = (String) prog.consts.get(nameIdx);
            Integer addr = funcAddr.get(name);
            if (addr == null)
                throw new CompileException("تابع '" + name + "' تعریف نشده است");
            prog.code.set(callIp + 1, (long) addr);
        }

        prog.entry = 0;
        return prog;
    }

    // ---------- دستورات ----------

    private void compileStmt(Ast.Stmt stmt) {
        if (stmt instanceof Ast.VarDecl d) {
            exprCode(d.value());
            emitStore(slotFor(d.name()));
        } else if (stmt instanceof Ast.Assign a) {
            exprCode(a.value());
            emitStore(slotFor(a.name()));
        } else if (stmt instanceof Ast.ExprStmt e) {
            exprCode(e.expr());
            emit(Bytecode.POP);                            // نتیجه دور ریخته می‌شود
        } else if (stmt instanceof Ast.Print p) {
            exprCode(p.expr());
            emit(Bytecode.PRINT);
        } else if (stmt instanceof Ast.Block b) {
            for (Ast.Stmt s : b.stmts()) compileStmt(s);
        } else if (stmt instanceof Ast.If i) {
            exprCode(i.cond());
            int jElse = emitJump(Bytecode.JMP_IF_F);       // اگر نادرست → else
            compileStmt(i.then());
            int jEnd = emitJump(Bytecode.JMP);             // پایان then → بعد از else
            patchJump(jElse);                              // else اینجا شروع می‌شود
            if (i.otherwise() != null) compileStmt(i.otherwise());
            patchJump(jEnd);
        } else if (stmt instanceof Ast.While w) {
            int loopStart = ip;
            exprCode(w.cond());
            int jExit = emitJump(Bytecode.JMP_IF_F);
            compileStmt(w.body());
            emit(Bytecode.JMP, (long) loopStart);
            patchJump(jExit);
        } else if (stmt instanceof Ast.For f) {
            // معادل: i = from; while (i < to) { body; i = i + 1 }
            exprCode(f.from());
            int iSlot = slotFor(f.var());
            emitStore(iSlot);
            int condAddr = ip;
            emitLoad(iSlot);
            exprCode(f.to());
            emit(Bytecode.LT);
            int jExit = emitJump(Bytecode.JMP_IF_F);
            compileStmt(f.body());
            emitLoad(iSlot);
            emit(Bytecode.ICONST, 1L);
            emit(Bytecode.ADD);
            emitStore(iSlot);
            emit(Bytecode.JMP, (long) condAddr);
            patchJump(jExit);
        } else if (stmt instanceof Ast.FunDef def) {
            compileFunDef(def);
        } else if (stmt instanceof Ast.Return r) {
            if (r.value() != null) exprCode(r.value());
            else emit(Bytecode.NULLC);
            emit(Bytecode.RET);
        } else {
            throw new CompileException("دستور ناشناخته: " + stmt.getClass().getSimpleName());
        }
    }

    private void compileFunDef(Ast.FunDef def) {
        // محیط تابع: پارامترها slot های 0..n-1
        Map<String, Integer> saved = new HashMap<>(slots);
        int savedCount = slotCount;
        slots.clear();
        slotCount = 0;
        for (String p : def.params()) slotFor(p);
        int addr = ip;
        funcAddr.put(def.name(), addr);
        for (Ast.Stmt s : def.body().stmts()) compileStmt(s);
        // اگر مسیر اجرا به return نرسید: null برگردان (فقط اگر آخرین دستور RET نیست)
        Object last = prog.code.get(prog.code.size() - 2);
        int lastOp = (last instanceof Number num) ? num.intValue() : -1;
        if (lastOp != Bytecode.RET) {
            emit(Bytecode.NULLC);
            emit(Bytecode.RET);
        }
        // بازیابی محیط بیرونی
        slots.clear();
        slots.putAll(saved);
        slotCount = savedCount;
    }

    // ---------- عبارت‌ها ----------

    private void exprCode(Ast.Expr e) {
        if (e instanceof Ast.Num n) {
            if (n.value() instanceof Long l) emit(Bytecode.ICONST, l.longValue());
            else emit(Bytecode.DCONST, (Double) n.value());  // overload double
        } else if (e instanceof Ast.Str s) {
            emit(Bytecode.SCONST, (long) constIdx(s.value()));
        } else if (e instanceof Ast.Bool b) {
            emit(b.value() ? Bytecode.TRUEC : Bytecode.FALSEC);
        } else if (e instanceof Ast.Null nu) {
            emit(Bytecode.NULLC);
        } else if (e instanceof Ast.VarRef v) {
            Integer slot = slots.get(v.name());
            if (slot == null)
                throw new CompileException("متغیر '" + v.name() + "' تعریف نشده (خط " + v.line() + ")");
            emitLoad(slot);
        } else if (e instanceof Ast.Binary b) {
            exprCode(b.left());
            exprCode(b.right());
            switch (b.op()) {
                case "+" -> emit(Bytecode.ADD);
                case "-" -> emit(Bytecode.SUB);
                case "*" -> emit(Bytecode.MUL);
                case "/" -> emit(Bytecode.IDIV);
                case "%" -> emit(Bytecode.MOD);
                case "==" -> emit(Bytecode.EQ);
                case "!=" -> emit(Bytecode.NEQ);
                case "<" -> emit(Bytecode.LT);
                case "<=" -> emit(Bytecode.LTE);
                case ">" -> emit(Bytecode.GT);
                case ">=" -> emit(Bytecode.GTE);
                default -> throw new CompileException("عملگر ناشناخته: " + b.op());
            }
        } else if (e instanceof Ast.Unary u) {
            exprCode(u.operand());
            if (u.op().equals("-")) emit(Bytecode.NEG);
            else if (u.op().equals("!")) emit(Bytecode.NOT);
            else throw new CompileException("عملگر یک‌دانه ناشناخته: " + u.op());
        } else if (e instanceof Ast.Call c) {
            for (Ast.Expr arg : c.args()) exprCode(arg);   // آرگومان‌ها روی پشته
            int nameIndex = constIdx(c.name());
            int callSite = emitCall((long) nameIndex);     // CALL nameIdx (آدرس بعداً)
            emit(Bytecode.CALLARG, (long) c.args().size()); // تعداد آرگومان‌ها
            pendingCalls.add(new int[]{callSite, nameIndex});
        } else {
            throw new CompileException("عبارت ناشناخته: " + e.getClass().getSimpleName());
        }
    }

    // ---------- ابزارهای کمکی ----------

    private int slotFor(String name) {
        return slots.computeIfAbsent(name, k -> slotCount++);
    }

    private int constIdx(String s) {
        int i = prog.consts.indexOf(s);
        if (i < 0) { prog.consts.add(s); i = prog.consts.size() - 1; }
        return i;
    }

    private void emit(int op) {
        prog.code.add(op);
        ip++;
    }

    private void emit(int op, long operand) {
        prog.code.add(op);
        prog.code.add(operand);
        ip += 2;
    }

    private void emit(int op, double operand) {
        prog.code.add(op);
        prog.code.add(operand);
        ip += 2;
    }

    private void emitStore(int slot) { emit(Bytecode.STORE, (long) slot); }
    private void emitLoad(int slot) { emit(Bytecode.LOAD, (long) slot); }

    private int emitCall(long nameIdx) {
        emit(Bytecode.CALL, nameIdx);
        return ip - 2;                                     // ipِ CALL برای patch
    }

    private int emitJump(int op) {
        emit(op, -1L);                                     // مقصد فعلاً نامعلوم
        return ip - 2;
    }

    private void patchJump(int jumpIp) {
        prog.code.set(jumpIp + 1, (long) ip);
    }
}
