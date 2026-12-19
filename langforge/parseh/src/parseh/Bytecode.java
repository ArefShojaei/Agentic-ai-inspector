package parseh;

import java.util.ArrayList;
import java.util.List;

/**
 * بایت‌کد زبان پارسه.
 *
 * هر دستور = یک آپ‌کد (opcode) + عملوند اختیاری.
 * VM این لیست را به ترتیب اجرا می‌کند — مثل JVM اما بسیار ساده‌تر.
 *
 * قالب دستور: [opcode, operand?, ...]
 * در این پیاده‌سازی: ArrayList<Object> که در آن Long/Double/String عملگرها هستند.
 */
public class Bytecode {

    // ---------- آپ‌کدها ----------
    public static final int ICONST   = 1;   // push (int) operand
    public static final int DCONST   = 2;   // push (double) operand
    public static final int SCONST   = 3;   // push (String) operand
    public static final int NULLC    = 4;   // push null
    public static final int TRUEC     = 5;   // push true
    public static final int FALSEC    = 6;   // push false
    public static final int LOAD     = 7;   // push value of variable (idx)
    public static final int STORE    = 8;   // pop → variable (idx)
    public static final int POP      = 9;   // discard top of stack
    public static final int ADD      = 10;  // pop b, pop a → push a+b
    public static final int SUB      = 11;
    public static final int MUL      = 12;
    public static final int DIV      = 13;  // double division
    public static final int IDIV     = 14;  // integer division
    public static final int MOD      = 15;
    public static final int NEG      = 16;  // unary minus
    public static final int EQ       = 17;
    public static final int NEQ      = 18;
    public static final int LT       = 19;
    public static final int LTE      = 20;
    public static final int GT       = 21;
    public static final int GTE      = 22;
    public static final int NOT      = 23;  // logical not
    public static final int JMP      = 24;  // jump to address
    public static final int JMP_IF_F = 25;  // pop → if falsy jump
    public static final int JMP_IF_T = 26;  // pop → if truthy jump
    public static final int CALL     = 27;  // call function (idx in const-pool), arg count
    public static final int RET      = 28;  // return from function (pop → ret value)
    public static final int PRINT    = 29;  // pop → print
    public static final int HALT     = 30;  // پایان برنامه
    public static final int GLOAD    = 31;  // push global variable (idx)
    public static final int GSTORE   = 32;  // pop → global variable (idx)
    public static final int CALLARG  = 33;  // تعداد آرگومان‌های فراخوانی (تابع CALL)

    public static final String[] NAMES = {
        "?0", "ICONST", "DCONST", "SCONST", "NULLC", "TRUEC", "FALSEC",
        "LOAD", "STORE", "POP", "ADD", "SUB", "MUL", "DIV", "IDIV", "MOD",
        "NEG", "EQ", "NEQ", "LT", "LTE", "GT", "GTE", "NOT",
        "JMP", "JMP_IF_F", "JMP_IF_T", "CALL", "RET", "PRINT", "HALT",
        "GLOAD", "GSTORE", "CALLARG"
    };

    public static String name(int op) {
        return op > 0 && op < NAMES.length ? NAMES[op] : "?" + op;
    }

    // ---------- ساختار برنامه کامپایل‌شده ----------

    /** برنامهٔ کامل: code + constants + function table + entry point */
    public static class Program {
        public List<Object> code = new ArrayList<>();      // دستورها + عملندها
        public List<Object> consts = new ArrayList<>();     // constant pool (رشته‌ها)
        public List<Integer> constIdx = new ArrayList<>();
        public java.util.LinkedHashMap<String, Integer> functions = new java.util.LinkedHashMap<>();
        public int entry = 0;

        public String disassemble() {
            StringBuilder sb = new StringBuilder();
            sb.append("---- کد پارسه (بایت‌کد) ----\n");
            sb.append("توابع: ").append(functions).append("\n");
            sb.append("ثابت‌ها: ").append(consts).append("\n");
            sb.append(String.format("%-6s %-10s %s\n", "آدرس", "آپ‌کد", "عملوند"));
            int i = 0;
            while (i < code.size()) {
                int op = (Integer) code.get(i);
                int operand = -1;
                boolean hasOperand = switch (op) {
                    case ICONST, DCONST, SCONST, LOAD, STORE, JMP, JMP_IF_F,
                         JMP_IF_T, CALL, GLOAD, GSTORE, CALLARG -> true;
                    default -> false;
                };
                if (hasOperand) {
                    Object val = code.get(i + 1);
                    sb.append(String.format("%-6d %-10s %s\n", i, name(op), val));
                    i += 2;
                } else {
                    sb.append(String.format("%-6d %-10s\n", i, name(op)));
                    i += 1;
                }
                if (op == HALT) {
                    // بعد از HALT ممکن است توابع بیایند؛ ادامه
                }
            }
            return sb.toString();
        }
    }
}
